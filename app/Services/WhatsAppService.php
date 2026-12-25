<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Student;
use App\Models\WaMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pengiriman WhatsApp. Driver:
 *  - log    : hanya dicatat (untuk uji coba, tidak benar-benar terkirim)
 *  - fonnte : WA gateway Fonnte (api.fonnte.com)
 * Pengaturan disimpan di menu Pengaturan → WhatsApp (token terenkripsi di database);
 * nilai di .env (WA_DRIVER, FONNTE_TOKEN) dipakai bila belum diatur dari aplikasi.
 */
class WhatsAppService
{
    public const TEMPLATES = [
        'reminder_bayar' => ['Pengingat pembayaran', "Halo {sapaan}, ini dari Atmaja Global Edu.\n\nKami mengingatkan tagihan {nomor} sebesar {jumlah} jatuh tempo {tenggat}. Pembayaran bisa melalui link berikut:\n{link}\n\nTerima kasih."],
        'dokumen' => ['Pengingat dokumen', "Halo {sapaan}, ini dari Atmaja Global Edu.\n\nMohon lengkapi dokumen {dokumen} untuk {nama_siswa} paling lambat {tenggat}.\n\nTerima kasih."],
        'visa' => ['Update visa', "Halo {sapaan}, update proses visa {nama_siswa}: tahap \"{tahap}\" sudah selesai. Kami kabari lagi untuk tahap berikutnya."],
        'bebas' => ['Pesan bebas', ''],
    ];

    public function render(string $template, array $vars): string
    {
        $body = self::TEMPLATES[$template][1] ?? '';

        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => $vars[$m[1]] ?? $m[0], $body);
    }

    public const FONNTE_URL = 'https://api.fonnte.com';

    // ---------- konfigurasi ----------

    public function driver(): string
    {
        return Setting::get('wa.driver') ?: (config('services.whatsapp.driver') ?: 'log');
    }

    public function token(): ?string
    {
        $enc = Setting::get('wa.fonnte_token');
        if ($enc) {
            try {
                return Crypt::decryptString($enc);
            } catch (Throwable) {
                return null; // APP_KEY berubah → token perlu diisi ulang
            }
        }

        return config('services.whatsapp.fonnte_token') ?: null;
    }

    public function saveSettings(string $driver, ?string $token): void
    {
        Setting::put('wa.driver', $driver);
        if ($token !== null && $token !== '') {
            Setting::put('wa.fonnte_token', Crypt::encryptString(trim($token)));
        }
    }

    /** Rahasia di URL webhook (Fonnte tidak mengirim tanda tangan, jadi URL-nya yang dirahasiakan). */
    public static function webhookSecret(): string
    {
        $s = Setting::get('wa.webhook_secret');
        if (! $s) {
            $s = Str::random(40);
            Setting::put('wa.webhook_secret', $s);
        }

        return $s;
    }

    /** Info perangkat Fonnte: nomor, status koneksi, paket, kuota, masa aktif. */
    public function deviceInfo(): array
    {
        $token = $this->token();
        if (! $token) {
            return ['status' => false, 'reason' => 'Token Fonnte belum diisi.'];
        }
        try {
            $res = Http::withHeaders(['Authorization' => $token])->timeout(15)->post(self::FONNTE_URL.'/device')->json() ?? [];
        } catch (Throwable $e) {
            Log::warning('Fonnte tidak terjangkau: '.$e->getMessage());

            return ['status' => false, 'reason' => 'Server tidak bisa menghubungi api.fonnte.com. Periksa koneksi internet / firewall server.'];
        }
        if (! empty($res['status'])) {
            Setting::put('wa.device_status', $res['device_status'] ?? null);
        }

        return $res + ['status' => false];
    }

    // ---------- kirim ----------

    public function sendToStudent(Student $student, string $recipient, string $body, ?string $template = null): WaMessage
    {
        $phone = $recipient === 'wali' ? $student->guardian_phone : $student->phone;

        return $this->send((string) $phone, $body, $student, $recipient, $template);
    }

    public function send(string $phone, string $body, ?Student $student = null, string $recipient = 'siswa', ?string $template = null): WaMessage
    {
        $msg = WaMessage::create([
            'student_id' => $student?->id,
            'recipient' => $recipient,
            'to_phone' => self::normalize($phone),
            'template' => $template,
            'body' => $body,
            'sent_by' => auth()->id(),
        ]);

        if ($msg->to_phone === '' || strlen($msg->to_phone) < 9) {
            $msg->update(['status' => 'failed', 'error' => 'Nomor WhatsApp kosong atau tidak valid.']);

            return $msg;
        }

        try {
            match ($this->driver()) {
                'fonnte' => $this->viaFonnte($msg),
                default => $this->viaLog($msg),
            };
        } catch (Throwable $e) {
            $msg->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 250)]);
        }

        return $msg->fresh();
    }

    private function viaLog(WaMessage $msg): void
    {
        Log::info('[WA] ke '.$msg->to_phone.': '.$msg->body);
        $msg->update(['status' => 'logged', 'sent_at' => now()]);
    }

    /**
     * POST https://api.fonnte.com/send  (header Authorization: TOKEN)
     * Sukses: {"status":true,"detail":"success! message in queue","id":["80367170"],"process":"pending",...}
     * Gagal : {"status":false,"reason":"token invalid"}
     */
    private function viaFonnte(WaMessage $msg): void
    {
        $token = $this->token();
        if (! $token) {
            $msg->update(['status' => 'failed', 'error' => 'Token Fonnte belum diisi di Pengaturan → WhatsApp.']);

            return;
        }
        $res = Http::withHeaders(['Authorization' => $token])->asForm()->timeout(20)
            ->post(self::FONNTE_URL.'/send', ['target' => $msg->to_phone, 'message' => $msg->body, 'countryCode' => '62'])
            ->json() ?? [];

        $ok = (bool) ($res['status'] ?? $res['Status'] ?? false);
        $id = is_array($res['id'] ?? null) ? ($res['id'][0] ?? null) : ($res['id'] ?? null);
        $msg->update([
            'status' => $ok ? 'sent' : 'failed',
            'sent_at' => $ok ? now() : null,
            'provider_ref' => $id !== null ? (string) $id : null,
            'error' => $ok ? null : $this->reason($res['reason'] ?? 'Gagal kirim'),
        ]);
    }

    /**
     * Webhook Fonnte.
     *  - status pesan : {"id": "...", "stateid": "...", "status": "...", "state": "..."}
     *  - status device: {"device": "62812...", "status": "connect|disconnect"}
     */
    public function handleWebhook(array $p): string
    {
        if (! empty($p['id'])) {
            $msg = WaMessage::query()->where('provider_ref', (string) $p['id'])->first();
            if (! $msg) {
                return 'pesan tidak dikenal';
            }
            $raw = strtolower(trim(($p['status'] ?? '').' '.($p['state'] ?? '')));
            $status = match (true) {
                str_contains($raw, 'read') => 'read',
                str_contains($raw, 'deliver') => 'delivered',
                str_contains($raw, 'fail') || str_contains($raw, 'invalid') || str_contains($raw, 'expired') || str_contains($raw, 'reject') => 'failed',
                str_contains($raw, 'sent') || str_contains($raw, 'success') || str_contains($raw, 'process') => 'sent',
                default => null,
            };
            $rank = ['queued' => 0, 'logged' => 1, 'sent' => 1, 'delivered' => 2, 'read' => 3, 'failed' => 9];
            if ($status && ($status === 'failed' || ($rank[$status] ?? 0) >= ($rank[$msg->status] ?? 0))) {
                $msg->update(['status' => $status, 'error' => $status === 'failed' ? ($p['status'] ?? 'gagal') : $msg->error]);
            }

            return 'status: '.($status ?? 'diabaikan');
        }
        if (! empty($p['device']) && isset($p['status'])) {
            Setting::put('wa.device_status', (string) $p['status']);

            return 'device: '.$p['status'];
        }

        return 'diabaikan';
    }

    private function reason(string $r): string
    {
        return [
            'token invalid' => 'Token Fonnte tidak valid.',
            'insufficient quota' => 'Kuota Fonnte habis.',
            'target invalid' => 'Nomor tujuan tidak valid / tidak terdaftar di WhatsApp.',
            'devices must belong to an account' => 'Perangkat belum terhubung ke akun Fonnte.',
        ][strtolower($r)] ?? $r;
    }

    public static function normalize(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);

        return str_starts_with($d, '0') ? '62'.substr($d, 1) : $d;
    }
}
