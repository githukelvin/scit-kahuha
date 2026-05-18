<?php

namespace Tests\Feature\Complaints;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Spatie\Permission\Models\Role;

trait ComplaintsTestHelpers
{
    protected function ensureRoles(): void
    {
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    /**
     * Build a published unit-offering scenario: 1 lecturer, N enrolled students,
     * marks + result rows seeded for each. Returns the offering with relations
     * eager-loaded.
     */
    protected function publishedOffering(int $studentCount = 1): UnitOffering
    {
        $this->ensureRoles();

        $programme = Programme::factory()->create();
        $semester = Semester::factory()->create();
        $lecturer = User::factory()->create();
        $lecturer->assignRole('lecturer');
        $unit = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'semester_id' => $semester->id,
            'lecturer_id' => $lecturer->id,
            'status' => 'published',
        ]);

        foreach (Student::factory()->count($studentCount)->for($programme)->create() as $s) {
            $s->user->assignRole('student');
            $s->user->update(['phone' => '+254700123'.str_pad((string) $s->id, 3, '0', STR_PAD_LEFT)]);
            $enr = Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
            foreach (Mark::ASSESSMENTS as $type => $max) {
                Mark::create([
                    'enrollment_id' => $enr->id,
                    'assessment_type' => $type,
                    'score' => min($max, round($max * 0.7, 2)),
                    'max_score' => $max,
                ]);
            }
            Result::create([
                'enrollment_id' => $enr->id,
                'total_score' => 70,
                'grade' => 'B',
                'credit_points' => 9,
                'status' => 'published',
                'published_at' => now(),
            ]);
        }

        return $offering->fresh(['unit', 'semester', 'enrollments.student.user', 'enrollments.marks', 'enrollments.result']);
    }

    protected function userWithRole(string $role): User
    {
        $this->ensureRoles();
        $u = User::factory()->create(['email_verified_at' => now()]);
        $u->assignRole($role);

        return $u;
    }
}
