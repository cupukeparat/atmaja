<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\VisaProcess;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'act');
        $q = $request->input('q');
        $docs = StudentDocument::query()->with('student:id,code,name,destination,phone')
            ->when($status === 'act', fn ($w) => $w->where('status', '!=', 'verified'))
            ->when(in_array($status, ['review', 'revision', 'none', 'verified'], true), fn ($w) => $w->where('status', $status))
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('type', 'ilike', "%{$q}%")->orWhereHas('student', fn ($s) => $s->where('name', 'ilike', "%{$q}%"))))
            ->orderByRaw("CASE status WHEN 'review' THEN 0 WHEN 'revision' THEN 1 WHEN 'none' THEN 2 ELSE 3 END")->orderByDesc('uploaded_at')
            ->paginate(25)->withQueryString();

        $visas = VisaProcess::query()->with('student:id,code,name,destination,intake')->get()->map(fn ($v) => [
            'id' => $v->id, 'route' => $v->route, 'routeLabel' => config('atmaja.visa_routes')[$v->route]['label'] ?? $v->route,
            'current' => $v->current_step, 'steps' => $v->steps(), 'done' => $v->isDone(),
            'application_no' => $v->application_no, 'target' => $v->target_departure, 'notes' => $v->notes, 'student' => $v->student,
        ]);

        $soon = today()->addDays(180);
        $expiring = collect()
            ->concat(Student::query()->whereNotNull('passport_expiry')->where('passport_expiry', '<=', $soon)->get()
                ->map(fn ($s) => ['key' => 'p'.$s->id, 'student' => ['id' => $s->id, 'name' => $s->name], 'doc' => 'Paspor', 'until' => $s->passport_expiry->toDateString(), 'intake' => $s->intake]))
            ->concat(StudentDocument::query()->with('student:id,name,intake')->whereNotNull('expires_at')->where('expires_at', '<=', $soon)->get()
                ->map(fn ($d) => ['key' => 'd'.$d->id, 'student' => ['id' => $d->student->id, 'name' => $d->student->name], 'doc' => $d->type, 'until' => $d->expires_at->toDateString(), 'intake' => $d->student->intake]))
            ->sortBy('until')->values()
            ->map(fn ($r) => $r + ['days' => today()->diffInDays($r['until'], false)]);

        return Inertia::render('Dokumen/Index', [
            'docs' => $docs, 'filters' => ['status' => $status, 'q' => $q],
            'counts' => [
                'review' => StudentDocument::where('status', 'review')->count(),
                'fix' => StudentDocument::whereIn('status', ['revision', 'none'])->count(),
                'visa' => $visas->where('done', false)->count(),
                'exp60' => $expiring->where('days', '<=', 60)->count(),
            ],
            'visas' => $visas, 'routes' => config('atmaja.visa_routes'), 'expiring' => $expiring,
            'students' => Student::query()->orderBy('name')->get(['id', 'code', 'name']),
            'docTypes' => config('atmaja.document_types'),
        ]);
    }

    public function upload(Request $request, Student $student)
    {
        $data = $request->validate([
            'type' => 'required|string|max:120', 'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'description' => 'nullable|string|max:255', 'expires_at' => 'nullable|date',
        ]);
        $doc = $student->documents()->where('type', $data['type'])->where('status', '!=', 'verified')->first()
            ?? $student->documents()->make(['type' => $data['type']]);
        if ($doc->file_path) {
            Storage::disk('local')->delete($doc->file_path);
        }
        $doc->fill([
            'file_path' => $request->file('file')->store("dokumen/{$student->id}", 'local'),
            'description' => $data['description'] ?? $doc->description, 'expires_at' => $data['expires_at'] ?? null,
            'status' => 'review', 'uploaded_at' => now(), 'note' => null,
        ])->save();
        Activity::log($student, "Dokumen {$doc->type} diunggah");

        return back()->with('success', "{$doc->type} masuk antrian review.");
    }

    public function download(StudentDocument $document)
    {
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path);
    }

    public function verify(StudentDocument $document)
    {
        $document->update(['status' => 'verified', 'verified_by' => auth()->id(), 'verified_at' => now(), 'note' => null]);
        Activity::log($document->student, "Dokumen {$document->type} terverifikasi");

        return back()->with('success', "{$document->type} {$document->student->name} terverifikasi.");
    }

    public function revise(Request $request, StudentDocument $document, WhatsAppService $wa)
    {
        $data = $request->validate(['note' => 'required|string|max:1000'], ['note.required' => 'Isi catatan agar siswa tahu yang harus diperbaiki.']);
        $document->update(['status' => 'revision', 'note' => $data['note']]);
        $s = $document->student;
        $wa->sendToStudent($s, 'siswa', "Halo {$s->name}, dokumen {$document->type} perlu diperbaiki: {$data['note']}. Mohon unggah ulang. Terima kasih — Atmaja Global Edu", 'dokumen');
        Activity::log($s, "Revisi {$document->type} diminta: {$data['note']}");

        return back()->with('success', 'Permintaan revisi dikirim ke WhatsApp '.$s->name.'.');
    }

    public function remind(StudentDocument $document, WhatsAppService $wa)
    {
        $s = $document->student;
        $body = $wa->render('dokumen', ['sapaan' => $s->name, 'dokumen' => $document->type, 'nama_siswa' => $s->name, 'tenggat' => today()->addDays(7)->translatedFormat('j F Y')]);
        foreach (['siswa', 'wali'] as $r) {
            $wa->sendToStudent($s, $r, $body, 'dokumen');
        }

        return back()->with('success', "Pengingat {$document->type} dikirim ke {$s->name} & wali.");
    }

    public function visaStore(Request $request)
    {
        $data = $request->validate(['student_id' => 'required|exists:students,id|unique:visa_processes,student_id', 'route' => 'required|in:my,cn,ri', 'application_no' => 'nullable|string|max:60', 'target_departure' => 'nullable|string|max:30']);
        VisaProcess::create($data);

        return back()->with('success', 'Proses visa ditambahkan.');
    }

    public function visaUpdate(Request $request, VisaProcess $visa)
    {
        $visa->update($request->validate(['application_no' => 'nullable|string|max:60', 'target_departure' => 'nullable|string|max:30', 'notes' => 'nullable|string|max:1000']));

        return back()->with('success', 'Data visa disimpan.');
    }

    public function visaStep(Request $request, VisaProcess $visa, WhatsAppService $wa)
    {
        $dir = $request->validate(['dir' => 'required|in:next,back'])['dir'];
        $steps = $visa->steps();
        if ($dir === 'next' && ! $visa->isDone()) {
            $label = $steps[$visa->current_step];
            $visa->events()->create(['step' => $visa->current_step, 'action' => 'done', 'user_id' => auth()->id()]);
            $visa->increment('current_step');
            Activity::log($visa->student, "Visa: {$label} selesai");
            if ($request->boolean('notify')) {
                $s = $visa->student;
                $wa->sendToStudent($s, 'wali', $wa->render('visa', ['sapaan' => $s->guardian_name ?: 'Bapak/Ibu', 'nama_siswa' => $s->name, 'tahap' => $label]), 'visa');
            }

            return back()->with('success', "{$label} · {$visa->student->name} ditandai selesai.");
        }
        if ($dir === 'back' && $visa->current_step > 0) {
            $visa->decrement('current_step');
            $visa->events()->create(['step' => $visa->current_step, 'action' => 'undo', 'user_id' => auth()->id()]);
        }

        return back();
    }
}
