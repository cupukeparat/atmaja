<?php

namespace Tests\Feature;

use App\Services\ReportService;
use Database\Seeders\DemoFinanceSeeder;
use Database\Seeders\MasterSeeder;

class ReportTest extends FinanceTestCase
{
    public function test_demo_data_produces_a_balanced_balance_sheet(): void
    {
        $this->seed([MasterSeeder::class, DemoFinanceSeeder::class]);
        $bs = app(ReportService::class)->balanceSheet(today()->toDateString());
        $this->assertTrue($bs['balanced'], 'Aset harus = liabilitas + ekuitas');

        $cf = app(ReportService::class)->cashFlow(today()->startOfYear()->toDateString(), today()->toDateString());
        $cash = \App\Models\Account::query()->where('is_cash', true)->get()->sum(fn ($a) => $a->balance());
        $this->assertEqualsWithDelta($cash, $cf['closing'], 0.01);
    }

    public function test_every_finance_page_renders_with_demo_data(): void
    {
        $this->seed([MasterSeeder::class, DemoFinanceSeeder::class]);
        foreach (['/', '/siswa', '/dokumen', '/program', '/keuangan', '/keuangan/persetujuan', '/keuangan/tagihan', '/keuangan/pembayaran-online', '/keuangan/penerusan',
            '/keuangan/pendapatan', '/keuangan/biaya', '/keuangan/komisi', '/keuangan/kas', '/keuangan/jurnal', '/keuangan/laporan', '/keuangan/titipan', '/pengaturan'] as $url) {
            $this->actingAs($this->director)->get($url)->assertOk();
        }
        $s = \App\Models\Student::first();
        $this->actingAs($this->director)->get("/siswa/{$s->id}")->assertOk();
    }
}
