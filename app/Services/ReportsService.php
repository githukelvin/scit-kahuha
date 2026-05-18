<?php

namespace App\Services;

use App\Models\Result;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stateless aggregate queries that back the /reports dashboard.
 *
 * All methods read only Result rows in `status = 'published'`.
 * Filters are optional; nulls mean "no filter".
 */
class ReportsService
{
    public const GRADES = ['A', 'B', 'C', 'D', 'F'];

    /**
     * One row per published unit-offering inside the optional filters,
     * with pass-rate computed against grade ≠ F.
     *
     * @return Collection<int, array{
     *     unit_code: string,
     *     unit_name: string,
     *     semester: string,
     *     total: int,
     *     passed: int,
     *     pass_rate: float
     * }>
     */
    public function passRateByUnit(?int $semesterId = null, ?int $programmeId = null): Collection
    {
        $rows = DB::table('results')
            ->join('enrollments', 'results.enrollment_id', '=', 'enrollments.id')
            ->join('unit_offerings', 'enrollments.unit_offering_id', '=', 'unit_offerings.id')
            ->join('units', 'unit_offerings.unit_id', '=', 'units.id')
            ->join('semesters', 'unit_offerings.semester_id', '=', 'semesters.id')
            ->where('results.status', 'published')
            ->when($semesterId, fn ($q) => $q->where('unit_offerings.semester_id', $semesterId))
            ->when($programmeId, fn ($q) => $q->where('units.programme_id', $programmeId))
            ->groupBy('units.id', 'units.code', 'units.name', 'semesters.name', 'semesters.start_date')
            ->orderBy('units.code')
            ->selectRaw('
                units.code as unit_code,
                units.name as unit_name,
                semesters.name as semester,
                count(*) as total,
                sum(case when results.grade <> ? then 1 else 0 end) as passed
            ', ['F'])
            ->get();

        return $rows->map(fn ($r) => [
            'unit_code' => $r->unit_code,
            'unit_name' => $r->unit_name,
            'semester' => $r->semester,
            'total' => (int) $r->total,
            'passed' => (int) $r->passed,
            'pass_rate' => $r->total > 0 ? round(($r->passed / $r->total) * 100, 1) : 0.0,
        ])->values();
    }

    /**
     * Counts of each letter A..F under the optional filters. Missing letters
     * are returned as 0 so the chart never has gaps.
     *
     * @return array<string, int>
     */
    public function gradeDistribution(?int $semesterId = null, ?int $programmeId = null): array
    {
        $counts = DB::table('results')
            ->join('enrollments', 'results.enrollment_id', '=', 'enrollments.id')
            ->join('unit_offerings', 'enrollments.unit_offering_id', '=', 'unit_offerings.id')
            ->join('units', 'unit_offerings.unit_id', '=', 'units.id')
            ->where('results.status', 'published')
            ->when($semesterId, fn ($q) => $q->where('unit_offerings.semester_id', $semesterId))
            ->when($programmeId, fn ($q) => $q->where('units.programme_id', $programmeId))
            ->groupBy('results.grade')
            ->pluck(DB::raw('count(*)'), 'results.grade')
            ->all();

        $baseline = array_fill_keys(self::GRADES, 0);

        return array_replace($baseline, array_map(fn ($v) => (int) $v, $counts));
    }

    /**
     * Weighted GPA per (semester, programme), ordered by semester start_date.
     * GPA = sum(credit_points) / sum(unit.credit_hours).
     *
     * @return Collection<int, array{
     *     semester: string,
     *     academic_year: string,
     *     programme_code: string,
     *     programme_name: string,
     *     gpa: float
     * }>
     */
    public function gpaTrendByProgramme(): Collection
    {
        $rows = DB::table('results')
            ->join('enrollments', 'results.enrollment_id', '=', 'enrollments.id')
            ->join('unit_offerings', 'enrollments.unit_offering_id', '=', 'unit_offerings.id')
            ->join('units', 'unit_offerings.unit_id', '=', 'units.id')
            ->join('semesters', 'unit_offerings.semester_id', '=', 'semesters.id')
            ->join('programmes', 'units.programme_id', '=', 'programmes.id')
            ->where('results.status', 'published')
            ->groupBy('semesters.id', 'semesters.name', 'semesters.academic_year', 'semesters.start_date', 'programmes.id', 'programmes.code', 'programmes.name')
            ->orderBy('semesters.start_date')
            ->orderBy('programmes.code')
            ->selectRaw('
                semesters.name as semester,
                semesters.academic_year,
                programmes.code as programme_code,
                programmes.name as programme_name,
                sum(results.credit_points) as total_points,
                sum(units.credit_hours) as total_hours
            ')
            ->get();

        return $rows->map(fn ($r) => [
            'semester' => $r->semester,
            'academic_year' => $r->academic_year,
            'programme_code' => $r->programme_code,
            'programme_name' => $r->programme_name,
            'gpa' => $r->total_hours > 0 ? round($r->total_points / $r->total_hours, 2) : 0.0,
        ])->values();
    }

    /**
     * Top-line KPIs for the dashboard hero strip.
     *
     * @return array{
     *     total_students: int,
     *     total_results: int,
     *     pass_rate: float,
     *     top_unit: ?array{unit_code: string, pass_rate: float},
     *     bottom_unit: ?array{unit_code: string, pass_rate: float}
     * }
     */
    public function kpis(?int $semesterId = null, ?int $programmeId = null): array
    {
        $perUnit = $this->passRateByUnit($semesterId, $programmeId);

        $totalResults = (int) $perUnit->sum('total');
        $totalPassed = (int) $perUnit->sum('passed');

        $totalStudents = DB::table('results')
            ->join('enrollments', 'results.enrollment_id', '=', 'enrollments.id')
            ->join('unit_offerings', 'enrollments.unit_offering_id', '=', 'unit_offerings.id')
            ->join('units', 'unit_offerings.unit_id', '=', 'units.id')
            ->where('results.status', 'published')
            ->when($semesterId, fn ($q) => $q->where('unit_offerings.semester_id', $semesterId))
            ->when($programmeId, fn ($q) => $q->where('units.programme_id', $programmeId))
            ->distinct('enrollments.student_id')
            ->count('enrollments.student_id');

        $top = $perUnit->sortByDesc(fn ($r) => [$r['pass_rate'], $r['total']])->first();
        $bottom = $perUnit->sortBy(fn ($r) => [$r['pass_rate'], -$r['total']])->first();

        return [
            'total_students' => $totalStudents,
            'total_results' => $totalResults,
            'pass_rate' => $totalResults > 0 ? round(($totalPassed / $totalResults) * 100, 1) : 0.0,
            'top_unit' => $top ? ['unit_code' => $top['unit_code'], 'pass_rate' => $top['pass_rate']] : null,
            'bottom_unit' => $bottom ? ['unit_code' => $bottom['unit_code'], 'pass_rate' => $bottom['pass_rate']] : null,
        ];
    }
}
