<?php

return [
    // Biaya di atas angka ini wajib disetujui direktur
    'approval_threshold' => (int) env('ATMAJA_APPROVAL_THRESHOLD', 2000000),

    'company' => [
        'name' => 'Atmaja Global Edu',
        'legal' => 'PT Atmaja Perkasa International',
        'city' => 'Jakarta',
        'website' => 'https://www.atmajapin.com',
    ],

    // Kode akun bagan akun (COA) yang dipakai otomatis oleh sistem
    'accounts' => [
        'piutang_siswa' => '1-1300',
        'piutang_komisi' => '1-1400',
        'utang_titipan' => '2-1100',
        'utang_komisi_agen' => '2-1200',
        'utang_pph21' => '2-1310',
        'utang_pph23' => '2-1320',
        'utang_pph26' => '2-1330',
        'pendapatan_komisi_kampus' => '4-1400',
        'beban_komisi_agen' => '5-1500',
        'beban_admin_bank' => '5-1900',
        'kas_ops' => '1-1110',
        'kas_penampung' => '1-1120',
        'kas_xendit' => '1-1160',
    ],

    'stages' => [
        'lead' => 'Lead', 'consult' => 'Konsultasi', 'app' => 'Daftar kampus', 'loa' => 'LoA terbit',
        'visa' => 'Proses visa', 'go' => 'Siap berangkat', 'study' => 'Studi berjalan',
    ],

    'document_types' => [
        'Paspor', 'Ijazah (legalisir)', 'Transkrip nilai + terjemahan', 'Sertifikat bahasa (IELTS/HSK)', 'Pas foto',
        'Offer letter (LoA)', 'Surat keterangan sehat', 'Bukti dana / sponsor', 'Formulir JW202', 'Asuransi pelajar', 'ITAS / izin tinggal',
    ],

    // Tahap visa per rute (contoh; sesuaikan dengan ketentuan terbaru)
    'visa_routes' => [
        'my' => ['label' => 'Malaysia · EMGS', 'steps' => ['Berkas lengkap', 'Aplikasi online EMGS & bayar', 'eVAL terbit', 'Visa masuk (SEV/eVISA)', 'Tiba & medical check', 'Stiker student pass']],
        'cn' => ['label' => 'Tiongkok', 'steps' => ['Admission letter', 'Formulir JW202', 'Pengajuan visa X1', 'Visa X1 terbit', 'Tiba di Tiongkok', 'Residence permit (≤ 30 hari)']],
        'ri' => ['label' => 'Inbound RI', 'steps' => ['Berkas lengkap', 'Penjaminan kampus', 'Pengajuan e-Visa pelajar', 'e-Visa terbit', 'Tiba & ITAS', 'Lapor kampus']],
    ],
];
