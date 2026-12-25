<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Student;
use App\Services\ApprovalService;
use App\Services\Numbering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $actual = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.type', 'expense')->whereYear('j.date', $year)->groupBy('a.id')->selectRaw('a.id, SUM(l.debit - l.credit) v')->pluck('v', 'id');
        $monthly = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.type', 'expense')->whereYear('j.date', $year)->groupByRaw('EXTRACT(MONTH FROM j.date), a.category')
            ->selectRaw('EXTRACT(MONTH FROM j.date)::int m, a.category g, SUM(l.debit - l.credit) v')->get();
        $budgets = Budget::query()->where('year', $year)->pluck('amount', 'account_id');

        return Inertia::render('Keuangan/Biaya', [
            'year' => $year,
            'accounts' => Account::query()->where('type', 'expense')->orderBy('code')->get(['id', 'code', 'name', 'category'])->map(fn ($a) => $a->toArray() + [
                'actual' => (float) ($actual[$a->id] ?? 0), 'budget' => (float) ($budgets[$a->id] ?? 0),
            ]),
            'monthly' => collect(range(1, 12))->map(fn ($m) => [
                'm' => $m,
                'tetap' => (float) $monthly->where('m', $m)->where('g', 'Biaya tetap')->sum('v'),
                'variabel' => (float) $monthly->where('m', $m)->where('g', '!=', 'Biaya tetap')->sum('v'),
            ]),
            'expenses' => Expense::query()->with(['account:id,code,name', 'cashAccount:id,name', 'student:id,name', 'approval:id,approvable_id,approvable_type,status,reason'])->latest('date')->latest('id')->paginate(25),
            'cashAccounts' => Account::query()->where('is_cash', true)->where('currency', 'IDR')->orderBy('code')->get(['id', 'code', 'name']),
            'students' => Student::query()->orderBy('name')->get(['id', 'name']),
            'threshold' => config('atmaja.approval_threshold'),
        ]);
    }

    public function store(Request $request, ApprovalService $approvals)
    {
        $d = $request->validate([
            'date' => 'required|date', 'account_id' => 'required|exists:accounts,id', 'description' => 'required|string|max:255', 'vendor' => 'nullable|string|max:160',
            'amount' => 'required|numeric|min:1', 'charge_to' => 'required|in:atmaja,titipan,siswa', 'student_id' => 'nullable|required_unless:charge_to,atmaja|exists:students,id',
            'cash_account_id' => 'required|exists:accounts,id', 'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        if (Account::find($d['account_id'])->type !== 'expense') {
            throw ValidationException::withMessages(['account_id' => 'Pilih akun beban.']);
        }
        $cash = Account::findOrFail($d['cash_account_id']);
        if ((float) $d['amount'] > $cash->balance() + 0.004) {
            throw ValidationException::withMessages(['amount' => "Saldo {$cash->name} tidak cukup."]);
        }

        $e = DB::transaction(function () use ($d, $request, $approvals) {
            $e = Expense::create(collect($d)->except('attachment')->all() + [
                'number' => Numbering::next('BK', $d['date']),
                'attachment_path' => $request->file('attachment')?->store('nota', 'local'),
                'created_by' => auth()->id(),
            ]);
            if ((float) $e->amount > config('atmaja.approval_threshold')) {
                $approvals->request($e, 'biaya', $e->description, (float) $e->amount);
            } else {
                $approvals->postFor($e->load('account', 'cashAccount'));
            }

            return $e;
        });

        return back()->with('success', $e->status === 'approved' ? "Biaya {$e->number} dicatat." : "Biaya {$e->number} diajukan ke direktur.");
    }

    public function budgets(Request $request)
    {
        $d = $request->validate(['year' => 'required|integer|min:2020|max:2100', 'budgets' => 'required|array', 'budgets.*' => 'nullable|numeric|min:0']);
        foreach ($d['budgets'] as $accountId => $amount) {
            Budget::updateOrCreate(['year' => $d['year'], 'account_id' => $accountId], ['amount' => (float) $amount]);
        }

        return back()->with('success', "Anggaran {$d['year']} disimpan.");
    }
}
