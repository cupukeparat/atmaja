<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Finance;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/rujukan/{code}', [LeadController::class, 'referralForm'])->name('rujukan.show');
Route::post('/rujukan/{code}', [LeadController::class, 'referralStore'])->middleware('throttle:5,1');
Route::get('/bayar/{token}', [Finance\PaymentLinkController::class, 'public'])->name('bayar.show');
Route::post('/webhooks/xendit', Finance\XenditWebhookController::class)->name('webhooks.xendit');
Route::post('/webhooks/fonnte/{secret}', WhatsAppWebhookController::class)->name('webhooks.fonnte');

// ---------- Aplikasi (login) ----------
Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Siswa, dokumen & visa — semua peran
    Route::get('/siswa', [StudentController::class, 'index'])->name('siswa.index');
    Route::get('/siswa/baru', [StudentController::class, 'create'])->name('siswa.create');
    Route::post('/siswa', [StudentController::class, 'store'])->name('siswa.store');
    Route::get('/siswa/{student}', [StudentController::class, 'show'])->name('siswa.show');
    Route::get('/siswa/{student}/edit', [StudentController::class, 'edit'])->name('siswa.edit');
    Route::put('/siswa/{student}', [StudentController::class, 'update'])->name('siswa.update');
    Route::post('/siswa/{student}/foto', [StudentController::class, 'photo'])->name('siswa.photo');
    Route::post('/siswa/{student}/wa', [StudentController::class, 'sendWa'])->name('siswa.wa');
    Route::post('/siswa/{student}/dokumen', [DocumentController::class, 'upload'])->name('dokumen.upload');

    Route::get('/dokumen', [DocumentController::class, 'index'])->name('dokumen.index');
    Route::get('/dokumen/{document}/berkas', [DocumentController::class, 'download'])->name('dokumen.download');
    Route::post('/dokumen/{document}/verifikasi', [DocumentController::class, 'verify'])->name('dokumen.verify');
    Route::post('/dokumen/{document}/revisi', [DocumentController::class, 'revise'])->name('dokumen.revise');
    Route::post('/dokumen/{document}/pengingat', [DocumentController::class, 'remind'])->name('dokumen.remind');
    Route::post('/visa', [DocumentController::class, 'visaStore'])->name('visa.store');
    Route::put('/visa/{visa}', [DocumentController::class, 'visaUpdate'])->name('visa.update');
    Route::post('/visa/{visa}/tahap', [DocumentController::class, 'visaStep'])->name('visa.step');

    // Program, mitra & leads
    Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/program/baru', [ProgramController::class, 'create'])->name('program.create');
        Route::post('/program', [ProgramController::class, 'store'])->name('program.store');
        Route::get('/program/{program}/edit', [ProgramController::class, 'edit'])->name('program.edit');
        Route::put('/program/{program}', [ProgramController::class, 'update'])->name('program.update');
        Route::get('/mitra/baru', [PartnerController::class, 'create'])->name('mitra.create');
        Route::post('/mitra', [PartnerController::class, 'store'])->name('mitra.store');
        Route::get('/mitra/{partner}/edit', [PartnerController::class, 'edit'])->name('mitra.edit');
        Route::put('/mitra/{partner}', [PartnerController::class, 'update'])->name('mitra.update');
    });
    Route::get('/program/{program}', [ProgramController::class, 'show'])->name('program.show');
    Route::get('/mitra/{partner}', [PartnerController::class, 'show'])->name('mitra.show');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('/leads/{lead}/konversi', [LeadController::class, 'convert'])->name('leads.convert');

    // Keuangan
    Route::prefix('keuangan')->middleware('role:keuangan')->name('keuangan.')->group(function () {
        Route::get('/', Finance\HomeController::class)->name('home');
        Route::get('/persetujuan', [Finance\ApprovalController::class, 'index'])->name('persetujuan');
        Route::post('/persetujuan/setujui', [Finance\ApprovalController::class, 'approve'])->middleware('role:direktur')->name('persetujuan.approve');
        Route::post('/persetujuan/{approval}/tolak', [Finance\ApprovalController::class, 'reject'])->middleware('role:direktur')->name('persetujuan.reject');

        Route::get('/tagihan', [Finance\InvoiceController::class, 'index'])->name('tagihan');
        Route::post('/tagihan', [Finance\InvoiceController::class, 'store'])->name('tagihan.store');
        Route::post('/tagihan/{invoice}/bayar', [Finance\InvoiceController::class, 'pay'])->name('tagihan.pay');
        Route::post('/tagihan/{invoice}/batal', [Finance\InvoiceController::class, 'void'])->name('tagihan.void');
        Route::post('/tagihan/{invoice}/link', [Finance\PaymentLinkController::class, 'store'])->name('tagihan.link');
        Route::get('/kwitansi/{payment}', [Finance\InvoiceController::class, 'receipt'])->name('kwitansi');
        Route::get('/pembayaran-online', [Finance\PaymentLinkController::class, 'index'])->name('online');

        Route::get('/penerusan', [Finance\RemittanceController::class, 'index'])->name('penerusan');
        Route::post('/penerusan', [Finance\RemittanceController::class, 'store'])->name('penerusan.store');

        Route::get('/pendapatan', [Finance\RevenueController::class, 'index'])->name('pendapatan');
        Route::post('/pendapatan/lain', [Finance\RevenueController::class, 'storeOther'])->name('pendapatan.other');
        Route::post('/pendapatan/target', [Finance\RevenueController::class, 'targets'])->name('pendapatan.target');

        Route::get('/biaya', [Finance\ExpenseController::class, 'index'])->name('biaya');
        Route::post('/biaya', [Finance\ExpenseController::class, 'store'])->name('biaya.store');
        Route::post('/anggaran', [Finance\ExpenseController::class, 'budgets'])->name('anggaran');

        Route::get('/komisi', [Finance\CommissionController::class, 'index'])->name('komisi');
        Route::post('/komisi/agen', [Finance\CommissionController::class, 'storeAgent'])->name('komisi.agen');
        Route::post('/komisi/kampus', [Finance\CommissionController::class, 'storeCampus'])->name('komisi.kampus');
        Route::post('/komisi/{commission}/terima', [Finance\CommissionController::class, 'receive'])->name('komisi.terima');
        Route::post('/pajak/setor', [Finance\CommissionController::class, 'deposit'])->name('pajak.setor');

        Route::get('/kas', [Finance\CashController::class, 'index'])->name('kas');
        Route::post('/kas', [Finance\CashController::class, 'store'])->name('kas.store');
        Route::get('/jurnal', [Finance\JournalController::class, 'index'])->name('jurnal');
        Route::post('/jurnal', [Finance\JournalController::class, 'store'])->name('jurnal.store');
        Route::get('/laporan', Finance\ReportController::class)->name('laporan');
        Route::get('/titipan', [Finance\TrustController::class, 'index'])->name('titipan');
    });

    // Pengaturan — direktur
    Route::middleware('role:direktur')->group(function () {
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('pengaturan');
        Route::post('/pengaturan/pengguna', [SettingController::class, 'storeUser'])->name('pengaturan.user');
        Route::put('/pengaturan/pengguna/{user}', [SettingController::class, 'updateUser'])->name('pengaturan.user.update');
        Route::post('/pengaturan/akun', [SettingController::class, 'storeAccount'])->name('pengaturan.akun');
        Route::post('/pengaturan/whatsapp', [SettingController::class, 'saveWhatsApp'])->name('pengaturan.wa');
        Route::post('/pengaturan/whatsapp/cek', [SettingController::class, 'checkWhatsApp'])->name('pengaturan.wa.cek');
        Route::post('/pengaturan/whatsapp/tes', [SettingController::class, 'testWhatsApp'])->middleware('throttle:10,1')->name('pengaturan.wa.tes');
    });
});
