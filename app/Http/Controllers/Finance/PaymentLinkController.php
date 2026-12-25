<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentLink;
use App\Services\WhatsAppService;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;

class PaymentLinkController extends Controller
{
    public function index(Request $request, XenditService $xendit)
    {
        return Inertia::render('Keuangan/PembayaranOnline', [
            'links' => PaymentLink::query()->with('invoice:id,number,student_id,description', 'invoice.student:id,name,phone')->latest()->paginate(25),
            'openInvoices' => Invoice::query()->open()->with('student:id,name')->orderBy('due_date')->get(['id', 'number', 'student_id', 'description', 'total', 'paid', 'due_date', 'kind']),
            'configured' => $xendit->configured(),
            'kpi' => [
                'pending' => (float) PaymentLink::query()->where('status', 'pending')->sum('amount'),
                'paidMonth' => (float) PaymentLink::query()->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'count' => PaymentLink::query()->where('status', 'pending')->count(),
            ],
        ]);
    }

    public function store(Request $request, Invoice $invoice, XenditService $xendit, WhatsAppService $wa)
    {
        $data = $request->validate(['channel' => 'required|in:invoice,va,qris', 'amount' => 'required|numeric|min:1', 'bank_code' => 'required_if:channel,va|nullable|in:BCA,BNI,BRI,MANDIRI,PERMATA,BSI', 'send_wa' => 'boolean']);
        try {
            $link = match ($data['channel']) {
                'va' => $xendit->createVirtualAccount($invoice, (float) $data['amount'], $data['bank_code']),
                'qris' => $xendit->createQris($invoice, (float) $data['amount']),
                default => $xendit->createInvoiceLink($invoice, (float) $data['amount']),
            };
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuat link: '.$e->getMessage());
        }

        if ($request->boolean('send_wa')) {
            $s = $invoice->student;
            $wa->sendToStudent($s, 'wali', $wa->render('reminder_bayar', [
                'sapaan' => $s->guardian_name ?: 'Bapak/Ibu', 'nomor' => $invoice->number,
                'jumlah' => 'Rp '.number_format((float) $data['amount'], 0, ',', '.'), 'tenggat' => $invoice->due_date->translatedFormat('j F Y'),
                'link' => route('bayar.show', $link->token),
            ]), 'reminder_bayar');
        }

        return back()->with('success', 'Link pembayaran dibuat.');
    }

    /** Halaman bayar publik untuk siswa/wali */
    public function public(string $token)
    {
        $link = PaymentLink::query()->where('token', $token)->with(['invoice:id,number,student_id,description,due_date', 'invoice.student:id,name'])->firstOrFail();

        return Inertia::render('Bayar/Show', [
            'link' => $link->only('channel', 'amount', 'url', 'bank_code', 'va_number', 'qr_string', 'status', 'expires_at', 'paid_at'),
            'invoice' => ['number' => $link->invoice->number, 'description' => $link->invoice->description, 'student' => $link->invoice->student->name],
            'company' => config('atmaja.company'),
        ]);
    }
}
