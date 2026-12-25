<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Partner;
use App\Models\Remittance;
use App\Models\Student;
use App\Services\ApprovalService;
use App\Services\InvoiceService;
use App\Services\JournalService;
use App\Services\Numbering;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Transaksi contoh agar layar keuangan berisi. Semua lewat service sehingga jurnal seimbang. */
class DemoFinanceSeeder extends Seeder
{
    public function run(): void
    {
        if (\App\Models\Journal::query()->exists()) {
            return; // sudah pernah diisi
        }
        $j = app(JournalService::class);
        $inv = app(InvoiceService::class);
        $appr = app(ApprovalService::class);
        $acc = fn (string $code) => Account::query()->where('code', $code)->firstOrFail();
        $st = fn (string $code) => Student::query()->where('code', $code)->firstOrFail();
        $day = fn (int $monthsAgo, int $d) => Carbon::today()->subMonthsNoOverflow($monthsAgo)->day($monthsAgo === 0 ? min($d, Carbon::today()->day) : min($d, 28))->toDateString();
        $kurs = ['MYR' => 3660, 'CNY' => 2200];

        // Saldo awal (akhir tahun lalu)
        $j->post(Carbon::today()->subYear()->endOfYear()->toDateString(), 'Saldo awal', 'manual', [
            ['account' => '1-1110', 'debit' => 1200000000], ['account' => '1-1120', 'debit' => 600000000],
            ['account' => '1-1130', 'debit' => 82000 * $kurs['MYR'], 'fx_amount' => 82000], ['account' => '1-1140', 'debit' => 68000 * $kurs['CNY'], 'fx_amount' => 68000],
            ['account' => '1-1150', 'debit' => 25000000], ['account' => '1-2100', 'debit' => 180000000],
            ['account' => '3-1000', 'credit' => 500000000], ['account' => '2-1100', 'credit' => 850000000],
            ['account' => '3-2000', 'credit' => 1200000000 + 600000000 + 82000 * $kurs['MYR'] + 68000 * $kurs['CNY'] + 25000000 + 180000000 - 500000000 - 850000000],
        ]);

        // Biaya rutin 6 bulan terakhir (sudah disetujui)
        for ($m = 5; $m >= 0; $m--) {
            foreach ([['5-1100', 'Gaji & tunjangan staf', 95000000, 25], ['5-1200', 'Sewa kantor', 25000000, 2], ['5-1300', 'Listrik, internet & telepon', 6200000, 5],
                ['5-1400', 'Iklan media sosial', 9500000, 12], ['5-1800', 'ATK & perlengkapan', 1750000, 8]] as [$code, $desc, $amount, $d]) {
                $e = Expense::create(['number' => Numbering::next('BK', $day($m, $d)), 'date' => $day($m, $d), 'account_id' => $acc($code)->id, 'description' => $desc,
                    'amount' => $amount, 'charge_to' => 'atmaja', 'cash_account_id' => $acc($code === '5-1800' ? '1-1150' : '1-1110')->id, 'status' => 'pending']);
                $appr->postFor($e->load('account', 'cashAccount'));
            }
        }

        // Tagihan layanan & titipan
        $penampung = $acc('1-1120')->id;
        $ops = $acc('1-1110')->id;
        $layanan = $acc('4-1100')->id;
        $titipan = $acc('2-1100')->id;
        foreach ([
            ['AGE-26-0418', 5, 'Biaya layanan Global Edu Malaysia', 18500000, [18500000]],
            ['AGE-26-0392', 5, 'Biaya layanan Global Edu Tiongkok', 22000000, [11000000]],
            ['AGE-26-0431', 3, 'Biaya layanan Global Edu Malaysia', 18500000, []],
            ['AGE-26-0377', 6, 'Biaya layanan Global Edu Malaysia', 18500000, [18500000]],
            ['AGE-26-0402', 2, 'Biaya layanan Global Edu Malaysia', 18500000, [9250000]],
            ['AGE-26-0450', 1, 'Biaya layanan Global Edu Malaysia', 18500000, []],
        ] as [$code, $m, $desc, $total, $pays]) {
            $i = $inv->create(['student_id' => $st($code)->id, 'date' => $day($m, 10), 'due_date' => $day($m - 1, 10), 'kind' => 'layanan', 'description' => $desc],
                [['description' => $desc, 'account_id' => $layanan, 'amount' => $total, 'currency' => 'IDR']]);
            foreach ($pays as $a) {
                $inv->pay($i, ['date' => $day($m, 15), 'amount' => $a, 'method' => 'transfer', 'cash_account_id' => $ops]);
            }
        }
        foreach ([
            ['AGE-26-0418', 1, 'Tuition semester 1 · UPM', 9250, true],
            ['AGE-26-0377', 2, 'Tuition semester 1 · UM', 9750, true],
            ['AGE-26-0402', 0, 'Tuition semester 1 · UPM', 9250, false],
        ] as [$code, $m, $desc, $myr, $paid]) {
            $idr = $myr * $kurs['MYR'];
            $i = $inv->create(['student_id' => $st($code)->id, 'date' => $day($m, 3), 'due_date' => Carbon::parse($day($m, 3))->addDays(14)->toDateString(), 'kind' => 'titipan', 'description' => $desc],
                [['description' => $desc." (MYR {$myr})", 'account_id' => $titipan, 'amount' => $idr, 'currency' => 'MYR', 'fx_amount' => $myr, 'fx_rate' => $kurs['MYR']]]);
            if ($paid) {
                $inv->pay($i, ['date' => Carbon::parse($day($m, 3))->addDays(5)->toDateString(), 'amount' => $idr, 'method' => 'transfer', 'cash_account_id' => $penampung]);
            }
        }

        // Pendapatan program (kursus HSK) per bulan
        for ($m = 5; $m >= 0; $m--) {
            $j->post($day($m, 20), 'Pendapatan kelas HSK bulan berjalan', 'kas', [['account' => '1-1110', 'debit' => 120000000 + $m * 5000000], ['account' => '4-1200', 'credit' => 120000000 + $m * 5000000]]);
        }

        // Konversi rupiah penampung → MYR, lalu penerusan ke UM (disetujui) & UPM (menunggu)
        $j->post($day(1, 22), 'Konversi penampung ke MYR', 'kas', [
            ['account' => '1-1130', 'debit' => 9750 * $kurs['MYR'], 'fx_amount' => 9750], ['account' => '1-1120', 'credit' => 9750 * $kurs['MYR']],
        ]);
        $um = Partner::query()->where('name', 'Universiti Malaya')->first();
        $r = Remittance::create(['number' => Numbering::next('PN', $day(1, 25)), 'date' => $day(1, 25), 'partner_id' => $um->id, 'destination' => $um->name, 'purpose' => 'Tuition semester 1 intake Feb',
            'from_account_id' => $acc('1-1130')->id, 'currency' => 'MYR', 'fx_amount' => 9750, 'fx_rate' => $kurs['MYR'], 'amount' => 9750 * $kurs['MYR']]);
        $r->items()->create(['student_id' => $st('AGE-26-0377')->id, 'amount' => 9750 * $kurs['MYR']]);
        $appr->approve($appr->request($r, 'penerusan', "Penerusan ke {$r->destination} · {$r->purpose}", (float) $r->amount));

        $upm = Partner::query()->where('name', 'Universiti Putra Malaysia')->first();
        $r2 = Remittance::create(['number' => Numbering::next('PN', $day(0, 1)), 'date' => $day(0, 1), 'partner_id' => $upm->id, 'destination' => $upm->name, 'purpose' => 'Tuition semester 1 · Nabila',
            'from_account_id' => $acc('1-1130')->id, 'currency' => 'MYR', 'fx_amount' => 9250, 'fx_rate' => $kurs['MYR'], 'amount' => 9250 * $kurs['MYR']]);
        $r2->items()->create(['student_id' => $st('AGE-26-0418')->id, 'amount' => 9250 * $kurs['MYR']]);
        $appr->request($r2, 'penerusan', "Penerusan ke {$r2->destination} · {$r2->purpose}", (float) $r2->amount);

        // Biaya besar menunggu persetujuan
        $e = Expense::create(['number' => Numbering::next('BK', $day(0, 2)), 'date' => $day(0, 2), 'account_id' => $acc('5-1400')->id, 'description' => 'Booth pameran pendidikan', 'vendor' => '[Penyelenggara expo]',
            'amount' => 18500000, 'charge_to' => 'atmaja', 'cash_account_id' => $ops]);
        $appr->request($e, 'biaya', $e->description, 18500000);

        // Komisi agen menunggu persetujuan
        $rah = Partner::query()->where('name', 'Rahmawati (agen perorangan)')->first();
        $gross = 7312500;
        $c = Commission::create(['number' => Numbering::next('KM', $day(0, 3)), 'kind' => 'agen', 'partner_id' => $rah->id, 'student_id' => $st('AGE-26-0402')->id, 'date' => $day(0, 3),
            'description' => 'Komisi rujukan Gilang Ramadhan', 'gross' => $gross, 'tax_type' => 'pph21', 'tax_rate' => 2.5, 'tax_amount' => round($gross * 0.025), 'net' => $gross - round($gross * 0.025),
            'status' => 'pending', 'cash_account_id' => $ops]);
        $appr->request($c, 'komisi', 'Komisi '.$rah->name.' · '.$c->description, $gross);

        // Komisi kampus: diakui & sebagian diterima
        foreach ([['Universiti Malaya', 'AGE-25-0288', 3, 28500000, true], ['Universiti Putra Malaysia', 'AGE-26-0418', 0, 25000000, false]] as [$campus, $code, $m, $amount, $received]) {
            $cp = Partner::query()->where('name', $campus)->first();
            $k = Commission::create(['number' => Numbering::next('KK', $day($m, 6)), 'kind' => 'kampus', 'partner_id' => $cp->id, 'student_id' => $st($code)->id, 'date' => $day($m, 6),
                'description' => 'Komisi penerimaan siswa', 'gross' => $amount, 'net' => $amount, 'status' => 'recognized']);
            $j->post($day($m, 6), "Komisi kampus {$k->number} · {$cp->name}", 'komisi', [['account' => '1-1400', 'debit' => $amount], ['account' => '4-1400', 'credit' => $amount]], $k);
            if ($received) {
                $j->post($day($m, 20), "Penerimaan komisi {$k->number}", 'komisi', [['account' => '1-1110', 'debit' => $amount], ['account' => '1-1400', 'credit' => $amount]], $k);
                $k->update(['status' => 'received', 'cash_account_id' => $ops]);
            }
        }
    }
}
