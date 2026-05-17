<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnrollmentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_list_enrollments(): void
    {
        Enrollment::factory()->count(2)->create();
        $this->actingAs($this->admin())->get('/admin/enrollments')->assertOk();
    }

    public function test_admin_can_create_enrollment(): void
    {
        $student = Student::factory()->create();
        $offering = UnitOffering::factory()->create();

        $this->actingAs($this->admin())
            ->post('/admin/enrollments', [
                'student_id' => $student->id,
                'unit_offering_id' => $offering->id,
                'status' => 'active',
            ])
            ->assertRedirect('/admin/enrollments');

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'unit_offering_id' => $offering->id,
        ]);
    }

    public function test_admin_can_update_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create(['status' => 'active']);

        $this->actingAs($this->admin())
            ->put("/admin/enrollments/{$enrollment->id}", [
                'student_id' => $enrollment->student_id,
                'unit_offering_id' => $enrollment->unit_offering_id,
                'status' => 'completed',
            ])
            ->assertRedirect('/admin/enrollments');

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'completed']);
    }

    public function test_admin_can_delete_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/enrollments/{$enrollment->id}")
            ->assertRedirect('/admin/enrollments');

        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);
    }

    public function test_non_admin_cannot_access_enrollments(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/enrollments')->assertForbidden();
    }
}
