<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\PaymentLink;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi Xendit: link tagihan (Invoice API), Virtual Account, dan QRIS.
 * Kunci rahasia hanya dibaca dari .env di server — jangan pernah dikirim ke browser.
 */
class XenditService
{
    public function __construct(private InvoiceService $invoices) {}

    public function configured(): bool
    {
        return filled(config('services.xendit.secret_key'));
    }

    private function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new RuntimeException('XENDIT_SECRET_KEY belum diisi di file .env.');
        }

        return Http::baseUrl(config('services.xendit.base_url'))
            ->withBasicAuth(config('services.xendit.secret_key'), '')
            ->acceptJson()->timeout(20);
    }

    /** Link tagihan: siswa bisa pilih VA bank atau QRIS di halaman Xendit. */
    public function createInvoiceLink(Invoice $invoice, float $amount): PaymentLink
    {
        $link = $this->newLink($invoice, 'invoice', $amount);
        $student = $invoice->student;
        $res = $this->http()->post('/v2/invoices', array_filter([
            'external_id' => $link->external_id,
            'amount' => $amount,
            'description' => "{$invoice->number} · {$invoice->description}",
            'invoice_duration' => config('services.xendit.invoice_duration'),
            'currency' => 'IDR',
            'customer' => array_filter(['given_names' => $student->name, 'email' => $student->email, 'mobile_number' => $this->e164($student->phone)]),
            'payment_methods' => $amount > 10_000_000
                ? ['BCA', 'BNI', 'BRI', 'MANDIRI', 'PERMATA', 'BSI']          // QRIS dibatasi Rp 10 juta/transaksi
                : ['BCA', 'BNI', 'BRI', 'MANDIRI', 'PERMATA', 'BSI', 'QRIS'],
            'success_redirect_url' => route('bayar.show', $link->token),
        ]))->throw()->json();

        $link->update(['xendit_id' => $res['id'] ?? null, 'url' => $res['invoice_url'] ?? null, 'expires_at' => $res['expiry_date'] ?? null, 'raw' => $res]);

        return $link;
    }

    public function createVirtualAccount(Invoice $invoice, float $amount, string $bankCode): PaymentLink
    {
        $link = $this->newLink($invoice, 'va', $amount, ['bank_code' => $bankCode]);
        $res = $this->http()->post('/callback_virtual_accounts', [
            'external_id' => $link->external_id,
            'bank_code' => $bankCode,
            'name' => Str::limit($invoice->student->name, 40, ''),
            'expected_amount' => $amount,
            'is_closed' => true,
            'is_single_use' => true,
            'expiration_date' => now()->addSeconds(config('services.xendit.invoice_duration'))->toIso8601String(),
        ])->throw()->json();

        $link->update(['xendit_id' => $res['id'] ?? null, 'va_number' => $res['account_number'] ?? null, 'expires_at' => $res['expiration_date'] ?? null, 'raw' => $res]);

        return $link;
    }

    public function createQris(Invoice $invoice, float $amount): PaymentLink
    {
        if ($amount > 10_000_000) {
            throw new RuntimeException('QRIS maksimal Rp 10.000.000 per transaksi. Gunakan VA untuk nominal ini.');
        }
        $link = $this->newLink($invoice, 'qris', $amount);
        $res = $this->http()->withHeaders(['api-version' => '2022-07-31'])->post('/qr_codes', [
            'reference_id' => $link->external_id,
            'type' => 'DYNAMIC',
            'currency' => 'IDR',
            'amount' => $amount,
            'expires_at' => now()->addSeconds(config('services.xendit.invoice_duration'))->toIso8601String(),
        ])->throw()->json();

        $link->update(['xendit_id' => $res['id'] ?? null, 'qr_string' => $res['qr_string'] ?? null, 'expires_at' => $res['expires_at'] ?? null, 'raw' => $res]);

        return $link;
    }

    /**
     * Terima webhook (invoice / VA / QRIS). Idempoten: link yang sudah lunas diabaikan.
     * Mengembalikan pesan singkat untuk log.
     */
    public function handleWebhook(array $p): string
    {
        // Invoice API: {external_id, status: PAID|SETTLED|EXPIRED, paid_amount, payment_channel}
        // VA: {external_id, amount, payment_id, bank_code}
        // QRIS: {event: qr.payment, data: {reference_id, amount, status: SUCCEEDED}}
        $externalId = $p['external_id'] ?? $p['data']['reference_id'] ?? null;
        if (! $externalId) {
            return 'diabaikan: tanpa external_id';
        }

        return DB::transaction(function () use ($p, $externalId) {
            $link = PaymentLink::query()->where('external_id', $externalId)->lockForUpdate()->first();
            if (! $link) {
                return 'diabaikan: link tidak dikenal';
            }
            if ($link->status === 'paid') {
                return 'sudah diproses';
            }

            $status = strtoupper($p['status'] ?? $p['data']['status'] ?? 'PAID');
            if ($status === 'EXPIRED') {
                $link->update(['status' => 'expired', 'raw' => $p]);

                return 'kedaluwarsa';
            }
            if (! in_array($status, ['PAID', 'SETTLED', 'SUCCEEDED', 'COMPLETED'], true)) {
                return 'status '.$status.' diabaikan';
            }

            $amount = (float) ($p['paid_amount'] ?? $p['amount'] ?? $p['data']['amount'] ?? $link->amount);
            $channel = $link->channel === 'invoice' ? (strtoupper($p['payment_method'] ?? '') === 'QR_CODE' ? 'qris' : 'va') : $link->channel;
            $payment = $this->invoices->pay($link->invoice, [
                'date' => now()->toDateString(),
                'amount' => min($amount, $link->invoice->balance),
                'fee' => self::estimateFee($channel, $amount),
                'method' => 'xendit',
                'cash_account_id' => Account::code('kas_xendit')->id,
                'reference' => trim(($p['payment_channel'] ?? $p['bank_code'] ?? strtoupper($channel)).' '.($p['id'] ?? $p['payment_id'] ?? '')),
            ]);
            $link->update(['status' => 'paid', 'paid_at' => now(), 'payment_id' => $payment->id, 'raw' => $p]);

            return 'lunas: '.$payment->number;
        });
    }

    /**
     * Perkiraan biaya Xendit (cek tarif terbaru di dashboard Xendit):
     * VA Rp 4.000 + PPN 11%; QRIS 0,7% (sudah termasuk PPN).
     */
    public static function estimateFee(string $channel, float $amount): float
    {
        return match ($channel) {
            'qris' => round($amount * 0.007, 2),
            'va' => 4440.0,
            default => 0.0,
        };
    }

    private function newLink(Invoice $invoice, string $channel, float $amount, array $extra = []): PaymentLink
    {
        if ($amount <= 0 || $amount > $invoice->balance + 0.004) {
            throw new RuntimeException('Nominal link harus antara Rp 1 dan sisa tagihan.');
        }

        return $invoice->links()->create(array_merge([
            'token' => Str::random(32),
            'channel' => $channel,
            'external_id' => $invoice->number.'-'.strtoupper(Str::random(6)),
            'amount' => $amount,
        ], $extra));
    }

    private function e164(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $d = preg_replace('/\D/', '', $phone);

        return '+'.(str_starts_with($d, '0') ? '62'.substr($d, 1) : $d);
    }
}
