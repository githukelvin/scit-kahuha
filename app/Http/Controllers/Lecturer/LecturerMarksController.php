<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\MarkBulkSaveRequest;
use App\Http\Requests\Lecturer\MarkImportRequest;
use App\Imports\MarksImport;
use App\Models\Mark;
use App\Models\Student;
use App\Models\UnitOffering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class LecturerMarksController extends Controller
{
    public function edit(UnitOffering $offering): Response
    {
        $this->authorizeView($offering);

        $enrollments = $offering->enrollments()
            ->with(['student:id,reg_no,user_id', 'student.user:id,name'])
            ->orderBy(
                Student::select('reg_no')->whereColumn('students.id', 'enrollments.student_id')
            )
            ->get(['id', 'student_id']);

        $marks = Mark::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get(['enrollment_id', 'assessment_type', 'score', 'max_score']);

        return Inertia::render('lecturer/teaching/marks', [
            'offering' => $offering->load(['unit:id,code,name', 'semester:id,name,academic_year']),
            'enrollments' => $enrollments,
            'marks' => $marks,
            'assessments' => Mark::ASSESSMENTS,
        ]);
    }

    public function save(MarkBulkSaveRequest $request, UnitOffering $offering): RedirectResponse
    {
        $this->authorizeEdit($offering);

        $data = $request->validated();
        $enrollmentIds = $offering->enrollments()->pluck('id')->all();
        $lecturerId = auth()->id();

        DB::transaction(function () use ($data, $enrollmentIds, $lecturerId): void {
            foreach ($data['marks'] as $row) {
                if (! in_array($row['enrollment_id'], $enrollmentIds, true)) {
                    continue; // silently skip rows for other offerings
                }
                $type = $row['assessment_type'];
                Mark::updateOrCreate(
                    ['enrollment_id' => $row['enrollment_id'], 'assessment_type' => $type],
                    [
                        'score' => $row['score'] ?? null,
                        'max_score' => Mark::ASSESSMENTS[$type],
                        'entered_by' => $lecturerId,
                    ],
                );
            }
        });

        return back()->with('toast', ['type' => 'success', 'message' => 'Marks saved.']);
    }

    public function import(MarkImportRequest $request, UnitOffering $offering): RedirectResponse
    {
        $this->authorizeEdit($offering);

        $import = new MarksImport($offering, auth()->id());

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Could not read the uploaded file. Please check the format and try again.',
            ]);
        }

        $msg = "{$import->importedCount} row(s) imported";
        if (count($import->errors) > 0) {
            $msg .= '; '.count($import->errors).' row(s) skipped';
        }

        return back()->with('toast', [
            'type' => count($import->errors) > 0 ? 'warning' : 'success',
            'message' => $msg,
            'details' => $import->errors,
        ]);
    }

    public function submit(UnitOffering $offering): RedirectResponse
    {
        $this->authorizeEdit($offering);

        $offering->update([
            'status' => 'submitted',
            'rejection_reason' => null,
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Submitted for approval.']);
    }

    private function authorizeView(UnitOffering $offering): void
    {
        Gate::authorize('view', $offering);
    }

    private function authorizeEdit(UnitOffering $offering): void
    {
        Gate::authorize('actOn', $offering);
    }
}
