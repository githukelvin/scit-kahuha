<?php

namespace App\Http\Controllers\Director;

use App\Http\Controllers\Controller;
use App\Http\Requests\Director\RejectionRequest;
use App\Models\Mark;
use App\Models\UnitOffering;
use App\Services\ResultComputer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DirectorApprovalController extends Controller
{
    public function __construct(private readonly ResultComputer $computer) {}

    public function index(): Response
    {
        return Inertia::render('director/approvals/index', [
            'offerings' => UnitOffering::query()
                ->with([
                    'unit:id,code,name',
                    'semester:id,name,academic_year',
                    'lecturer:id,name,email',
                ])
                ->withCount('enrollments')
                ->where('status', 'submitted')
                ->orderBy('updated_at')
                ->get(),
        ]);
    }

    public function show(UnitOffering $offering): Response
    {
        $enrollments = $offering->enrollments()
            ->with(['student:id,reg_no,user_id', 'student.user:id,name'])
            ->get(['id', 'student_id']);

        $marks = Mark::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get(['enrollment_id', 'assessment_type', 'score', 'max_score']);

        // Preview Results (compute without persisting)
        $previews = $this->computer->compute($offering)
            ->keyBy('enrollment_id')
            ->map(fn ($r) => [
                'enrollment_id' => $r->enrollment_id,
                'total_score' => (float) $r->total_score,
                'grade' => $r->grade,
                'credit_points' => (float) $r->credit_points,
            ])
            ->values();

        return Inertia::render('director/approvals/show', [
            'offering' => $offering->load([
                'unit:id,code,name,credit_hours',
                'semester:id,name,academic_year',
                'lecturer:id,name,email',
            ]),
            'enrollments' => $enrollments,
            'marks' => $marks,
            'previews' => $previews,
            'assessments' => Mark::ASSESSMENTS,
        ]);
    }

    public function approve(UnitOffering $offering): RedirectResponse
    {
        Gate::authorize('approve', $offering);

        $this->computer->publish($offering, approvedBy: auth()->id());

        return to_route('approvals.index')->with('toast', [
            'type' => 'success',
            'message' => "{$offering->unit?->code} approved and published.",
        ]);
    }

    public function reject(RejectionRequest $request, UnitOffering $offering): RedirectResponse
    {
        Gate::authorize('reject', $offering);

        $offering->update([
            'status' => 'open',
            'rejection_reason' => $request->validated()['reason'],
        ]);

        return to_route('approvals.index')->with('toast', [
            'type' => 'warning',
            'message' => "{$offering->unit?->code} rejected and sent back to the lecturer.",
        ]);
    }

    public function batchApprove(): RedirectResponse
    {
        $submitted = UnitOffering::where('status', 'submitted')->get();
        $count = 0;

        DB::transaction(function () use ($submitted, &$count) {
            foreach ($submitted as $offering) {
                if (Gate::check('approve', $offering)) {
                    $this->computer->publish($offering, approvedBy: auth()->id());
                    $count++;
                }
            }
        });

        return to_route('approvals.index')->with('toast', [
            'type' => 'success',
            'message' => "{$count} offering(s) approved and published.",
        ]);
    }
}
