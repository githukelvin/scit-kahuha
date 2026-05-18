<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Result;
use App\Models\UnitOffering;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResultComputer
{
    /**
     * Compute (do not persist) Result rows for every enrollment in this offering.
     * NULL marks count as 0 — director responsibility to ensure complete entry.
     */
    public function compute(UnitOffering $offering): Collection
    {
        $offering->loadMissing(['unit', 'enrollments.marks']);
        $creditHours = $offering->unit->credit_hours;

        return $offering->enrollments->map(function (Enrollment $enrollment) use ($creditHours) {
            $total = (float) $enrollment->marks->sum('score');
            $grade = Mark::gradeFor($total);
            $points = Result::GRADE_POINTS[$grade] * $creditHours;

            return new Result([
                'enrollment_id' => $enrollment->id,
                'total_score' => $total,
                'grade' => $grade,
                'credit_points' => $points,
                'status' => 'published',
            ]);
        });
    }

    /**
     * Compute + persist results, transition the offering to 'published',
     * clear any rejection_reason. Idempotent via updateOrCreate.
     *
     * @return Collection<int, Result> the persisted result rows
     */
    public function publish(UnitOffering $offering, ?int $approvedBy = null): Collection
    {
        return DB::transaction(function () use ($offering, $approvedBy) {
            $results = $this->compute($offering);
            $now = now();

            foreach ($results as $r) {
                Result::updateOrCreate(
                    ['enrollment_id' => $r->enrollment_id],
                    [
                        'total_score' => $r->total_score,
                        'grade' => $r->grade,
                        'credit_points' => $r->credit_points,
                        'status' => 'published',
                        'approved_by' => $approvedBy,
                        'published_at' => $now,
                    ],
                );
            }

            $offering->update([
                'status' => 'published',
                'rejection_reason' => null,
            ]);

            return Result::whereIn('enrollment_id', $offering->enrollments->pluck('id'))->get();
        });
    }
}
