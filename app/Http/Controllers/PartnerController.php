<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Partner;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PartnerController extends Controller
{
    public function create()
    {
        return Inertia::render('Mitra/Form', ['partner' => null, 'types' => Partner::TYPES]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['referral_code'] = $data['type'] === 'kampus' ? null : $this->uniqueCode($data['name']);
        $partner = Partner::create($data);

        return redirect()->route('mitra.show', $partner)->with('success', 'Mitra disimpan.');
    }

    public function show(Partner $partner)
    {
        $partner->load(['programs:id,name,code,partner_id,status', 'leads' => fn ($q) => $q->with('program:id,name', 'student:id,name')->latest(),
            'referredStudents:id,code,name,stage,referrer_id,destination', 'students:id,code,name,stage,partner_id', 'commissions' => fn ($q) => $q->latest('date')->limit(20)]);

        return Inertia::render('Mitra/Show', [
            'partner' => $partner,
            'referralUrl' => $partner->referral_code ? route('rujukan.show', $partner->referral_code) : null,
            'programs' => Program::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'leadStatuses' => Lead::STATUSES, 'types' => Partner::TYPES, 'stages' => config('atmaja.stages'),
        ]);
    }

    public function edit(Partner $partner)
    {
        return Inertia::render('Mitra/Form', ['partner' => $partner, 'types' => Partner::TYPES]);
    }

    public function update(Request $request, Partner $partner)
    {
        $data = $this->validated($request);
        if ($data['type'] !== 'kampus' && ! $partner->referral_code) {
            $data['referral_code'] = $this->uniqueCode($data['name']);
        }
        $partner->update($data);

        return redirect()->route('mitra.show', $partner)->with('success', 'Perubahan mitra disimpan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:160',
            'type' => 'required|in:kampus,agen,sekolah,lembaga',
            'country' => 'nullable|string|max:60',
            'city' => 'nullable|string|max:80',
            'contact_name' => 'nullable|string|max:160',
            'contact_phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'commission_type' => 'required|in:percent,flat',
            'commission_value' => 'required|numeric|min:0',
            'tax_type' => 'required|in:pph21,pph23,pph26,none',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:2000',
        ]);
    }

    private function uniqueCode(string $name): string
    {
        do {
            $code = Str::upper(Str::limit(Str::slug($name, ''), 8, '')).'-'.Str::upper(Str::random(4));
        } while (Partner::where('referral_code', $code)->exists());

        return $code;
    }
}
