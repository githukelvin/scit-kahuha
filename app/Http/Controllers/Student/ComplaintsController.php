<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreComplaintRequest;
use App\Models\Complaint;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ComplaintsController extends Controller
{
    public function index(): InertiaResponse
    {
        $student = $this->resolveStudent();

        $complaints = Complaint::query()
            ->where('student_id', $student->id)
            ->with(['enrollment.unitOffering.unit', 'enrollment.unitOffering.semester', 'lecturer:id,name'])
            ->latest()
            ->get()
            ->map(fn (Complaint $c) => [
                'id' => $c->id,
                'subject' => $c->subject,
                'status' => $c->status,
                'unit_code' => $c->enrollment->unitOffering->unit->code,
                'unit_name' => $c->enrollment->unitOffering->unit->name,
                'semester' => $c->enrollment->unitOffering->semester->name,
                'lecturer_name' => $c->lecturer?->name,
                'resolution' => $c->resolution,
                'created_at' => $c->created_at?->toDateTimeString(),
                'resolved_at' => $c->resolved_at?->toDateTimeString(),
            ]);

        return Inertia::render('student/complaints/index', [
            'complaints' => $complaints,
        ]);
    }

    public function create(): InertiaResponse
    {
        $student = $this->resolveStudent();

        $activeEnrollmentIds = Complaint::query()
            ->where('student_id', $student->id)
            ->whereIn('status', Complaint::ACTIVE_STATUSES)
            ->pluck('enrollment_id');

        $eligible = Enrollment::query()
            ->where('student_id', $student->id)
            ->whereHas('unitOffering', fn ($q) => $q->where('status', 'published'))
            ->whereHas('result')
            ->whereNotIn('id', $activeEnrollmentIds)
            ->with(['unitOffering.unit', 'unitOffering.semester'])
            ->get()
            ->map(fn (Enrollment $e) => [
                'id' => $e->id,
                'unit_code' => $e->unitOffering->unit->code,
                'unit_name' => $e->unitOffering->unit->name,
                'semester' => $e->unitOffering->semester->name,
            ])
            ->values();

        return Inertia::render('student/complaints/create', [
            'eligible_enrollments' => $eligible,
        ]);
    }

    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $student = $this->resolveStudent();
        $enrollment = Enrollment::with('unitOffering')->findOrFail($request->integer('enrollment_id'));

        Complaint::create([
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $enrollment->unitOffering->lecturer_id,
            'subject' => $request->string('subject'),
            'description' => $request->string('description'),
            'status' => Complaint::STATUS_OPEN,
        ]);

        return redirect()
            ->route('my.complaints.index')
            ->with('success', 'Complaint submitted. Your lecturer will review it shortly.');
    }

    private function resolveStudent(): Student
    {
        $student = auth()->user()?->student;
        abort_unless($student, 403);

        return $student;
    }
}
