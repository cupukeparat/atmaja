<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Commission;
use App\Models\Partner;
use App\Models\Student;
use App\Models\TaxDeposit;
use App\Services\ApprovalService;
use App\Services\JournalService;
use App\Services\Numbering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CommissionController extends Controller
{
    /**
     * Tarif contoh (sederhana). PPh 21 bukan pegawai dihitung dari 50% bruto x tarif progresif —
     * di sini diringkas jadi tarif efektif yang bisa diubah petugas. Cek aturan pajak terbaru.
     */
    public const DEFAULT_RATES = ['pph21' => 2.5, 'pph23' => 2.0, 'pph26' => 20.0, 'none' => 0];

    public function index(Request $request)
    {
        $year = now()->year;
        $taxAccounts = ['pph21' => 'utang_pph21', 'pph23' => 'utang_pph23', 'pph26' => 'utang_pph26'];

        return Inertia::render('Keuangan/Komisi', [
            'tab' => $request->input('tab', 'agen'),
            'agent' => Commission::query()->where('kind', 'agen')->with(['partner:id,name', 'student:id,name', 'approval:id,approvable_id,approvable_type,status'])->latest('date')->limit(60)->get(),
            'campus' => Commission::query()->where('kind', 'kampus')->with(['partner:id,name', 'student:id,name'])->latest('date')->limit(60)->get(),
            'campusKpi' => [
                'recognized' => (float) Commission::query()->where('kind', 'kampus')->whereYear('date', $year)->sum('gross'),
                'received' => (float) Commission::query()->where('kind', 'kampus')->where('status', 'received')->whereYear('date', $year)->sum('gross'),
            ],
            'taxes' => collect($taxAccounts)->map(fn ($key, $type) => ['type' => $type, 'payable' => Account::code($key)->balance()])->values(),
            'deposits' => TaxDeposit::query()->latest('deposited_at')->limit(24)->get(),
            'agents' => Partner::query()->whereIn('type', ['agen', 'sekolah', 'lembaga'])->orderBy('name')->get(['id', 'name', 'commission_type', 'commission_value', 'tax_type']),
            'campuses' => Partner::query()->where('type', 'kampus')->orderBy('name')->get(['id', 'name']),
            'students' => Student::query()->orderBy('name')->get(['id', 'name', 'referrer_id', 'partner_id']),
            'cashAccounts' => Account::query()->where('is_cash', true)->where('currency', 'IDR')->orderBy('code')->get(['id', 'code', 'name']),
            'rates' => self::DEFAULT_RATES,
        ]);
    }

    /** Komisi agen (kita bayar) → antrian persetujuan direktur */
    public function storeAgent(Request $request, ApprovalService $approvals)
    {
        $d = $request->validate([
            'partner_id' => 'required|exists:partners,id', 'student_id' => 'nullable|exists:students,id', 'date' => 'required|date',
            'description' => 'required|string|max:255', 'gross' => 'required|numeric|min:1', 'tax_type' => 'required|in:pph21,pph23,pph26,none',
            'tax_rate' => 'required|numeric|min:0|max:50', 'cash_account_id' => 'required|exists:accounts,id',
        ]);
        $tax = round((float) $d['gross'] * (float) $d['tax_rate'] / 100, 2);
        $c = DB::transaction(function () use ($d, $tax, $approvals) {
            $c = Commission::create($d + ['number' => Numbering::next('KM', $d['date']), 'kind' => 'agen', 'tax_amount' => $tax, 'net' => (float) $d['gross'] - $tax, 'status' => 'pending']);
            $approvals->request($c, 'komisi', 'Komisi '.$c->partner->name.' · '.$c->description, (float) $c->gross);

            return $c;
        });

        return back()->with('success', "Komisi {$c->number} diajukan ke direktur.");
    }

    /** Komisi dari kampus (kita terima). Diakui: Dr Piutang komisi / Cr Pendapatan komisi kampus */
    public function storeCampus(Request $request, JournalService $journals)
    {
        $d = $request->validate(['partner_id' => 'required|exists:partners,id', 'student_id' => 'nullable|exists:students,id', 'date' => 'required|date', 'description' => 'required|string|max:255', 'gross' => 'required|numeric|min:1']);
        DB::transaction(function () use ($d, $journals) {
            $c = Commission::create($d + ['number' => Numbering::next('KK', $d['date']), 'kind' => 'kampus', 'net' => $d['gross'], 'status' => 'recognized']);
            $journals->post($d['date'], "Komisi kampus {$c->number} · {$c->partner->name}", 'komisi', [
                ['account' => 'piutang_komisi', 'debit' => (float) $c->gross, 'student_id' => $c->student_id],
                ['account' => 'pendapatan_komisi_kampus', 'credit' => (float) $c->gross, 'student_id' => $c->student_id],
            ], $c);
        });

        return back()->with('success', 'Komisi kampus diakui.');
    }

    /** Diterima: Dr Bank / Cr Piutang komisi */
    public function receive(Request $request, Commission $commission, JournalService $journals)
    {
        abort_unless($commission->kind === 'kampus' && $commission->status === 'recognized', 422);
        $d = $request->validate(['date' => 'required|date', 'cash_account_id' => 'required|exists:accounts,id']);
        DB::transaction(function () use ($d, $commission, $journals) {
            $journals->post($d['date'], "Penerimaan komisi {$commission->number} · {$commission->partner->name}", 'komisi', [
                ['account' => (int) $d['cash_account_id'], 'debit' => (float) $commission->gross],
                ['account' => 'piutang_komisi', 'credit' => (float) $commission->gross, 'student_id' => $commission->student_id],
            ], $commission);
            $commission->update(['status' => 'received', 'cash_account_id' => $d['cash_account_id']]);
        });

        return back()->with('success', 'Penerimaan komisi dicatat.');
    }

    /** Setor PPh: Dr Utang PPh / Cr Bank. Batas setor tgl 15, lapor tgl 20 bulan berikutnya. */
    public function deposit(Request $request, JournalService $journals)
    {
        $d = $request->validate(['period' => 'required|date_format:Y-m', 'tax_type' => 'required|in:pph21,pph23,pph26', 'amount' => 'required|numeric|min:1',
            'deposited_at' => 'required|date', 'ntpn' => 'nullable|string|max:40', 'cash_account_id' => 'required|exists:accounts,id']);
        $key = ['pph21' => 'utang_pph21', 'pph23' => 'utang_pph23', 'pph26' => 'utang_pph26'][$d['tax_type']];
        if ((float) $d['amount'] > Account::code($key)->balance() + 0.004) {
            throw ValidationException::withMessages(['amount' => 'Nominal melebihi utang pajak yang tercatat.']);
        }
        if (TaxDeposit::where('period', $d['period'])->where('tax_type', $d['tax_type'])->exists()) {
            throw ValidationException::withMessages(['period' => 'Setoran untuk masa & jenis pajak ini sudah dicatat.']);
        }
        DB::transaction(function () use ($d, $key, $journals) {
            $t = TaxDeposit::create(collect($d)->except('cash_account_id')->all());
            $j = $journals->post($d['deposited_at'], 'Setor '.strtoupper($d['tax_type'])." masa {$d['period']}".($d['ntpn'] ? " · NTPN {$d['ntpn']}" : ''), 'pajak', [
                ['account' => $key, 'debit' => (float) $d['amount']],
                ['account' => (int) $d['cash_account_id'], 'credit' => (float) $d['amount']],
            ], $t);
            $t->update(['journal_id' => $j->id]);
        });

        return back()->with('success', 'Setoran pajak dicatat.');
    }
}
