<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Remittance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Antrian persetujuan direktur. Jurnal baru dicatat SETELAH disetujui.
 */
class ApprovalService
{
    public function __construct(private JournalService $journals) {}

    public function request(Model $item, string $type, string $title, float $amount): Approval
    {
        return Approval::create([
            'approvable_type' => $item->getMorphClass(),
            'approvable_id' => $item->getKey(),
            'type' => $type,
            'title' => $title,
            'amount' => $amount,
            'requested_by' => auth()->id(),
        ]);
    }

    public function approve(Approval $approval): void
    {
        DB::transaction(function () use ($approval) {
            $approval = Approval::query()->lockForUpdate()->findOrFail($approval->id);
            $this->ensurePending($approval);
            $this->postFor($approval->approvable);
            $approval->update(['status' => 'approved', 'decided_by' => auth()->id(), 'decided_at' => now()]);
        });
    }

    public function reject(Approval $approval, string $reason): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Isi alasan agar pengaju tahu yang harus diperbaiki.']);
        }
        DB::transaction(function () use ($approval, $reason) {
            $approval = Approval::query()->lockForUpdate()->findOrFail($approval->id);
            $this->ensurePending($approval);
            $approval->approvable->update(['status' => 'rejected']);
            $approval->update(['status' => 'rejected', 'decided_by' => auth()->id(), 'decided_at' => now(), 'reason' => $reason]);
        });
    }

    /** Dipanggil juga langsung untuk biaya di bawah ambang (tanpa persetujuan). */
    public function postFor(Model $item): void
    {
        match (true) {
            $item instanceof Expense => $this->postExpense($item),
            $item instanceof Remittance => $this->postRemittance($item),
            $item instanceof Commission => $this->postCommission($item),
            default => throw new \LogicException('Jenis pengajuan tidak dikenal.'),
        };
    }

    private function ensurePending(Approval $a): void
    {
        if ($a->status !== 'pending') {
            throw ValidationException::withMessages(['approval' => 'Pengajuan ini sudah diputuskan.']);
        }
    }

    /** Dr Beban (atau Utang titipan / Piutang siswa) / Cr Kas */
    private function postExpense(Expense $e): void
    {
        $debit = match ($e->charge_to) {
            'titipan' => 'utang_titipan',   // dibayar dari dana titipan siswa
            'siswa' => 'piutang_siswa',     // ditagihkan ulang ke siswa
            default => $e->account,
        };
        $j = $this->journals->post($e->date->toDateString(), "Biaya {$e->number} · {$e->description}", 'biaya', [
            ['account' => $debit, 'debit' => (float) $e->amount, 'student_id' => $e->student_id, 'memo' => $e->vendor],
            ['account' => $e->cashAccount, 'credit' => (float) $e->amount],
        ], $e);
        $e->update(['status' => 'approved', 'journal_id' => $j->id]);
    }

    /** Dr Utang dana titipan / Cr Bank (valas atau penampung) */
    private function postRemittance(Remittance $r): void
    {
        $r->loadMissing('items', 'fromAccount');
        $lines = [];
        $allocated = 0.0;
        foreach ($r->items as $it) {
            $lines[] = ['account' => 'utang_titipan', 'debit' => (float) $it->amount, 'student_id' => $it->student_id];
            $allocated += (float) $it->amount;
        }
        $rest = round((float) $r->amount - $allocated, 2);
        if ($rest > 0) {
            $lines[] = ['account' => 'utang_titipan', 'debit' => $rest, 'memo' => 'Tanpa rincian siswa'];
        }
        $lines[] = ['account' => $r->fromAccount, 'credit' => (float) $r->amount, 'fx_amount' => $r->currency !== 'IDR' ? (float) $r->fx_amount : null];

        $j = $this->journals->post($r->date->toDateString(), "Penerusan {$r->number} ke {$r->destination} · {$r->purpose}", 'penerusan', $lines, $r);
        $r->update(['status' => 'approved', 'journal_id' => $j->id]);
    }

    /** Komisi agen: Dr Beban komisi / Cr Utang PPh / Cr Kas */
    private function postCommission(Commission $c): void
    {
        $taxAcc = ['pph21' => 'utang_pph21', 'pph23' => 'utang_pph23', 'pph26' => 'utang_pph26'][$c->tax_type] ?? null;
        $lines = [
            ['account' => 'beban_komisi_agen', 'debit' => (float) $c->gross, 'student_id' => $c->student_id, 'memo' => $c->partner->name],
            ['account' => $c->cash_account_id, 'credit' => (float) $c->net],
        ];
        if ($taxAcc && (float) $c->tax_amount > 0) {
            $lines[] = ['account' => $taxAcc, 'credit' => (float) $c->tax_amount, 'memo' => strtoupper($c->tax_type).' '.$c->partner->name];
        }
        $this->journals->post($c->date->toDateString(), "Komisi {$c->number} · {$c->partner->name}", 'komisi', $lines, $c);
        $c->update(['status' => 'paid']);
    }
}
