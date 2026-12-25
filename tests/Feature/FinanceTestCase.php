<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class FinanceTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $director;

    protected User $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccountSeeder::class);
        $this->director = User::create(['name' => 'Direktur', 'email' => 'd@test', 'password' => 'rahasia123', 'role' => 'direktur']);
        $this->finance = User::create(['name' => 'Keuangan', 'email' => 'k@test', 'password' => 'rahasia123', 'role' => 'keuangan']);
    }

    protected function student(array $attrs = []): Student
    {
        static $n = 0;
        $n++;

        return Student::create($attrs + ['code' => 'T-'.$n, 'name' => 'Siswa '.$n, 'direction' => 'out', 'stage' => 'consult', 'nationality' => 'Indonesia']);
    }

    protected function acc(string $code): Account
    {
        return Account::query()->where('code', $code)->firstOrFail();
    }

    /** Isi saldo awal rekening agar biaya/transfer bisa dibayar. */
    protected function fund(string $code, float $amount): void
    {
        app(\App\Services\JournalService::class)->post('2026-01-01', 'Saldo awal uji', 'manual', [
            ['account' => $code, 'debit' => $amount], ['account' => '3-1000', 'credit' => $amount],
        ]);
    }
}
