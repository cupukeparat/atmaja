<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AccountSeeder::class); // bagan akun — selalu

        // Data contoh (pengguna berkata sandi atmaja123, siswa & transaksi fiktif) hanya di luar produksi.
        // Di server produksi: php artisan atmaja:direktur email "Nama" untuk membuat akun pertama.
        if (! app()->isProduction()) {
            $this->call([MasterSeeder::class, DemoFinanceSeeder::class]);
        }
    }
}
