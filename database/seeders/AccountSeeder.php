<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

/** Bagan akun standar Atmaja. Sesuaikan dengan kebijakan akuntansi/konsultan pajak. */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // code, name, type, category, is_cash, currency, bank
            ['1-1110', 'Bank BCA · Operasional', 'asset', 'Kas & bank', true, 'IDR', 'BCA'],
            ['1-1120', 'Bank Mandiri · Penampung titipan', 'asset', 'Kas & bank', true, 'IDR', 'Mandiri'],
            ['1-1130', 'Rekening valas MYR', 'asset', 'Kas & bank', true, 'MYR', 'Bank valas'],
            ['1-1140', 'Rekening valas CNY', 'asset', 'Kas & bank', true, 'CNY', 'Bank valas'],
            ['1-1150', 'Kas kecil', 'asset', 'Kas & bank', true, 'IDR', null],
            ['1-1160', 'Saldo Xendit', 'asset', 'Kas & bank', true, 'IDR', 'Xendit'],
            ['1-1300', 'Piutang siswa', 'asset', 'Piutang', false, 'IDR', null],
            ['1-1400', 'Piutang komisi kampus', 'asset', 'Piutang', false, 'IDR', null],
            ['1-1500', 'Uang muka & biaya dibayar dimuka', 'asset', 'Aset lancar lain', false, 'IDR', null],
            ['1-2100', 'Peralatan kantor', 'asset', 'Aset tetap', false, 'IDR', null],
            ['1-2190', 'Akumulasi penyusutan peralatan', 'asset', 'Aset tetap', false, 'IDR', null],
            ['2-1100', 'Utang dana titipan siswa', 'liability', 'Titipan', false, 'IDR', null],
            ['2-1200', 'Utang komisi agen', 'liability', 'Utang usaha', false, 'IDR', null],
            ['2-1310', 'Utang PPh 21', 'liability', 'Utang pajak', false, 'IDR', null],
            ['2-1320', 'Utang PPh 23', 'liability', 'Utang pajak', false, 'IDR', null],
            ['2-1330', 'Utang PPh 26', 'liability', 'Utang pajak', false, 'IDR', null],
            ['2-1400', 'Utang usaha', 'liability', 'Utang usaha', false, 'IDR', null],
            ['3-1000', 'Modal disetor', 'equity', 'Ekuitas', false, 'IDR', null],
            ['3-2000', 'Laba ditahan', 'equity', 'Ekuitas', false, 'IDR', null],
            ['3-3000', 'Dividen dibagikan', 'equity', 'Ekuitas', false, 'IDR', null],
            ['4-1100', 'Pendapatan layanan pendampingan studi', 'revenue', 'Layanan', false, 'IDR', null],
            ['4-1200', 'Pendapatan program (kursus & persiapan)', 'revenue', 'Program', false, 'IDR', null],
            ['4-1300', 'Pendapatan program inbound', 'revenue', 'Inbound', false, 'IDR', null],
            ['4-1400', 'Pendapatan komisi kampus', 'revenue', 'Komisi', false, 'IDR', null],
            ['4-9100', 'Pendapatan lain-lain', 'revenue', 'Lain-lain', false, 'IDR', null],
            ['4-9200', 'Laba selisih kurs', 'revenue', 'Lain-lain', false, 'IDR', null],
            ['5-1100', 'Gaji & tunjangan', 'expense', 'Biaya tetap', false, 'IDR', null],
            ['5-1200', 'Sewa kantor', 'expense', 'Biaya tetap', false, 'IDR', null],
            ['5-1300', 'Listrik, internet & telepon', 'expense', 'Biaya tetap', false, 'IDR', null],
            ['5-1400', 'Pemasaran & expo', 'expense', 'Biaya variabel', false, 'IDR', null],
            ['5-1500', 'Komisi agen', 'expense', 'Biaya variabel', false, 'IDR', null],
            ['5-1600', 'Perjalanan dinas', 'expense', 'Biaya variabel', false, 'IDR', null],
            ['5-1700', 'Biaya operasional program', 'expense', 'Biaya variabel', false, 'IDR', null],
            ['5-1800', 'Perlengkapan & ATK', 'expense', 'Biaya tetap', false, 'IDR', null],
            ['5-1900', 'Biaya admin bank & payment gateway', 'expense', 'Biaya variabel', false, 'IDR', null],
            ['5-2000', 'Penyusutan', 'expense', 'Biaya tetap', false, 'IDR', null],
            ['5-9200', 'Rugi selisih kurs', 'expense', 'Biaya variabel', false, 'IDR', null],
        ];
        foreach ($rows as [$code, $name, $type, $category, $cash, $cur, $bank]) {
            Account::updateOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'category' => $category, 'is_cash' => $cash, 'currency' => $cur, 'bank_name' => $bank]);
        }
    }
}
