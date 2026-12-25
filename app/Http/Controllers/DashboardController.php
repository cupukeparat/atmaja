<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\VisaProcess;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $active = Student::query()->whereNotIn('stage', ['lead']);

        return Inertia::render('Dashboard', [
            'kpi' => [
                'students' => (clone $active)->count(),
                'outbound' => (clone $active)->where('direction', 'out')->count(),
                'inbound' => (clone $active)->where('direction', 'in')->count(),
                'leads' => Lead::query()->whereIn('status', ['new', 'contacted', 'consult'])->count(),
                'docsReview' => StudentDocument::query()->where('status', 'review')->count(),
                'visa' => VisaProcess::query()->get()->reject->isDone()->count(),
                'receivable' => (float) Invoice::query()->open()->selectRaw('COALESCE(SUM(total - paid),0) v')->value('v'),
                'overdue' => (float) Invoice::query()->open()->where('due_date', '<', today())->selectRaw('COALESCE(SUM(total - paid),0) v')->value('v'),
            ],
            'stages' => collect(config('atmaja.stages'))->map(fn ($label, $key) => [
                'key' => $key, 'label' => $label,
                'out' => Student::query()->where('stage', $key)->where('direction', 'out')->count(),
                'in' => Student::query()->where('stage', $key)->where('direction', 'in')->count(),
            ])->values(),
            'recent' => Student::query()->with('program:id,name')->latest('updated_at')->limit(6)
                ->get(['id', 'code', 'name', 'direction', 'destination', 'stage', 'program_id', 'updated_at']),
            'dueSoon' => Invoice::query()->open()->with('student:id,name')->orderBy('due_date')->limit(6)
                ->get(['id', 'number', 'student_id', 'due_date', 'total', 'paid', 'description']),
        ]);
    }
}
