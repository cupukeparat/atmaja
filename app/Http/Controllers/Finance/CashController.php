<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CashController extends Controller
{
    public function index(Request $request)
    {
        $accountId = $request->integer('account') ?: null;
        $today = today()->toDateString();
        $cash = Account::query()->where('is_cash', true)->orderBy('code')->get();

        $mutations = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('a.is_cash', true)->when($accountId, fn ($q) => $q->where('a.id', $accountId))
            ->orderByDesc('j.date')->orderByDesc('j.id')->limit(150)
            ->get(['j.date', 'j.number', 'j.description', 'j.source', 'a.name as account', 'a.currency', 'l.debit', 'l.credit', 'l.fx_amount']);

        return Inertia::render('Keuangan/Kas', [
            'accounts' => $cash->map(fn ($a) => ['id' => $a->id, 'code' => $a->code, 'name' => $a->name, 'bank' => $a->bank_name, 'no' => $a->account_no,
                'currency' => $a->currency, 'balance' => $a->balance($today), 'fx' => $a->currency !== 'IDR' ? $a->fxBalance($today) : null]),
            'mutations' => $mutations,
            'selected' => $accountId,
            'otherAccounts' => Account::query()->where('is_cash', false)->whereIn('type', ['revenue', 'expense', 'equity', 'liability', 'asset'])->orderBy('code')->get(['id', 'code', 'name', 'type']),
        ]);
    }

    public function store(Request $request, JournalService $journals)
    {
        $d = $request->validate([
            'kind' => 'required|in:in,out,transfer', 'date' => 'required|date', 'description' => 'required|string|max:255',
            'account_id' => 'required|exists:accounts,id', 'counter_id' => 'required|exists:accounts,id|different:account_id',
            'amount' => 'required|numeric|min:1', 'fx_amount' => 'nullable|numeric|min:0', 'counter_amount' => 'nullable|numeric|min:0', 'counter_fx' => 'nullable|numeric|min:0',
        ]);
        $acc = Account::findOrFail($d['account_id']);
        $counter = Account::findOrFail($d['counter_id']);
        abort_unless($acc->is_cash, 422, 'Rekening harus akun kas/bank.');

        if (in_array($d['kind'], ['out', 'transfer'], true) && (float) $d['amount'] > $acc->balance() + 0.004) {
            throw ValidationException::withMessages(['amount' => "Saldo {$acc->name} tidak cukup."]);
        }

        $lines = match ($d['kind']) {
            'in' => [['account' => $acc, 'debit' => (float) $d['amount'], 'fx_amount' => $d['fx_amount'] ?? null], ['account' => $counter, 'credit' => (float) $d['amount']]],
            'out' => [['account' => $counter, 'debit' => (float) $d['amount']], ['account' => $acc, 'credit' => (float) $d['amount'], 'fx_amount' => $d['fx_amount'] ?? null]],
            'transfer' => $this->transferLines($acc, $counter, $d),
        };
        $journals->post($d['date'], $d['description'], 'kas', $lines);

        return back()->with('success', 'Transaksi kas dicatat.');
    }

    /** Transfer/konversi valas. Selisih nilai Rupiah dicatat sebagai laba/rugi kurs. */
    private function transferLines(Account $from, Account $to, array $d): array
    {
        abort_unless($to->is_cash, 422, 'Rekening tujuan harus akun kas/bank.');
        $out = (float) $d['amount'];
        $in = (float) ($d['counter_amount'] ?? $out);
        $lines = [
            ['account' => $to, 'debit' => $in, 'fx_amount' => $to->currency !== 'IDR' ? ($d['counter_fx'] ?? null) : null, 'memo' => 'Transfer dari '.$from->name],
            ['account' => $from, 'credit' => $out, 'fx_amount' => $from->currency !== 'IDR' ? ($d['fx_amount'] ?? null) : null, 'memo' => 'Transfer ke '.$to->name],
        ];
        $diff = round($in - $out, 2);
        if ($diff > 0) {
            $lines[] = ['account' => '4-9200', 'credit' => $diff, 'memo' => 'Laba selisih kurs'];
        } elseif ($diff < 0) {
            $lines[] = ['account' => '5-9200', 'debit' => -$diff, 'memo' => 'Rugi selisih kurs'];
        }

        return $lines;
    }
}
