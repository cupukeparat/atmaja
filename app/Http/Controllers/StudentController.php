<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Services\Numbering;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->only('q', 'direction', 'stage', 'pay');
        $students = Student::query()
            ->with(['program:id,name', 'counselor:id,name'])
            ->withCount(['documents', 'documents as docs_ok_count' => fn ($q) => $q->where('status', 'verified')])
            ->withSum(['invoices as billed' => fn ($q) => $q->where('status', '!=', 'void')], 'total')
            ->withSum(['invoices as paid_sum' => fn ($q) => $q->where('status', '!=', 'void')], 'paid')
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'ilike', "%{$v}%")->orWhere('code', 'ilike', "%{$v}%")->orWhere('destination', 'ilike', "%{$v}%")))
            ->when($f['direction'] ?? null, fn ($q, $v) => $q->where('direction', $v))
            ->when($f['stage'] ?? null, fn ($q, $v) => $q->where('stage', $v))
            ->when(($f['pay'] ?? null) === 'overdue', fn ($q) => $q->whereHas('invoices', fn ($i) => $i->open()->where('due_date', '<', today())))
            ->latest('updated_at')
            ->paginate(20)->withQueryString();

        return Inertia::render('Siswa/Index', [
            'students' => $students,
            'filters' => $f,
            'stages' => config('atmaja.stages'),
            'counts' => [
                'all' => Student::count(),
                'out' => Student::where('direction', 'out')->count(),
                'in' => Student::where('direction', 'in')->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $lead = $request->integer('lead') ? \App\Models\Lead::find($request->integer('lead')) : null;
        $prefill = $lead ? ['name' => $lead->name, 'phone' => $lead->phone, 'email' => $lead->email, 'city' => $lead->city,
            'program_id' => $lead->program_id, 'referrer_id' => $lead->partner_id, 'stage' => 'consult', 'lead_id' => $lead->id] : null;

        return Inertia::render('Siswa/Form', $this->formOptions() + ['student' => null, 'prefill' => $prefill]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['code'] = $this->nextCode($data['direction']);
        $student = Student::create($data);
        foreach (config('atmaja.document_types') as $type) {
            if ($type === 'Formulir JW202' && ! str_contains((string) $student->destination, 'Tiongkok') && ! str_contains((string) $student->destination, 'ACEC')) {
                continue;
            }
            if ($type === 'ITAS / izin tinggal' && $student->direction === 'out') {
                continue;
            }
            $student->documents()->create(['type' => $type, 'status' => 'none']);
        }
        Activity::log($student, 'Siswa didaftarkan');
        LeadController::markConverted($request->integer('lead_id') ?: null, $student);

        return redirect()->route('siswa.show', $student)->with('success', "Siswa {$student->name} terdaftar dengan nomor {$student->code}.");
    }

    public function show(Student $student)
    {
        $student->load(['program:id,name,code', 'partner:id,name', 'referrer:id,name', 'counselor:id,name',
            'documents' => fn ($q) => $q->orderBy('id'), 'visa', 'messages' => fn ($q) => $q->latest()->limit(30),
            'activities' => fn ($q) => $q->with('user:id,name')->latest()->limit(30),
            'invoices' => fn ($q) => $q->with(['payments', 'links' => fn ($l) => $l->latest()])->latest('date')]);

        return Inertia::render('Siswa/Show', [
            'student' => $student,
            'templates' => collect(WhatsAppService::TEMPLATES)->map(fn ($t, $k) => ['key' => $k, 'label' => $t[0], 'body' => $t[1]])->values(),
            'docTypes' => config('atmaja.document_types'),
            'visaSteps' => $student->visa?->steps() ?? [],
            'cashAccounts' => Account::query()->where('is_cash', true)->where('currency', 'IDR')->get(['id', 'code', 'name']),
        ]);
    }

    public function edit(Student $student)
    {
        return Inertia::render('Siswa/Form', $this->formOptions() + ['student' => $student, 'prefill' => null]);
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request, $student));
        Activity::log($student, 'Data siswa diperbarui');

        return redirect()->route('siswa.show', $student)->with('success', 'Data siswa disimpan.');
    }

    public function photo(Request $request, Student $student)
    {
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png|max:2048']);
        $student->update(['photo_path' => $request->file('photo')->store('foto-siswa', 'public')]);

        return back()->with('success', 'Foto siswa diperbarui.');
    }

    public function sendWa(Request $request, Student $student, WhatsAppService $wa)
    {
        $data = $request->validate(['recipient' => 'required|in:siswa,wali,keduanya', 'body' => 'required|string|max:4000', 'template' => 'nullable|string']);
        $targets = $data['recipient'] === 'keduanya' ? ['siswa', 'wali'] : [$data['recipient']];
        $failed = 0;
        foreach ($targets as $t) {
            $failed += $wa->sendToStudent($student, $t, $data['body'], $data['template'] ?? null)->status === 'failed' ? 1 : 0;
        }
        Activity::log($student, 'Pesan WhatsApp dikirim ke '.implode(' & ', $targets));

        return back()->with($failed ? 'error' : 'success', $failed ? 'Sebagian pesan gagal terkirim, cek riwayat WhatsApp.' : 'Pesan WhatsApp terkirim.');
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:160',
            'gender' => 'nullable|in:L,P',
            'birth_date' => 'nullable|date',
            'nationality' => 'required|string|max:60',
            'city' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:30',
            'email' => ['nullable', 'email', Rule::unique('students', 'email')->ignore($student?->id)->whereNull('deleted_at')],
            'guardian_name' => 'nullable|string|max:160',
            'guardian_phone' => 'nullable|string|max:30',
            'direction' => 'required|in:out,in',
            'program_id' => 'nullable|exists:programs,id',
            'partner_id' => 'nullable|exists:partners,id',
            'referrer_id' => 'nullable|exists:partners,id',
            'destination' => 'nullable|string|max:160',
            'intake' => 'nullable|string|max:30',
            'stage' => ['required', Rule::in(array_keys(config('atmaja.stages')))],
            'counselor_id' => 'nullable|exists:users,id',
            'passport_no' => 'nullable|string|max:30',
            'passport_expiry' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
        ]);
    }

    private function formOptions(): array
    {
        return [
            'programs' => Program::query()->where('status', '!=', 'closed')->orderBy('name')->get(['id', 'name', 'direction', 'country']),
            'campuses' => Partner::query()->where('type', 'kampus')->orderBy('name')->get(['id', 'name', 'country']),
            'referrers' => Partner::query()->whereIn('type', ['agen', 'sekolah', 'lembaga'])->orderBy('name')->get(['id', 'name']),
            'counselors' => User::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'stages' => config('atmaja.stages'),
        ];
    }

    private function nextCode(string $direction): string
    {
        return $direction === 'in'
            ? 'AGE-'.now()->format('y').'-I-'.str_pad((string) (Student::withTrashed()->where('direction', 'in')->count() + 1), 3, '0', STR_PAD_LEFT)
            : 'AGE-'.now()->format('y').'-'.str_pad((string) (Student::withTrashed()->where('direction', 'out')->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
