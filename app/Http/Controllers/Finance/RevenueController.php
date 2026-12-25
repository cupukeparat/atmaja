<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\RevenueTarget;
use App\Services\JournalService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RevenueController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$from, $until, $period] = Period::resolve($request->input('period', 'ytd'));
        $year = (int) substr($from, 0, 4);
        $rows = collect($reports->balances($from, $until, ['revenue']));
        $targets = RevenueTarget::query()->where('year', $year)->pluck('amount', 'account_id');

        $monthly = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.type', 'revenue')->whereYear('j.date', $year)
            ->groupByRaw('EXTRACT(MONTH FROM j.date), a.id')->selectRaw('EXTRACT(MONTH FROM j.date)::int m, a.id, SUM(l.credit - l.debit) v')->get();

        return Inertia::render('Keuangan/Pendapatan', [
            'period' => $period,
            'accounts' => Account::query()->where('type', 'revenue')->orderBy('code')->get(['id', 'code', 'name', 'category'])->map(fn ($a) => $a->toArray() + [
                'actual' => (float) ($rows->firstWhere('id', $a->id)['amount'] ?? 0),
                'target' => (float) ($targets[$a->id] ?? 0),
                'monthly' => collect(range(1, 12))->map(fn ($m) => (float) ($monthly->first(fn ($r) => $r->m == $m && $r->id == $a->id)->v ?? 0)),
            ]),
            'transactions' => DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
                ->leftJoin('students as s', 's.id', '=', 'l.student_id')
                ->where('a.type', 'revenue')->whereBetween('j.date', [$from, $until])->orderByDesc('j.date')->limit(100)
                ->get(['j.date', 'j.number', 'j.description', 'a.name as account', 's.name as student', DB::raw('l.credit - l.debit as amount')]),
            'cashAccounts' => Account::query()->where('is_cash', true)->where('currency', 'IDR')->orderBy('code')->get(['id', 'code', 'name']),
            'year' => $year,
        ]);
    }

    /** Pendapatan lain-lain langsung masuk kas: Dr Kas / Cr Pendapatan */
    public function storeOther(Request $request, JournalService $journals)
    {
        $d = $request->validate(['date' => 'required|date', 'account_id' => 'required|exists:accounts,id', 'cash_account_id' => 'required|exists:accounts,id', 'amount' => 'required|numeric|min:1', 'description' => 'required|string|max:255']);
        abort_unless(Account::find($d['account_id'])->type === 'revenue', 422, 'Akun harus akun pendapatan.');
        $journals->post($d['date'], $d['description'], 'kas', [
            ['account' => (int) $d['cash_account_id'], 'debit' => (float) $d['amount']],
            ['account' => (int) $d['account_id'], 'credit' => (float) $d['amount']],
        ]);

        return back()->with('success', 'Pendapatan lain-lain dicatat.');
    }

    public function targets(Request $request)
    {
        $d = $request->validate(['year' => 'required|integer|min:2020|max:2100', 'targets' => 'required|array', 'targets.*' => 'nullable|numeric|min:0']);
        foreach ($d['targets'] as $accountId => $amount) {
            RevenueTarget::updateOrCreate(['year' => $d['year'], 'account_id' => $accountId], ['amount' => (float) $amount]);
        }

        return back()->with('success', "Target pendapatan {$d['year']} disimpan.");
    }
}
