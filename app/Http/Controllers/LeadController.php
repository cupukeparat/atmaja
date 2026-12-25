<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeadController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'partner_id' => 'nullable|exists:partners,id', 'name' => 'required|string|max:160', 'phone' => 'required|string|max:30',
            'email' => 'nullable|email', 'city' => 'nullable|string|max:80', 'program_id' => 'nullable|exists:programs,id',
            'interest' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:2000',
        ]);
        Lead::create($data + ['source' => ($data['partner_id'] ?? null) ? 'mitra' : 'walkin', 'assigned_to' => auth()->id()]);

        return back()->with('success', "Lead {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Lead $lead)
    {
        $lead->update($request->validate(['status' => 'required|in:new,contacted,consult,lost', 'notes' => 'nullable|string|max:2000']));

        return back()->with('success', 'Status lead diperbarui.');
    }

    /** Ubah lead menjadi siswa: buka form pendaftaran yang sudah terisi */
    public function convert(Lead $lead)
    {
        if ($lead->student_id) {
            return redirect()->route('siswa.show', $lead->student_id);
        }

        return redirect()->route('siswa.create', ['lead' => $lead->id]);
    }

    /** Dipanggil setelah siswa dari lead tersimpan */
    public static function markConverted(?int $leadId, Student $student): void
    {
        if ($leadId && $lead = Lead::find($leadId)) {
            $lead->update(['status' => 'converted', 'student_id' => $student->id]);
            if ($lead->partner_id && ! $student->referrer_id) {
                $student->update(['referrer_id' => $lead->partner_id]);
            }
            Activity::log($student, 'Berasal dari lead '.($lead->partner?->name ? 'rujukan '.$lead->partner->name : ''));
        }
    }

    // ---- Form rujukan publik (tanpa login) ----

    public function referralForm(string $code)
    {
        $partner = Partner::query()->where('referral_code', $code)->where('status', 'active')->firstOrFail();

        return Inertia::render('Rujukan/Form', [
            'partner' => $partner->only('name', 'referral_code'),
            'programs' => Program::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'country']),
            'sent' => session('sent', false),
        ]);
    }

    public function referralStore(Request $request, string $code)
    {
        $partner = Partner::query()->where('referral_code', $code)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|max:160', 'phone' => 'required|string|max:30', 'email' => 'nullable|email',
            'city' => 'nullable|string|max:80', 'program_id' => 'nullable|exists:programs,id', 'interest' => 'nullable|string|max:255',
            'consent' => 'accepted', 'website' => 'prohibited', // honeypot anti-spam
        ], ['consent.accepted' => 'Centang persetujuan agar kami boleh menghubungi.']);
        unset($data['consent'], $data['website']);
        Lead::create($data + ['partner_id' => $partner->id, 'source' => 'rujukan']);

        return back()->with('sent', true);
    }
}
