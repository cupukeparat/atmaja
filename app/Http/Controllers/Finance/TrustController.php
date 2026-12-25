<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Remittance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Dana titipan siswa = liabilitas (bukan pendapatan Atmaja). */
class TrustController extends Controller
{
    public function index(Request $request)
    {
        $trust = Account::code('utang_titipan');
        $q = $request->input('q');

        $perStudent = DB::table('journal_lines as l')->join('students as s', 's.id', '=', 'l.student_id')
            ->where('l.account_id', $trust->id)
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('s.name', 'ilike', "%{$q}%")->orWhere('s.destination', 'ilike', "%{$q}%")))
            ->groupBy('s.id', 's.name', 's.code', 's.destination')
            ->selectRaw('s.id, s.name, s.code, s.destination, SUM(l.credit) received, SUM(l.debit) used, SUM(l.credit - l.debit) balance')
            ->orderByDesc('balance')->get();

        $student = $request->integer('student');
        $card = $student ? DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')
            ->where('l.account_id', $trust->id)->where('l.student_id', $student)->orderBy('j.date')->orderBy('j.id')
            ->get(['j.date', 'j.number', 'j.description', 'l.credit as in', 'l.debit as out']) : null;

        $coveringIds = Account::query()->where('is_cash', true)->where('code', '!=', config('atmaja.accounts.kas_ops'))->pluck('id');

        return Inertia::render('Keuangan/Titipan', [
            'balance' => $trust->balance(),
            'received' => (float) DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->where('l.account_id', $trust->id)->whereYear('j.date', now()->year)->sum('l.credit'),
            'forwarded' => (float) Remittance::query()->where('status', 'approved')->whereYear('date', now()->year)->sum('amount'),
            'covering' => Account::query()->whereIn('id', $coveringIds)->get()->sum(fn ($a) => $a->balance()),
            'perStudent' => $perStudent,
            'card' => $card, 'cardStudent' => $student,
            'filters' => ['q' => $q],
        ]);
    }
}
