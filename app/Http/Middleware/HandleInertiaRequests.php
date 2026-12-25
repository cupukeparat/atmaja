<?php

namespace App\Http\Middleware;

use App\Models\Approval;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => fn () => $user ? [
                'id' => $user->id, 'name' => $user->name, 'role' => $user->role, 'roleLabel' => $user->roleLabel(),
            ] : null,
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error'), 'waDevice' => $request->session()->get('waDevice')],
            'badges' => fn () => $user ? [
                'approvals' => Approval::query()->where('status', 'pending')->count(),
                'overdue' => Invoice::query()->open()->where('due_date', '<', today())->count(),
            ] : [],
        ];
    }
}
