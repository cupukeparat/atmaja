<?php

// Pesan validasi Bahasa Indonesia (ringkas). Tambahkan aturan lain bila perlu.
return [
    'accepted' => ':Attribute harus disetujui.',
    'after_or_equal' => ':Attribute harus tanggal setelah atau sama dengan :date.',
    'array' => ':Attribute harus berupa daftar.',
    'boolean' => ':Attribute harus ya atau tidak.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'date_format' => ':Attribute harus berformat :format.',
    'different' => ':Attribute dan :other harus berbeda.',
    'email' => ':Attribute harus alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa berkas.',
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus bilangan bulat.',
    'max' => ['numeric' => ':Attribute maksimal :max.', 'file' => ':Attribute maksimal :max kilobita.', 'string' => ':Attribute maksimal :max karakter.', 'array' => ':Attribute maksimal :max item.'],
    'mimes' => ':Attribute harus berkas bertipe: :values.',
    'min' => ['numeric' => ':Attribute minimal :min.', 'file' => ':Attribute minimal :min kilobita.', 'string' => ':Attribute minimal :min karakter.', 'array' => ':Attribute minimal :min item.'],
    'numeric' => ':Attribute harus berupa angka.',
    'prohibited' => ':Attribute tidak boleh diisi.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi bila :other adalah :value.',
    'required_unless' => ':Attribute wajib diisi kecuali :other adalah :values.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',

    'attributes' => [
        'name' => 'nama', 'phone' => 'nomor WhatsApp', 'email' => 'email', 'password' => 'kata sandi', 'date' => 'tanggal', 'due_date' => 'jatuh tempo',
        'amount' => 'nominal', 'description' => 'keterangan', 'account_id' => 'akun', 'cash_account_id' => 'rekening', 'student_id' => 'siswa',
        'partner_id' => 'mitra', 'program_id' => 'program', 'destination' => 'tujuan', 'purpose' => 'keperluan', 'file' => 'berkas', 'photo' => 'foto',
        'reason' => 'alasan', 'note' => 'catatan', 'items' => 'rincian', 'lines' => 'baris jurnal', 'code' => 'kode', 'type' => 'jenis', 'nationality' => 'kewarganegaraan',
        'stage' => 'tahap', 'direction' => 'arah', 'gross' => 'komisi bruto', 'tax_rate' => 'tarif pajak', 'period' => 'masa pajak', 'counter_id' => 'akun lawan',
    ],
];
