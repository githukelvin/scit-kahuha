<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Student;
use App\Services\StudentTranscript;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class StudentResultsController extends Controller
{
    public function __construct(private readonly StudentTranscript $transcript) {}

    public function index(?Semester $semester = null): InertiaResponse
    {
        $student = $this->resolveStudent();
        $available = $this->transcript->availableSemesters($student);

        if ($available->isEmpty()) {
            return Inertia::render('student/results/index', [
                'current_semester' => null,
                'available_semesters' => [],
                'rows' => [],
                'totals' => null,
                'summary' => null,
                'cumulative_gpa' => null,
            ]);
        }

        if ($semester) {
            abort_unless($available->contains('id', $semester->id), 404);
            $current = $semester;
        } else {
            $current = $available->first();
        }

        $payload = $this->transcript->forStudentInSemester($student, $current);

        return Inertia::render('student/results/index', [
            'current_semester' => $current->only(['id', 'name', 'academic_year']),
            'available_semesters' => $available->map->only(['id', 'name', 'academic_year'])->values()->all(),
            'rows' => $payload['rows'],
            'totals' => $payload['totals'],
            'summary' => $payload['summary'],
            'cumulative_gpa' => $this->transcript->cumulativeGpa($student),
        ]);
    }

    public function pdf(Semester $semester): Response
    {
        $student = $this->resolveStudent();
        $available = $this->transcript->availableSemesters($student);

        abort_unless($available->contains('id', $semester->id), 404);

        $payload = $this->transcript->forStudentInSemester($student, $semester);

        $student->loadMissing('user', 'programme');

        $pdf = Pdf::loadView('pdf.result-slip', [
            'student' => $student,
            'semester' => $semester,
            'rows' => $payload['rows'],
            'totals' => $payload['totals'],
            'cumulative_gpa' => $this->transcript->cumulativeGpa($student),
        ])->setPaper('a4');

        $filename = "{$student->reg_no}_{$semester->name}_{$semester->academic_year}.pdf";
        // Filenames can't contain '/' (academic_year has it)
        $filename = str_replace('/', '-', $filename);

        return $pdf->download($filename);
    }

    private function resolveStudent(): Student
    {
        $student = auth()->user()->student;
        abort_unless($student instanceof Student, 404);

        return $student;
    }
}
