<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

/*
 * Buat / reset akun direktur tanpa data contoh.
 *   php artisan atmaja:direktur email@domain.com "Nama Lengkap"
 * Kata sandi diminta secara tersembunyi (tidak tersimpan di riwayat terminal).
 */
Artisan::command('atmaja:direktur {email} {name?}', function (string $email, ?string $name = null) {
    $password = $this->secret('Kata sandi (min. 8 karakter)');
    $confirm = $this->secret('Ulangi kata sandi');
    $v = Validator::make(['email' => $email, 'password' => $password], ['email' => 'required|email', 'password' => 'required|string|min:8']);
    if ($v->fails() || $password !== $confirm) {
        $this->error($password !== $confirm ? 'Kata sandi tidak sama.' : implode(' ', $v->errors()->all()));

        return 1;
    }
    $user = User::updateOrCreate(['email' => $email], ['name' => $name ?: 'Direktur', 'role' => 'direktur', 'password' => $password, 'active' => true]);
    $this->info("Akun direktur {$user->email} siap. Silakan login.");

    return 0;
})->purpose('Buat atau reset akun direktur');
