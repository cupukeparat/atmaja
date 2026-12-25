<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(private JournalService $journals) {}

    /**
     * Buat tagihan dan jurnalnya:
     *   Dr Piutang siswa / Cr Pendapatan (layanan) atau Utang dana titipan (titipan)
     *
     * @param  array<int, array{description: string, account_id: int, amount: float, currency?: string, fx_amount?: float|null, fx_rate?: float|null}>  $items
     */
    public function create(array $data, array $items): Invoice
    {
        return DB::transaction(function () use ($data, $items) {
            $total = round(array_sum(array_map(fn ($i) => (float) $i['amount'], $items)), 2);
            if ($total <= 0) {
                throw ValidationException::withMessages(['items' => 'Total tagihan harus lebih dari nol.']);
            }

            $invoice = Invoice::create([
                'number' => Numbering::next('TG', $data['date']),
                'student_id' => $data['student_id'],
                'date' => $data['date'],
                'due_date' => $data['due_date'],
                'kind' => $data['kind'],
                'description' => $data['description'],
                'total' => $total,
                'created_by' => auth()->id(),
            ]);
            $invoice->items()->createMany($items);

            $lines = [['account' => 'piutang_siswa', 'debit' => $total, 'student_id' => $invoice->student_id, 'memo' => $invoice->number]];
            foreach ($items as $i) {
                $lines[] = ['account' => (int) $i['account_id'], 'credit' => (float) $i['amount'], 'student_id' => $invoice->student_id, 'memo' => $i['description']];
            }
            $this->journals->post($data['date'], "Tagihan {$invoice->number} · {$invoice->description}", 'tagihan', $lines, $invoice);
            Activity::log($invoice->student, "Tagihan {$invoice->number} dibuat (Rp ".number_format($total, 0, ',', '.').')');

            return $invoice;
        });
    }

    /**
     * Catat pembayaran. Tidak boleh melebihi sisa tagihan.
     * Dana titipan wajib masuk rekening penampung (dipisah dari operasional).
     *   Dr Kas/Bank (+ Dr Beban admin bank utk fee gateway) / Cr Piutang siswa
     */
    public function pay(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $amount = round((float) $data['amount'], 2);
            $fee = round((float) ($data['fee'] ?? 0), 2);

            if ($invoice->status === 'void') {
                throw ValidationException::withMessages(['amount' => 'Tagihan sudah dibatalkan.']);
            }
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
            }
            if ($amount > $invoice->balance + 0.004) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan (Rp '.number_format($invoice->balance, 0, ',', '.').').']);
            }

            $cash = Account::query()->where('is_cash', true)->findOrFail($data['cash_account_id']);
            if ($invoice->kind === 'titipan' && $cash->code === config('atmaja.accounts.kas_ops')) {
                throw ValidationException::withMessages(['cash_account_id' => 'Dana titipan harus masuk rekening penampung, bukan rekening operasional.']);
            }

            $payment = $invoice->payments()->create([
                'number' => Numbering::next('KW', $data['date']),
                'date' => $data['date'],
                'amount' => $amount,
                'fee' => $fee,
                'method' => $data['method'],
                'cash_account_id' => $cash->id,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $lines = [
                ['account' => $cash, 'debit' => $amount - $fee, 'student_id' => $invoice->student_id],
                ['account' => 'beban_admin_bank', 'debit' => $fee, 'memo' => 'Biaya payment gateway'],
                ['account' => 'piutang_siswa', 'credit' => $amount, 'student_id' => $invoice->student_id, 'memo' => $invoice->number],
            ];
            $this->journals->post($data['date'], "Pembayaran {$payment->number} atas {$invoice->number}", 'pembayaran', $lines, $payment);

            $paid = round((float) $invoice->paid + $amount, 2);
            $invoice->update(['paid' => $paid, 'status' => $paid + 0.004 >= (float) $invoice->total ? 'paid' : 'partial']);
            Activity::log($invoice->student, "Pembayaran {$payment->number} Rp ".number_format($amount, 0, ',', '.')." diterima ({$payment->method})");

            return $payment;
        });
    }
}
