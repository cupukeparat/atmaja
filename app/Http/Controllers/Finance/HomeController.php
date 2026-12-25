<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Approval;
use App\Models\Invoice;
use App\Models\Remittance;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __invoke(ReportService $reports)
    {
        $year = now()->year;
        $from = "{$year}-01-01";
        $today = today()->toDateString();
        $pl = $reports->incomeStatement($from, $today);

        $monthly = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->whereBetween('j.date', [$from, $today])->whereIn('a.type', ['revenue', 'expense'])
            ->groupByRaw('EXTRACT(MONTH FROM j.date), a.type')
            ->selectRaw("EXTRACT(MONTH FROM j.date)::int m, a.type, SUM(CASE WHEN a.type = 'revenue' THEN l.credit - l.debit ELSE l.debit - l.credit END) v")
            ->get();
        $months = collect(range(1, 12))->map(fn ($m) => [
            'm' => $m,
            'revenue' => (float) ($monthly->first(fn ($r) => $r->m == $m && $r->type === 'revenue')->v ?? 0),
            'expense' => (float) ($monthly->first(fn ($r) => $r->m == $m && $r->type === 'expense')->v ?? 0),
        ]);

        return Inertia::render('Keuangan/Beranda', [
            'kpi' => [
                'overdue' => (float) Invoice::query()->open()->where('due_date', '<', $today)->selectRaw('COALESCE(SUM(total - paid),0) v')->value('v'),
                'overdueCount' => Invoice::query()->open()->where('due_date', '<', $today)->count(),
                'approvals' => (float) Approval::query()->where('status', 'pending')->sum('amount'),
                'approvalCount' => Approval::query()->where('status', 'pending')->count(),
                'remitPending' => (float) Remittance::query()->where('status', 'pending')->sum('amount'),
                'profit' => $pl['profit'],
                'revenue' => $pl['total_revenue'],
                'trust' => Account::code('utang_titipan')->balance($today),
            ],
            'accounts' => Account::query()->where('is_cash', true)->orderBy('code')->get()->map(fn ($a) => [
                'id' => $a->id, 'code' => $a->code, 'name' => $a->name, 'bank' => $a->bank_name, 'currency' => $a->currency,
                'balance' => $a->balance($today), 'fx' => $a->currency !== 'IDR' ? $a->fxBalance($today) : null,
            ]),
            'months' => $months,
            'tasks' => [
                ['label' => 'Tagihan lewat jatuh tempo', 'count' => Invoice::query()->open()->where('due_date', '<', $today)->count(), 'href' => '/keuangan/tagihan?f=overdue'],
                ['label' => 'Pengajuan menunggu persetujuan direktur', 'count' => Approval::query()->where('status', 'pending')->count(), 'href' => '/keuangan/persetujuan'],
                ['label' => 'Penerusan titipan menunggu', 'count' => Remittance::query()->where('status', 'pending')->count(), 'href' => '/keuangan/penerusan'],
            ],
            'year' => $year,
        ]);
    }
}
