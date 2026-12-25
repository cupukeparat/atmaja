<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\InvoiceService;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->input('f', 'open');
        $q = $request->input('q');
        $today = today()->toDateString();
        $invoices = Invoice::query()->with(['student:id,code,name', 'items.account:id,code,name'])
            ->when($f === 'open', fn ($w) => $w->open())
            ->when($f === 'overdue', fn ($w) => $w->open()->where('due_date', '<', $today))
            ->when($f === 'paid', fn ($w) => $w->where('status', 'paid'))
            ->when(in_array($f, ['layanan', 'titipan'], true), fn ($w) => $w->open()->where('kind', $f))
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('number', 'ilike', "%{$q}%")->orWhere('description', 'ilike', "%{$q}%")->orWhereHas('student', fn ($s) => $s->where('name', 'ilike', "%{$q}%"))))
            ->orderBy('due_date')->paginate(25)->withQueryString();

        $open = Invoice::query()->open()->get(['total', 'paid', 'due_date']);
        $aging = ['current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0];
        foreach ($open as $i) {
            $late = today()->diffInDays($i->due_date, false) * -1;
            $k = $late <= 0 ? 'current' : ($late <= 30 ? 'd30' : ($late <= 60 ? 'd60' : 'd90'));
            $aging[$k] += $i->balance;
        }

        return Inertia::render('Keuangan/Tagihan', [
            'invoices' => $invoices,
            'filters' => ['f' => $f, 'q' => $q],
            'aging' => $aging,
            'kpi' => ['open' => $open->sum('balance'), 'count' => $open->count(), 'paidMonth' => (float) Payment::query()->where('date', '>=', today()->startOfMonth())->sum('amount')],
            'payments' => Payment::query()->with(['invoice:id,number,student_id', 'invoice.student:id,name', 'cashAccount:id,name'])->latest('date')->latest('id')->limit(20)->get(),
            'students' => Student::query()->orderBy('name')->get(['id', 'code', 'name']),
            'revenueAccounts' => Account::query()->where('type', 'revenue')->where('active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'trustAccount' => Account::code('utang_titipan')->only('id', 'code', 'name'),
            'cashAccounts' => Account::query()->where('is_cash', true)->where('currency', 'IDR')->orderBy('code')->get(['id', 'code', 'name']),
            'penampungId' => Account::code('kas_penampung')->id,
            'opsId' => Account::code('kas_ops')->id,
        ]);
    }

    public function store(Request $request, InvoiceService $service)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id', 'date' => 'required|date', 'due_date' => 'required|date|after_or_equal:date',
            'kind' => 'required|in:layanan,titipan', 'description' => 'required|string|max:255',
            'items' => 'required|array|min:1', 'items.*.description' => 'required|string|max:255', 'items.*.account_id' => 'required|exists:accounts,id',
            'items.*.currency' => 'required|in:IDR,MYR,CNY,USD', 'items.*.fx_amount' => 'nullable|numeric|min:0', 'items.*.fx_rate' => 'nullable|numeric|min:0',
            'items.*.amount' => 'required|numeric|min:1',
        ]);
        $trustId = Account::code('utang_titipan')->id;
        foreach ($data['items'] as $i => $it) {
            $acc = Account::find($it['account_id']);
            if ($data['kind'] === 'titipan' && $acc->id !== $trustId) {
                throw ValidationException::withMessages(["items.{$i}.account_id" => 'Tagihan titipan harus memakai akun Utang dana titipan.']);
            }
            if ($data['kind'] === 'layanan' && $acc->type !== 'revenue') {
                throw ValidationException::withMessages(["items.{$i}.account_id" => 'Tagihan layanan harus memakai akun pendapatan.']);
            }
        }
        $invoice = $service->create($data, $data['items']);

        return back()->with('success', "Tagihan {$invoice->number} dibuat.");
    }

    public function pay(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $data = $request->validate([
            'date' => 'required|date', 'amount' => 'required|numeric|min:1', 'method' => 'required|in:transfer,tunai',
            'cash_account_id' => 'required|exists:accounts,id', 'reference' => 'nullable|string|max:120', 'notes' => 'nullable|string|max:500',
        ]);
        $payment = $service->pay($invoice, $data);

        return back()->with('success', "Pembayaran tersimpan. Kwitansi {$payment->number}.");
    }

    public function receipt(Payment $payment)
    {
        $payment->load(['invoice.student', 'invoice.items', 'cashAccount']);

        return Inertia::render('Keuangan/Kwitansi', ['payment' => $payment, 'company' => config('atmaja.company')]);
    }

    /** Batalkan tagihan yang belum dibayar sama sekali: jurnal dibalik. */
    public function void(Invoice $invoice, JournalService $journals)
    {
        if ((float) $invoice->paid > 0 || $invoice->status === 'void') {
            return back()->with('error', 'Tagihan yang sudah ada pembayarannya tidak bisa dibatalkan.');
        }
        DB::transaction(function () use ($invoice, $journals) {
            $lines = [['account' => 'piutang_siswa', 'credit' => (float) $invoice->total, 'student_id' => $invoice->student_id]];
            foreach ($invoice->items as $it) {
                $lines[] = ['account' => (int) $it->account_id, 'debit' => (float) $it->amount, 'student_id' => $invoice->student_id];
            }
            $journals->post(today()->toDateString(), "Pembatalan tagihan {$invoice->number}", 'tagihan', $lines, $invoice);
            $invoice->update(['status' => 'void']);
        });

        return back()->with('success', "Tagihan {$invoice->number} dibatalkan.");
    }
}
