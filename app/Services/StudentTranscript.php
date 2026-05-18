<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Support\Collection;

class StudentTranscript
{
    /**
     * Build the transcript payload for one student × one semester.
     *
     * @return array{
     *     rows: list<array{
     *         enrollment_id: int,
     *         unit_code: string,
     *         unit_name: string,
     *         credit_hours: int,
     *         status: string,
     *         pending: bool,
     *         total_score: ?float,
     *         grade: ?string,
     *         credit_points: ?float,
     *     }>,
     *     totals: array{credit_hours: int, credit_points: float, gpa: ?float, classification: ?string},
     *     summary: array{units_count: int, published_count: int, pending_count: int},
     * }
     */
    public function forStudentInSemester(Student $student, Semester $semester): array
    {
        $enrollments = $student->enrollments()
            ->with([
                'unitOffering.unit:id,code,name,credit_hours',
                'unitOffering.semester:id',
                'result',
            ])
            ->whereHas('unitOffering', fn ($q) => $q->where('semester_id', $semester->id))
            ->get();

        $rows = $enrollments->map(fn (Enrollment $e) => $this->row($e));
        $published = $rows->where('pending', false);

        $totalCH = (int) $published->sum('credit_hours');
        $totalCP = (float) $published->sum('credit_points');
        $gpa = $totalCH > 0 ? round($totalCP / $totalCH, 2) : null;

        return [
            'rows' => $rows->values()->all(),
            'totals' => [
                'credit_hours' => $totalCH,
                'credit_points' => round($totalCP, 2),
                'gpa' => $gpa,
                'classification' => $this->classify($gpa),
            ],
            'summary' => [
                'units_count' => $rows->count(),
                'published_count' => $published->count(),
                'pending_count' => $rows->count() - $published->count(),
            ],
        ];
    }

    /** Cumulative GPA weighted across ALL the student's published Results. */
    public function cumulativeGpa(Student $student): ?float
    {
        $rows = $student->enrollments()
            ->whereHas('result')
            ->with(['result:id,enrollment_id,credit_points', 'unitOffering.unit:id,credit_hours'])
            ->get();

        $ch = 0;
        $cp = 0.0;
        foreach ($rows as $e) {
            $ch += (int) $e->unitOffering->unit->credit_hours;
            $cp += (float) $e->result->credit_points;
        }

        return $ch > 0 ? round($cp / $ch, 2) : null;
    }

    /**
     * GPA → classification name (per TUK 4-point convention).
     */
    public function classify(?float $gpa): ?string
    {
        if ($gpa === null) {
            return null;
        }

        return match (true) {
            $gpa >= 3.5 => 'First Class',
            $gpa >= 2.5 => 'Upper Second',
            $gpa >= 1.5 => 'Lower Second',
            $gpa >= 1.0 => 'Pass',
            default => 'Fail',
        };
    }

    /**
     * List of semesters this student has any enrollment in,
     * ordered most-recent first.
     *
     * @return Collection<int, Semester>
     */
    public function availableSemesters(Student $student): Collection
    {
        return Semester::query()
            ->whereHas('unitOfferings.enrollments', fn ($q) => $q->where('student_id', $student->id))
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'academic_year', 'start_date', 'end_date', 'is_active']);
    }

    private function row(Enrollment $e): array
    {
        $unit = $e->unitOffering->unit;
        $offering = $e->unitOffering;
        $pending = ! $offering->isPublished() || $e->result === null;

        return [
            'enrollment_id' => $e->id,
            'unit_code' => $unit->code,
            'unit_name' => $unit->name,
            'credit_hours' => (int) $unit->credit_hours,
            'status' => $offering->status,
            'pending' => $pending,
            'total_score' => $pending ? null : (float) $e->result->total_score,
            'grade' => $pending ? null : $e->result->grade,
            'credit_points' => $pending ? null : (float) $e->result->credit_points,
        ];
    }
}
