<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** Saldo per akun dari jurnal: [account_id => saldo normal] */
    public function balances(?string $from, string $until, ?array $types = null): array
    {
        $q = DB::table('journal_lines as l')
            ->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('j.date', '<=', $until)
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type', 'a.category')
            ->orderBy('a.code')
            ->selectRaw('a.id, a.code, a.name, a.type, a.category, SUM(l.debit) d, SUM(l.credit) c');
        if ($from) {
            $q->where('j.date', '>=', $from);
        }
        if ($types) {
            $q->whereIn('a.type', $types);
        }

        return $q->get()->map(function ($r) {
            $v = in_array($r->type, ['asset', 'expense'], true) ? $r->d - $r->c : $r->c - $r->d;

            return ['id' => $r->id, 'code' => $r->code, 'name' => $r->name, 'type' => $r->type, 'category' => $r->category, 'amount' => round((float) $v, 2)];
        })->all();
    }

    public function incomeStatement(string $from, string $until): array
    {
        $rows = collect($this->balances($from, $until, ['revenue', 'expense']));
        $rev = $rows->where('type', 'revenue')->values();
        $exp = $rows->where('type', 'expense')->values();
        $tr = round($rev->sum('amount'), 2);
        $te = round($exp->sum('amount'), 2);

        return ['revenue' => $rev, 'expense' => $exp, 'total_revenue' => $tr, 'total_expense' => $te, 'profit' => round($tr - $te, 2)];
    }

    public function balanceSheet(string $until): array
    {
        $rows = collect($this->balances(null, $until, ['asset', 'liability', 'equity']));
        $year = substr($until, 0, 4);
        $pl = $this->incomeStatement($year.'-01-01', $until)['profit'];
        // laba tahun-tahun sebelumnya yang belum ditutup ke laba ditahan
        $prev = collect($this->balances(null, ($year - 1).'-12-31', ['revenue', 'expense']));
        $prevPl = round($prev->where('type', 'revenue')->sum('amount') - $prev->where('type', 'expense')->sum('amount'), 2);

        $equity = $rows->where('type', 'equity')->values()->all();
        if (abs($prevPl) > 0.004) {
            $equity[] = ['code' => '', 'name' => 'Laba tahun lalu (belum ditutup)', 'amount' => $prevPl];
        }
        $equity[] = ['code' => '', 'name' => 'Laba berjalan '.$year, 'amount' => $pl];

        $ta = round($rows->where('type', 'asset')->sum('amount'), 2);
        $tl = round($rows->where('type', 'liability')->sum('amount'), 2);
        $te = round(collect($equity)->sum('amount'), 2);

        return [
            'assets' => $rows->where('type', 'asset')->values(), 'liabilities' => $rows->where('type', 'liability')->values(), 'equity' => $equity,
            'total_assets' => $ta, 'total_liabilities' => $tl, 'total_equity' => $te,
            'balanced' => abs($ta - $tl - $te) < 0.01,
        ];
    }

    /** Arus kas metode langsung, dikelompokkan menurut sumber jurnal. */
    public function cashFlow(string $from, string $until): array
    {
        $cashIds = Account::query()->where('is_cash', true)->pluck('id');
        $opening = (float) DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->whereIn('l.account_id', $cashIds)->where('j.date', '<', $from)->selectRaw('COALESCE(SUM(l.debit - l.credit),0) v')->value('v');

        $labels = [
            'pembayaran' => ['operasi', 'Penerimaan dari siswa'],
            'biaya' => ['operasi', 'Pembayaran biaya operasional'],
            'komisi' => ['operasi', 'Pembayaran komisi agen'],
            'pajak' => ['operasi', 'Setoran pajak'],
            'penerusan' => ['titipan', 'Penerusan dana titipan ke kampus'],
            'kas' => ['operasi', 'Kas masuk/keluar lain'],
            'manual' => ['lain', 'Jurnal manual (investasi/pendanaan)'],
            'tagihan' => ['operasi', 'Tagihan'],
        ];
        $rows = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->whereIn('l.account_id', $cashIds)->whereBetween('j.date', [$from, $until])
            ->groupBy('j.source')->selectRaw('j.source, SUM(l.debit) d, SUM(l.credit) c')->get();

        $groups = [];
        foreach ($rows as $r) {
            [$g, $label] = $labels[$r->source] ?? ['lain', $r->source];
            if ($r->source === 'kas') { // transfer antar rekening saling hapus
                $net = round($r->d - $r->c, 2);
                if (abs($net) < 0.01) {
                    continue;
                }
                $groups[$g][] = ['label' => $label, 'amount' => $net];
                continue;
            }
            if ($r->d > 0) {
                $groups[$g][] = ['label' => $label.' (masuk)', 'amount' => round((float) $r->d, 2)];
            }
            if ($r->c > 0) {
                $groups[$g][] = ['label' => $label.' (keluar)', 'amount' => -round((float) $r->c, 2)];
            }
        }
        $net = round(collect($groups)->flatten(1)->sum('amount'), 2);

        return ['groups' => $groups, 'opening' => round($opening, 2), 'net' => $net, 'closing' => round($opening + $net, 2)];
    }
}
