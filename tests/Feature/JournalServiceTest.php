<?php

namespace Tests\Feature;

use App\Models\JournalLine;
use App\Services\JournalService;
use InvalidArgumentException;

class JournalServiceTest extends FinanceTestCase
{
    public function test_balanced_journal_is_saved_with_sequential_number(): void
    {
        $s = app(JournalService::class);
        $j1 = $s->post('2026-12-01', 'Uji', 'manual', [['account' => '1-1110', 'debit' => 1000], ['account' => '3-1000', 'credit' => 1000]]);
        $j2 = $s->post('2026-12-02', 'Uji 2', 'manual', [['account' => 'kas_ops', 'debit' => 500], ['account' => '3-1000', 'credit' => 500]]);

        $this->assertSame('JU-2612-0001', $j1->number);
        $this->assertSame('JU-2612-0002', $j2->number);
        $this->assertSame(1500.0, $this->acc('1-1110')->balance());
    }

    public function test_unbalanced_journal_is_rejected_and_nothing_saved(): void
    {
        $this->expectException(InvalidArgumentException::class);
        try {
            app(JournalService::class)->post('2026-12-01', 'Salah', 'manual', [['account' => '1-1110', 'debit' => 1000], ['account' => '3-1000', 'credit' => 900]]);
        } finally {
            $this->assertSame(0, JournalLine::count());
        }
    }

    public function test_single_line_and_negative_values_are_rejected(): void
    {
        $s = app(JournalService::class);
        $this->assertThrows(fn () => $s->post('2026-12-01', 'x', 'manual', [['account' => '1-1110', 'debit' => 10]]), InvalidArgumentException::class);
        $this->assertThrows(fn () => $s->post('2026-12-01', 'x', 'manual', [['account' => '1-1110', 'debit' => -10], ['account' => '3-1000', 'credit' => -10]]), InvalidArgumentException::class);
        $this->assertThrows(fn () => $s->post('2026-12-01', 'x', 'manual', [['account' => '9-9999', 'debit' => 10], ['account' => '3-1000', 'credit' => 10]]), InvalidArgumentException::class);
    }

    public function test_manual_journal_endpoint_shows_validation_error_when_unbalanced(): void
    {
        $this->actingAs($this->finance)->post('/keuangan/jurnal', [
            'date' => '2026-12-01', 'description' => 'Salah',
            'lines' => [['account_id' => $this->acc('1-1110')->id, 'debit' => 100], ['account_id' => $this->acc('3-1000')->id, 'credit' => 90]],
        ])->assertSessionHasErrors('lines');
    }
}
