<?php

namespace Tests\Feature\Reports;

use App\Models\Enrollment;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Spatie\Permission\Models\Role;

trait ReportsTestHelpers
{
    protected function ensureRoles(): void
    {
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    protected function userWithRole(string $role): User
    {
        $this->ensureRoles();
        $u = User::factory()->create(['email_verified_at' => now()]);
        $u->assignRole($role);

        return $u;
    }

    /**
     * Build a published unit-offering with N students, each having a Result.
     * Grades cycle through ['A','B','C','D','F'] so callers can predict counts.
     *
     * @param  array<int, string>  $grades  Exactly one grade per student, e.g. ['A','B','F']
     */
    protected function publishedOfferingWithGrades(
        array $grades,
        ?Programme $programme = null,
        ?Semester $semester = null,
    ): UnitOffering {
        $this->ensureRoles();
        $programme ??= Programme::factory()->create();
        $semester ??= Semester::factory()->create();
        $lecturer = $this->userWithRole('lecturer');
        $unit = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'semester_id' => $semester->id,
            'lecturer_id' => $lecturer->id,
            'status' => 'published',
        ]);

        foreach (Student::factory()->count(count($grades))->for($programme)->create() as $i => $s) {
            $s->user->assignRole('student');
            $enr = Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
            $grade = $grades[$i];
            Result::create([
                'enrollment_id' => $enr->id,
                'total_score' => match ($grade) {
                    'A' => 80, 'B' => 65, 'C' => 55, 'D' => 45, default => 30
                },
                'grade' => $grade,
                'credit_points' => Result::GRADE_POINTS[$grade] * 3,
                'status' => 'published',
                'published_at' => now(),
            ]);
        }

        return $offering->fresh(['unit', 'semester', 'enrollments.student.user', 'enrollments.result']);
    }
}
