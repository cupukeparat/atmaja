<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Journal;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use InvalidArgumentException;
use Illuminate\Validation\ValidationException;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $source = $request->input('source');
        $q = $request->input('q');

        return Inertia::render('Keuangan/Jurnal', [
            'journals' => Journal::query()->with(['lines.account:id,code,name', 'creator:id,name'])
                ->when($source, fn ($w) => $w->where('source', $source))
                ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('number', 'ilike', "%{$q}%")->orWhere('description', 'ilike', "%{$q}%")))
                ->latest('date')->latest('id')->paginate(30)->withQueryString(),
            'accounts' => Account::query()->orderBy('code')->get(['id', 'code', 'name', 'type', 'category', 'is_cash', 'currency']),
            'sources' => Journal::SOURCES,
            'filters' => ['source' => $source, 'q' => $q],
        ]);
    }

    public function store(Request $request, JournalService $journals)
    {
        $d = $request->validate([
            'date' => 'required|date', 'description' => 'required|string|max:255',
            'lines' => 'required|array|min:2', 'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0', 'lines.*.credit' => 'nullable|numeric|min:0', 'lines.*.memo' => 'nullable|string|max:255',
        ]);
        try {
            $j = $journals->post($d['date'], $d['description'], 'manual', collect($d['lines'])->map(fn ($l) => [
                'account' => (int) $l['account_id'], 'debit' => (float) ($l['debit'] ?? 0), 'credit' => (float) ($l['credit'] ?? 0), 'memo' => $l['memo'] ?? null,
            ])->all());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        return back()->with('success', "Jurnal {$j->number} disimpan.");
    }
}
