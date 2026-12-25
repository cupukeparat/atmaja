<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Expense;

class ApprovalTest extends FinanceTestCase
{
    private function expense(int $amount)
    {
        return $this->actingAs($this->finance)->post('/keuangan/biaya', [
            'date' => '2026-12-10', 'account_id' => $this->acc('5-1400')->id, 'description' => 'Brosur expo', 'amount' => $amount,
            'charge_to' => 'atmaja', 'cash_account_id' => $this->acc('1-1110')->id,
        ]);
    }

    public function test_small_expense_is_posted_immediately(): void
    {
        $this->fund('1-1110', 10000000);
        $this->expense(1500000)->assertSessionHasNoErrors();
        $this->assertSame('approved', Expense::first()->status);
        $this->assertSame(1500000.0, $this->acc('5-1400')->balance());
        $this->assertSame(0, Approval::count());
    }

    public function test_large_expense_waits_for_director_then_posts(): void
    {
        $this->fund('1-1110', 10000000);
        $this->expense(3500000);
        $e = Expense::first();
        $this->assertSame('pending', $e->status);
        $this->assertSame(0.0, $this->acc('5-1400')->balance());

        // staf keuangan tidak boleh memutuskan
        $this->actingAs($this->finance)->post('/keuangan/persetujuan/setujui', ['ids' => [Approval::first()->id]])->assertForbidden();

        $this->actingAs($this->director)->post('/keuangan/persetujuan/setujui', ['ids' => [Approval::first()->id]])->assertRedirect();
        $this->assertSame('approved', $e->fresh()->status);
        $this->assertSame(3500000.0, $this->acc('5-1400')->balance());
    }

    public function test_reject_requires_reason(): void
    {
        $this->fund('1-1110', 10000000);
        $this->expense(3500000);
        $a = Approval::first();
        $this->actingAs($this->director)->post("/keuangan/persetujuan/{$a->id}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->director)->post("/keuangan/persetujuan/{$a->id}/tolak", ['reason' => 'Nota tidak jelas'])->assertRedirect();
        $this->assertSame('rejected', Expense::first()->status);
        $this->assertSame(0.0, $this->acc('5-1400')->balance());
    }

    public function test_expense_larger_than_cash_balance_is_refused(): void
    {
        $this->expense(1000)->assertSessionHasErrors('amount');
    }
}
