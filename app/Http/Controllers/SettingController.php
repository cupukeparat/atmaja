<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        return Inertia::render('Pengaturan/Index', [
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'role', 'phone', 'active']),
            'roles' => User::ROLES,
            'accounts' => Account::query()->orderBy('code')->get(),
            'accountTypes' => Account::TYPES,
            'config' => [
                'threshold' => config('atmaja.approval_threshold'),
                'xendit' => filled(config('services.xendit.secret_key')),
                'xenditCallback' => filled(config('services.xendit.callback_token')),
                'webhookUrl' => url('/webhooks/xendit'),
            ],
            'wa' => [
                'driver' => app(WhatsAppService::class)->driver(),
                'hasToken' => filled(app(WhatsAppService::class)->token()),
                'tokenHint' => ($t = app(WhatsAppService::class)->token()) ? '••••'.substr($t, -4) : null,
                'deviceStatus' => Setting::get('wa.device_status'),
                'webhookUrl' => url('/webhooks/fonnte/'.WhatsAppService::webhookSecret()),
            ],
            'tab' => request('tab', 'users'),
        ]);
    }

    public function storeUser(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:users', 'role' => ['required', Rule::in(array_keys(User::ROLES))], 'phone' => 'nullable|string|max:30', 'password' => 'required|string|min:8']);
        User::create($d + ['active' => true]);

        return back()->with('success', 'Pengguna ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        $d = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))], 'active' => 'required|boolean', 'password' => 'nullable|string|min:8']);
        if ($user->id === $request->user()->id && (! $d['active'] || $d['role'] !== 'direktur')) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan atau menurunkan peran akun sendiri.');
        }
        $user->update(array_filter($d, fn ($v) => $v !== null));

        return back()->with('success', 'Pengguna diperbarui.');
    }

    public function storeAccount(Request $request)
    {
        $d = $request->validate(['code' => 'required|string|max:20|unique:accounts', 'name' => 'required|string|max:120', 'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'category' => 'nullable|string|max:40', 'is_cash' => 'boolean', 'currency' => 'required|in:IDR,MYR,CNY,USD', 'bank_name' => 'nullable|string|max:80', 'account_no' => 'nullable|string|max:40']);
        Account::create($d);

        return back()->with('success', 'Akun ditambahkan.');
    }

    // ---------- WhatsApp (Fonnte) ----------

    public function saveWhatsApp(Request $request, WhatsAppService $wa)
    {
        $d = $request->validate(['driver' => 'required|in:log,fonnte', 'token' => 'nullable|string|max:200']);
        if ($d['driver'] === 'fonnte' && ! filled($d['token']) && ! filled($wa->token())) {
            return redirect()->route('pengaturan', ['tab' => 'wa'])->withErrors(['token' => 'Isi token perangkat dari dashboard Fonnte.']);
        }
        $wa->saveSettings($d['driver'], $d['token'] ?? null);

        return redirect()->route('pengaturan', ['tab' => 'wa'])->with('success', $d['driver'] === 'fonnte' ? 'Pengaturan Fonnte disimpan. Klik "Cek koneksi" untuk memastikan perangkat terhubung.' : 'WhatsApp diatur ke mode uji (pesan hanya dicatat).');
    }

    public function checkWhatsApp(WhatsAppService $wa)
    {
        $info = $wa->deviceInfo();

        return redirect()->route('pengaturan', ['tab' => 'wa'])->with('waDevice', $info)->with($info['status'] ? 'success' : 'error', $info['status']
            ? 'Terhubung ke Fonnte · perangkat '.($info['device'] ?? '-').' ('.($info['device_status'] ?? '-').')'
            : 'Gagal: '.($info['reason'] ?? 'tidak diketahui'));
    }

    public function testWhatsApp(Request $request, WhatsAppService $wa)
    {
        $d = $request->validate(['phone' => 'required|string|max:30']);
        $msg = $wa->send($d['phone'], 'Tes koneksi WhatsApp dari Sistem Atmaja Global Edu ('.now()->format('d/m/Y H:i').'). Jika pesan ini masuk, WA gateway sudah aktif.', null, 'staf', 'tes');

        return redirect()->route('pengaturan', ['tab' => 'wa'])->with($msg->status === 'failed' ? 'error' : 'success', match ($msg->status) {
            'failed' => 'Pesan uji gagal: '.$msg->error,
            'logged' => 'Mode uji aktif: pesan hanya dicatat, tidak dikirim. Pilih Fonnte untuk mengirim sungguhan.',
            default => 'Pesan uji dikirim ke '.$msg->to_phone.' (ID Fonnte '.($msg->provider_ref ?? '-').').',
        });
    }
}
