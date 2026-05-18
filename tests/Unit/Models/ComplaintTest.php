<?php

namespace Tests\Unit\Models;

use App\Models\Complaint;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'lecturer'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    public function test_complaint_belongs_to_student_enrollment_lecturer(): void
    {
        $complaint = Complaint::factory()->create();

        $this->assertInstanceOf(Student::class, $complaint->student);
        $this->assertInstanceOf(Enrollment::class, $complaint->enrollment);
        $this->assertInstanceOf(User::class, $complaint->lecturer);
    }

    public function test_for_lecturer_scope_filters_by_lecturer_id(): void
    {
        $base = Complaint::factory()->create();
        $other = Complaint::factory()->create([
            'student_id' => $base->student_id,
            'enrollment_id' => $base->enrollment_id,
        ]);

        $rows = Complaint::query()->forLecturer($base->lecturer_id)->get();

        $this->assertTrue($rows->contains('id', $base->id));
        $this->assertFalse($rows->contains('id', $other->id));
    }

    public function test_active_scope_returns_open_and_in_review(): void
    {
        $base = Complaint::factory()->create(['status' => Complaint::STATUS_OPEN]);
        $shared = ['student_id' => $base->student_id, 'enrollment_id' => $base->enrollment_id, 'lecturer_id' => $base->lecturer_id];
        Complaint::factory()->inReview()->create($shared);
        Complaint::factory()->resolved()->create($shared);

        $this->assertSame(2, Complaint::query()->active()->count());
    }
}
