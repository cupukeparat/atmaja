<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Partner;
use App\Models\Remittance;
use App\Models\Student;
use App\Services\ApprovalService;
use App\Services\Numbering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RemittanceController extends Controller
{
    public function index()
    {
        $today = today()->toDateString();

        return Inertia::render('Keuangan/Penerusan', [
            'remittances' => Remittance::query()->with(['partner:id,name', 'fromAccount:id,name,currency', 'items.student:id,name'])->latest('date')->latest('id')->limit(50)->get(),
            'partners' => Partner::query()->where('type', 'kampus')->orderBy('name')->get(['id', 'name', 'country']),
            'accounts' => Account::query()->where('is_cash', true)->where('code', '!=', config('atmaja.accounts.kas_ops'))->orderBy('code')->get(['id', 'code', 'name', 'currency']),
            'students' => Student::query()->orderBy('name')->get(['id', 'code', 'name', 'destination']),
            'trustBalance' => Account::code('utang_titipan')->balance($today),
            'kpi' => [
                'pending' => (float) Remittance::query()->where('status', 'pending')->sum('amount'),
                'yearSent' => (float) Remittance::query()->where('status', 'approved')->whereYear('date', now()->year)->sum('amount'),
            ],
        ]);
    }

    public function store(Request $request, ApprovalService $approvals)
    {
        $data = $request->validate([
            'date' => 'required|date', 'partner_id' => 'nullable|exists:partners,id', 'destination' => 'required|string|max:160',
            'purpose' => 'required|string|max:255', 'from_account_id' => 'required|exists:accounts,id',
            'currency' => 'required|in:IDR,MYR,CNY,USD', 'fx_amount' => 'nullable|required_unless:currency,IDR|numeric|min:0', 'fx_rate' => 'nullable|required_unless:currency,IDR|numeric|min:0',
            'amount' => 'required|numeric|min:1',
            'items' => 'array', 'items.*.student_id' => 'required|exists:students,id', 'items.*.amount' => 'required|numeric|min:1',
        ]);
        $from = Account::findOrFail($data['from_account_id']);
        if ($from->currency !== $data['currency']) {
            throw ValidationException::withMessages(['from_account_id' => "Rekening sumber harus bermata uang {$data['currency']}."]);
        }
        $alloc = collect($data['items'] ?? [])->sum('amount');
        if ($alloc > (float) $data['amount'] + 0.004) {
            throw ValidationException::withMessages(['items' => 'Total rincian siswa melebihi nominal penerusan.']);
        }
        if ((float) $data['amount'] > $from->balance() + 0.004) {
            throw ValidationException::withMessages(['amount' => 'Saldo rekening sumber tidak cukup.']);
        }

        $r = DB::transaction(function () use ($data, $approvals) {
            $r = Remittance::create(collect($data)->except('items')->all() + ['number' => Numbering::next('PN', $data['date']), 'created_by' => auth()->id()]);
            $r->items()->createMany($data['items'] ?? []);
            $approvals->request($r, 'penerusan', "Penerusan ke {$r->destination} · {$r->purpose}", (float) $r->amount);

            return $r;
        });

        return back()->with('success', "Penerusan {$r->number} diajukan ke direktur.");
    }
}
