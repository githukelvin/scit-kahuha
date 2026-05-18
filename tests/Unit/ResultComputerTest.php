<?php

namespace Tests\Unit;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Services\ResultComputer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResultComputerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['lecturer', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function offeringWithMarks(int $students, float $perAssessmentScore): UnitOffering
    {
        $programme = Programme::factory()->create();
        $unit = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'status' => 'submitted',
        ]);

        foreach (Student::factory()->count($students)->for($programme)->create() as $s) {
            $enrollment = Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
            foreach (Mark::ASSESSMENTS as $type => $max) {
                Mark::create([
                    'enrollment_id' => $enrollment->id,
                    'assessment_type' => $type,
                    'score' => min($max, $perAssessmentScore),
                    'max_score' => $max,
                    'entered_by' => null,
                ]);
            }
        }

        return $offering->fresh();
    }

    public function test_compute_returns_one_result_per_enrollment(): void
    {
        $offering = $this->offeringWithMarks(students: 3, perAssessmentScore: 5);

        $results = (new ResultComputer)->compute($offering);

        $this->assertCount(3, $results);
    }

    public function test_publish_persists_and_flips_offering_status(): void
    {
        $offering = $this->offeringWithMarks(students: 2, perAssessmentScore: 6);

        (new ResultComputer)->publish($offering, approvedBy: null);

        $this->assertSame('published', $offering->fresh()->status);
        $this->assertSame(2, Result::count());
    }

    public function test_publish_is_idempotent_via_update_or_create(): void
    {
        $offering = $this->offeringWithMarks(students: 2, perAssessmentScore: 6);

        (new ResultComputer)->publish($offering, approvedBy: null);
        (new ResultComputer)->publish($offering->fresh(), approvedBy: null);

        $this->assertSame(2, Result::count());  // still just 2, not 4
    }
}
