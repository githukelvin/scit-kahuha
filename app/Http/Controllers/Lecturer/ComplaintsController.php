<?php

namespace App\Http\Controllers\Lecturer;

use App\Events\ComplaintResolved;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\ResolveComplaintRequest;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ComplaintsController extends Controller
{
    public function index(): InertiaResponse
    {
        $complaints = Complaint::query()
            ->forLecturer(auth()->id())
            ->with(['student.user:id,name,email', 'enrollment.unitOffering.unit'])
            ->latest()
            ->get()
            ->map(fn (Complaint $c) => [
                'id' => $c->id,
                'subject' => $c->subject,
                'status' => $c->status,
                'student_name' => $c->student?->user?->name,
                'student_reg_no' => $c->student?->reg_no,
                'unit_code' => $c->enrollment->unitOffering->unit->code,
                'created_at' => $c->created_at?->toDateTimeString(),
                'resolved_at' => $c->resolved_at?->toDateTimeString(),
            ]);

        return Inertia::render('lecturer/complaints/index', [
            'complaints' => $complaints,
        ]);
    }

    public function show(Complaint $complaint): InertiaResponse
    {
        abort_unless($complaint->lecturer_id === auth()->id(), 403);

        if ($complaint->status === Complaint::STATUS_OPEN) {
            $complaint->update(['status' => Complaint::STATUS_IN_REVIEW]);
        }

        $complaint->load([
            'student.user:id,name,email,phone',
            'student.programme:id,code,name',
            'enrollment.unitOffering.unit',
            'enrollment.unitOffering.semester',
            'enrollment.marks',
            'enrollment.result',
        ]);

        return Inertia::render('lecturer/complaints/show', [
            'complaint' => [
                'id' => $complaint->id,
                'subject' => $complaint->subject,
                'description' => $complaint->description,
                'status' => $complaint->status,
                'resolution' => $complaint->resolution,
                'created_at' => $complaint->created_at?->toDateTimeString(),
                'resolved_at' => $complaint->resolved_at?->toDateTimeString(),
                'student' => [
                    'name' => $complaint->student->user->name,
                    'email' => $complaint->student->user->email,
                    'reg_no' => $complaint->student->reg_no,
                    'programme' => $complaint->student->programme?->code,
                ],
                'unit' => [
                    'code' => $complaint->enrollment->unitOffering->unit->code,
                    'name' => $complaint->enrollment->unitOffering->unit->name,
                    'semester' => $complaint->enrollment->unitOffering->semester->name,
                ],
                'marks' => $complaint->enrollment->marks->map(fn ($m) => [
                    'assessment_type' => $m->assessment_type,
                    'score' => (float) $m->score,
                    'max_score' => (float) $m->max_score,
                ])->values(),
                'result' => $complaint->enrollment->result ? [
                    'total_score' => (float) $complaint->enrollment->result->total_score,
                    'grade' => $complaint->enrollment->result->grade,
                ] : null,
            ],
        ]);
    }

    public function update(ResolveComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        $complaint->update([
            'status' => $request->string('status'),
            'resolution' => $request->string('resolution'),
            'resolved_at' => now(),
        ]);

        ComplaintResolved::dispatch($complaint->fresh());

        return redirect()
            ->route('teaching.complaints.index')
            ->with('success', 'Complaint marked '.$complaint->status.'. Student has been notified.');
    }
}
