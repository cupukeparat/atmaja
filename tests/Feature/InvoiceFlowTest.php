<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Validation\ValidationException;

class InvoiceFlowTest extends FinanceTestCase
{
    private function invoice(string $kind = 'layanan', float $amount = 18500000): Invoice
    {
        $acc = $kind === 'titipan' ? $this->acc('2-1100') : $this->acc('4-1100');

        return app(InvoiceService::class)->create(
            ['student_id' => $this->student()->id, 'date' => '2026-12-01', 'due_date' => '2026-12-15', 'kind' => $kind, 'description' => 'Uji'],
            [['description' => 'Uji', 'account_id' => $acc->id, 'amount' => $amount, 'currency' => 'IDR']],
        );
    }

    public function test_service_invoice_posts_receivable_and_revenue(): void
    {
        $this->invoice();
        $this->assertSame(18500000.0, $this->acc('1-1300')->balance());
        $this->assertSame(18500000.0, $this->acc('4-1100')->balance());
    }

    public function test_trust_invoice_is_a_liability_not_revenue(): void
    {
        $this->invoice('titipan', 33855000);
        $this->assertSame(33855000.0, $this->acc('2-1100')->balance());
        $this->assertSame(0.0, $this->acc('4-1100')->balance());
    }

    public function test_partial_then_full_payment_updates_status(): void
    {
        $inv = $this->invoice();
        $svc = app(InvoiceService::class);
        $svc->pay($inv, ['date' => '2026-12-05', 'amount' => 8500000, 'method' => 'transfer', 'cash_account_id' => $this->acc('1-1110')->id]);
        $this->assertSame('partial', $inv->fresh()->status);
        $svc->pay($inv, ['date' => '2026-12-06', 'amount' => 10000000, 'method' => 'transfer', 'cash_account_id' => $this->acc('1-1110')->id]);
        $this->assertSame('paid', $inv->fresh()->status);
        $this->assertSame(0.0, $this->acc('1-1300')->balance());
        $this->assertSame(18500000.0, $this->acc('1-1110')->balance());
    }

    public function test_overpayment_is_blocked(): void
    {
        $inv = $this->invoice('layanan', 1000000);
        $this->expectException(ValidationException::class);
        app(InvoiceService::class)->pay($inv, ['date' => '2026-12-05', 'amount' => 1000001, 'method' => 'transfer', 'cash_account_id' => $this->acc('1-1110')->id]);
    }

    public function test_trust_payment_cannot_go_to_operational_account(): void
    {
        $inv = $this->invoice('titipan', 1000000);
        $this->expectException(ValidationException::class);
        app(InvoiceService::class)->pay($inv, ['date' => '2026-12-05', 'amount' => 1000000, 'method' => 'transfer', 'cash_account_id' => $this->acc('1-1110')->id]);
    }

    public function test_void_reverses_journal(): void
    {
        $inv = $this->invoice();
        $this->actingAs($this->finance)->post("/keuangan/tagihan/{$inv->id}/batal")->assertRedirect();
        $this->assertSame('void', $inv->fresh()->status);
        $this->assertSame(0.0, $this->acc('1-1300')->balance());
        $this->assertSame(0.0, $this->acc('4-1100')->balance());
    }
}
