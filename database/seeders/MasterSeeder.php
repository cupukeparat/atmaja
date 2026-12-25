<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Models\VisaProcess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Pengguna (GANTI kata sandi setelah login pertama) ----
        $users = [];
        foreach ([
            ['Direktur', 'direktur@atmaja.test', 'direktur'],
            ['Staf Keuangan', 'keuangan@atmaja.test', 'keuangan'],
            ['Administrator', 'admin@atmaja.test', 'admin'],
            ['Dewi Lestari', 'dewi@atmaja.test', 'konselor'],
            ['Arif Pratama', 'arif@atmaja.test', 'konselor'],
            ['Rina Oktaviani', 'rina@atmaja.test', 'konselor'],
        ] as [$name, $email, $role]) {
            $users[$name] = User::updateOrCreate(['email' => $email], ['name' => $name, 'role' => $role, 'password' => 'atmaja123', 'active' => true]);
        }

        // ---- Mitra ----
        $p = [];
        foreach ([
            ['Universiti Putra Malaysia', 'kampus', 'Malaysia', 'Serdang', 'percent', 10],
            ['Universiti Malaya', 'kampus', 'Malaysia', 'Kuala Lumpur', 'percent', 8],
            ['Universiti Teknologi Malaysia', 'kampus', 'Malaysia', 'Johor Bahru', 'percent', 8],
            ['Universiti Kebangsaan Malaysia', 'kampus', 'Malaysia', 'Bangi', 'percent', 8],
            ['SEGi University', 'kampus', 'Malaysia', 'Kota Damansara', 'percent', 12],
            ['Kampus mitra ACEC · Shanghai', 'kampus', 'Tiongkok', 'Shanghai', 'percent', 10],
            ['Kampus mitra ACEC · Beijing', 'kampus', 'Tiongkok', 'Beijing', 'percent', 10],
            ['[Kampus mitra RI 1]', 'kampus', 'Indonesia', 'Jakarta', 'flat', 0],
            ['[Kampus mitra RI 2]', 'kampus', 'Indonesia', 'Yogyakarta', 'flat', 0],
            ['Bimbel Prima Bekasi', 'agen', 'Indonesia', 'Bekasi', 'flat', 2500000],
            ['Rahmawati (agen perorangan)', 'agen', 'Indonesia', 'Bandung', 'percent', 7.5],
            ['[Sekolah mitra Depok]', 'sekolah', 'Indonesia', 'Depok', 'flat', 1500000],
        ] as $i => [$name, $type, $country, $city, $ct, $cv]) {
            $p[$name] = Partner::updateOrCreate(['name' => $name], [
                'type' => $type, 'country' => $country, 'city' => $city, 'commission_type' => $ct, 'commission_value' => $cv,
                'tax_type' => $type === 'kampus' ? 'none' : ($name === 'Rahmawati (agen perorangan)' ? 'pph21' : 'pph23'),
                'referral_code' => $type === 'kampus' ? null : 'MITRA-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'contact_name' => $type === 'kampus' ? 'International Office' : null,
            ]);
        }

        // ---- Program ----
        $pr = [];
        foreach ([
            ['GEM-26', 'Global Edu Malaysia', 'out', 'Malaysia', 'layanan', null, 18500000, 'Feb & Sep'],
            ['GET-26', 'Global Edu Tiongkok', 'out', 'Tiongkok', 'layanan', null, 22000000, 'Mar & Sep'],
            ['AC-HSK4', 'Atmaja College · HSK 4', 'out', 'Indonesia', 'program', null, 9500000, 'Setiap bulan'],
            ['DEG-RI', 'Degree di kampus RI', 'in', 'Indonesia', 'inbound', '[Kampus mitra RI 1]', 45000000, 'Sep'],
            ['EXC-RI', 'Student exchange', 'in', 'Indonesia', 'inbound', '[Kampus mitra RI 2]', 28000000, 'Jan & Jul'],
            ['BIPA-JKT', 'BIPA', 'in', 'Indonesia', 'inbound', null, 12000000, 'Setiap 3 bulan'],
        ] as [$code, $name, $dir, $country, $cat, $partner, $price, $intake]) {
            $pr[$name] = Program::updateOrCreate(['code' => $code], [
                'name' => $name, 'direction' => $dir, 'country' => $country, 'category' => $cat, 'partner_id' => $partner ? $p[$partner]->id : null,
                'price' => $price, 'intake' => $intake, 'status' => 'active', 'duration' => $cat === 'layanan' ? 'Sampai berangkat' : null,
            ]);
        }

        // ---- Siswa (contoh dari mockup) ----
        $types = config('atmaja.document_types');
        $rows = [
            ['AGE-26-0418', 'Nabila Putri Ramadhani', 'Jakarta Timur', 'out', 'Global Edu Malaysia', 'Universiti Putra Malaysia', 'Feb 2027', 'visa', 6, 'Dewi Lestari', 'my', 1, '2031-03-12'],
            ['AGE-26-0392', 'Fadli Hakim', 'Bekasi', 'out', 'Global Edu Tiongkok', 'Kampus mitra ACEC · Shanghai', 'Mar 2027', 'visa', 8, 'Arif Pratama', 'cn', 1, '2027-08-18'],
            ['AGE-26-0431', 'Rizky Aditya', 'Depok', 'out', 'Global Edu Malaysia', 'Universiti Teknologi Malaysia', 'Feb 2027', 'app', 5, 'Arif Pratama', null, 0, null],
            ['AGE-26-0377', 'Salsabila Nur', 'Bogor', 'out', 'Global Edu Malaysia', 'Universiti Malaya', 'Feb 2027', 'go', 9, 'Dewi Lestari', 'my', 4, null],
            ['AGE-26-0402', 'Gilang Ramadhan', 'Bandung', 'out', 'Global Edu Malaysia', 'Universiti Putra Malaysia', 'Feb 2027', 'loa', 7, 'Arif Pratama', 'my', 0, null],
            ['AGE-26-0445', 'Aulia Rahma', 'Tangerang', 'out', 'Atmaja College · HSK 4', null, 'Sep 2027', 'consult', 2, 'Arif Pratama', null, 0, null],
            ['AGE-26-0450', 'Hana Kirana', 'Semarang', 'out', 'Global Edu Malaysia', 'Universiti Kebangsaan Malaysia', 'Sep 2027', 'app', 4, 'Dewi Lestari', null, 0, null],
            ['AGE-26-0461', 'Kevin Wijaya', 'Surabaya', 'out', 'Global Edu Tiongkok', 'Kampus mitra ACEC · Beijing', 'Sep 2027', 'lead', 0, 'Arif Pratama', null, 0, '2027-03-02'],
            ['AGE-25-0288', 'Bima Saputra', 'Jakarta Selatan', 'out', 'Global Edu Malaysia', 'Universiti Malaya', 'Sep 2026', 'study', 9, 'Dewi Lestari', null, 0, null],
            ['AGE-26-I-071', 'Chen Wei', 'Guangzhou', 'in', 'Degree di kampus RI', '[Kampus mitra RI 1]', 'Sep 2026', 'study', 8, 'Rina Oktaviani', 'ri', 5, null],
            ['AGE-26-I-083', 'Siriporn K.', 'Bangkok', 'in', 'Student exchange', '[Kampus mitra RI 2]', 'Jan 2027', 'go', 7, 'Rina Oktaviani', 'ri', 4, '2027-06-05'],
            ['AGE-26-I-088', 'Nguyen Thi Lan', 'Hanoi', 'in', 'Student exchange', '[Kampus mitra RI 2]', 'Jan 2027', 'visa', 6, 'Rina Oktaviani', 'ri', 2, '2029-09-30'],
            ['AGE-26-I-090', 'Ahmad Faiz', 'Kuala Lumpur', 'in', 'BIPA', null, 'Jan 2027', 'loa', 4, 'Rina Oktaviani', null, 0, null],
            ['AGE-26-I-095', 'Zhang Min', 'Kunming', 'in', 'Degree di kampus RI', null, 'Sep 2027', 'lead', 0, 'Rina Oktaviani', null, 0, null],
        ];
        $nat = ['Guangzhou' => 'Tiongkok', 'Kunming' => 'Tiongkok', 'Bangkok' => 'Thailand', 'Hanoi' => 'Vietnam', 'Kuala Lumpur' => 'Malaysia'];
        foreach ($rows as $k => [$code, $name, $city, $dir, $program, $dest, $intake, $stage, $okDocs, $counselor, $route, $step, $passport]) {
            $s = Student::updateOrCreate(['code' => $code], [
                'name' => $name, 'city' => $city, 'direction' => $dir, 'nationality' => $nat[$city] ?? 'Indonesia',
                'program_id' => $pr[$program]->id, 'partner_id' => $dest && isset($p[$dest]) ? $p[$dest]->id : null, 'destination' => $dest ?? 'Belum dipilih',
                'intake' => $intake, 'stage' => $stage, 'counselor_id' => $users[$counselor]->id,
                'phone' => '0812'.str_pad((string) (1000000 + $k * 7919), 8, '0', STR_PAD_LEFT), 'guardian_name' => 'Wali '.explode(' ', $name)[0],
                'guardian_phone' => '0813'.str_pad((string) (2000000 + $k * 6113), 8, '0', STR_PAD_LEFT),
                'passport_expiry' => $passport, 'referrer_id' => in_array($k, [1, 2], true) ? $p['Bimbel Prima Bekasi']->id : ($k === 4 ? $p['Rahmawati (agen perorangan)']->id : null),
            ]);
            if ($s->documents()->exists()) {
                continue;
            }
            $docTypes = array_values(array_filter($types, fn ($t) => ! ($t === 'Formulir JW202' && $route !== 'cn') && ! ($t === 'ITAS / izin tinggal' && $dir === 'out')));
            foreach (array_slice($docTypes, 0, 9) as $i => $t) {
                $status = $i < $okDocs ? 'verified' : ($i === $okDocs ? 'review' : 'none');
                $s->documents()->create([
                    'type' => $t, 'status' => $status,
                    'uploaded_at' => $status === 'none' ? null : Carbon::now()->subDays(30 - $i),
                    'verified_at' => $status === 'verified' ? Carbon::now()->subDays(20 - $i) : null,
                ]);
            }
            if ($route) {
                VisaProcess::create(['student_id' => $s->id, 'route' => $route, 'current_step' => $step, 'target_departure' => $intake]);
            }
        }

        // ---- Leads ----
        foreach ([
            ['Bimbel Prima Bekasi', 'Putri Anjani', '081298765001', 'Bekasi', 'Global Edu Malaysia', 'new'],
            ['Bimbel Prima Bekasi', 'Rafi Maulana', '081298765002', 'Bekasi', 'Global Edu Tiongkok', 'contacted'],
            ['Rahmawati (agen perorangan)', 'Dimas Prakoso', '081298765003', 'Bandung', 'Global Edu Malaysia', 'consult'],
            ['[Sekolah mitra Depok]', 'Laras Wulandari', '081298765004', 'Depok', 'Atmaja College · HSK 4', 'new'],
        ] as [$partner, $name, $phone, $city, $program, $status]) {
            Lead::firstOrCreate(['phone' => $phone], ['partner_id' => $p[$partner]->id, 'name' => $name, 'city' => $city, 'program_id' => $pr[$program]->id, 'status' => $status, 'source' => 'rujukan']);
        }
    }
}
