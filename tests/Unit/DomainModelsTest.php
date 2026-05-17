<?php

namespace Tests\Unit;

use App\Models\Enrollment;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DomainModelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'lecturer'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
    }

    public function test_student_links_to_user_and_programme(): void
    {
        $student = Student::factory()->create();

        $this->assertInstanceOf(User::class, $student->user);
        $this->assertInstanceOf(Programme::class, $student->programme);
        $this->assertTrue($student->user->hasRole('student'));
    }

    public function test_programme_lists_units(): void
    {
        $programme = Programme::factory()->create();
        Unit::factory()->count(3)->for($programme)->create();

        $this->assertCount(3, $programme->fresh()->units);
    }

    public function test_active_scope_returns_only_active_semesters(): void
    {
        Semester::factory()->create(['is_active' => false]);
        Semester::factory()->create(['is_active' => true]);
        Semester::factory()->create(['is_active' => true]);

        $this->assertCount(2, Semester::active()->get());
    }

    public function test_enrollment_links_to_student_and_offering(): void
    {
        $student = Student::factory()->create();
        $offering = UnitOffering::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'unit_offering_id' => $offering->id,
        ]);

        $this->assertTrue($enrollment->student->is($student));
        $this->assertTrue($enrollment->unitOffering->is($offering));
    }

    public function test_unit_offering_lecturer_is_a_user(): void
    {
        $offering = UnitOffering::factory()->create();

        $this->assertInstanceOf(User::class, $offering->lecturer);
        $this->assertTrue($offering->lecturer->hasRole('lecturer'));
    }

    public function test_student_current_year_is_derived_from_semester(): void
    {
        $student = Student::factory()->create(['current_semester' => 4]);

        $this->assertSame(2, $student->current_year);
    }
}
