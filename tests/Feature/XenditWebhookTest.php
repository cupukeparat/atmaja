<?php

namespace Tests\Feature;

use App\Models\PaymentLink;
use App\Services\InvoiceService;
use Illuminate\Support\Str;

class XenditWebhookTest extends FinanceTestCase
{
    private function link(): PaymentLink
    {
        $inv = app(InvoiceService::class)->create(
            ['student_id' => $this->student()->id, 'date' => '2026-12-01', 'due_date' => '2026-12-15', 'kind' => 'layanan', 'description' => 'Uji'],
            [['description' => 'Uji', 'account_id' => $this->acc('4-1100')->id, 'amount' => 5000000, 'currency' => 'IDR']],
        );

        return $inv->links()->create(['token' => Str::random(32), 'channel' => 'va', 'external_id' => $inv->number.'-ABC', 'amount' => 5000000, 'bank_code' => 'BCA']);
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->postJson('/webhooks/xendit', ['external_id' => 'x'], ['x-callback-token' => 'salah'])->assertForbidden();
    }

    public function test_paid_callback_records_payment_once(): void
    {
        $link = $this->link();
        $payload = ['external_id' => $link->external_id, 'amount' => 5000000, 'payment_id' => 'pay-1', 'bank_code' => 'BCA'];

        $this->postJson('/webhooks/xendit', $payload, ['x-callback-token' => 'token-uji'])->assertOk();
        $this->postJson('/webhooks/xendit', $payload, ['x-callback-token' => 'token-uji'])->assertOk()->assertJson(['message' => 'sudah diproses']);

        $this->assertSame('paid', $link->fresh()->status);
        $this->assertSame('paid', $link->invoice->fresh()->status);
        $this->assertSame(1, $link->invoice->payments()->count());
        // VA: Rp 4.440 biaya gateway dibukukan sebagai beban
        $this->assertSame(4440.0, $this->acc('5-1900')->balance());
        $this->assertSame(5000000.0 - 4440, $this->acc('1-1160')->balance());
    }
}
