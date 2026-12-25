<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\User;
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
                'waDriver' => config('services.whatsapp.driver'),
            ],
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
}
