<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->input('type');

        return Inertia::render('Keuangan/Persetujuan', [
            'pending' => Approval::query()->with(['requester:id,name', 'approvable'])->where('status', 'pending')
                ->when($type, fn ($q) => $q->where('type', $type))->oldest()->get(),
            'history' => Approval::query()->with(['requester:id,name', 'decider:id,name'])->where('status', '!=', 'pending')->latest('decided_at')->limit(30)->get(),
            'filters' => ['type' => $type],
            'canDecide' => $request->user()->role === 'direktur',
        ]);
    }

    public function approve(Request $request, ApprovalService $service)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|exists:approvals,id'])['ids'];
        foreach (Approval::query()->whereIn('id', $ids)->where('status', 'pending')->get() as $a) {
            $service->approve($a);
        }

        return back()->with('success', count($ids).' pengajuan disetujui dan dijurnal.');
    }

    public function reject(Request $request, Approval $approval, ApprovalService $service)
    {
        $service->reject($approval, (string) $request->input('reason'));

        return back()->with('success', 'Pengajuan ditolak.');
    }
}
