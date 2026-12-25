<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Partner;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Program/Index', [
            'tab' => $request->input('tab', 'program'),
            'programs' => Program::query()->with('partner:id,name')->withCount('students')->orderBy('direction')->orderBy('name')->get(),
            'partners' => Partner::query()->withCount(['students', 'referredStudents', 'leads'])->orderBy('type')->orderBy('name')->get(),
            'leads' => Lead::query()->with(['partner:id,name', 'program:id,name', 'student:id,name'])->latest()->limit(200)->get(),
            'leadStatuses' => Lead::STATUSES,
            'partnerTypes' => Partner::TYPES,
        ]);
    }

    public function create()
    {
        return Inertia::render('Program/Form', ['program' => null, 'partners' => $this->campuses()]);
    }

    public function store(Request $request)
    {
        $program = Program::create($this->validated($request));

        return redirect()->route('program.show', $program)->with('success', 'Program disimpan.');
    }

    public function show(Program $program)
    {
        $program->load(['partner:id,name,country', 'students' => fn ($q) => $q->select('id', 'code', 'name', 'stage', 'program_id', 'intake', 'destination')->latest()]);

        return Inertia::render('Program/Show', ['program' => $program, 'stages' => config('atmaja.stages')]);
    }

    public function edit(Program $program)
    {
        return Inertia::render('Program/Form', ['program' => $program, 'partners' => $this->campuses()]);
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->validated($request, $program));

        return redirect()->route('program.show', $program)->with('success', 'Perubahan program disimpan.');
    }

    private function validated(Request $request, ?Program $program = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('programs')->ignore($program?->id)],
            'name' => 'required|string|max:160',
            'direction' => 'required|in:out,in',
            'country' => 'nullable|string|max:60',
            'category' => 'required|in:layanan,program,inbound',
            'partner_id' => 'nullable|exists:partners,id',
            'price' => 'required|numeric|min:0',
            'duration' => 'nullable|string|max:60',
            'intake' => 'nullable|string|max:60',
            'quota' => 'nullable|integer|min:0',
            'status' => 'required|in:active,draft,closed',
            'description' => 'nullable|string|max:5000',
        ]);
    }

    private function campuses()
    {
        return Partner::query()->where('type', 'kampus')->orderBy('name')->get(['id', 'name']);
    }
}
