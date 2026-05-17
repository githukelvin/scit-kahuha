<?php

namespace Tests\Feature\Admin;

use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_list_students(): void
    {
        Student::factory()->count(2)->create();
        $this->actingAs($this->admin())->get('/admin/students')->assertOk();
    }

    public function test_admin_can_create_student_atomically(): void
    {
        $programme = Programme::factory()->create();

        $this->actingAs($this->admin())
            ->post('/admin/students', [
                'name' => 'Jane Wanjiku',
                'email' => 'jane.w@scit.tukenya.ac.ke',
                'reg_no' => 'SCIE/99999P/2024',
                'programme_id' => $programme->id,
                'current_semester' => 1,
                'year_admitted' => 2024,
            ])
            ->assertRedirect('/admin/students');

        $this->assertDatabaseHas('students', ['reg_no' => 'SCIE/99999P/2024']);
        $user = User::where('email', 'jane.w@scit.tukenya.ac.ke')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('student'));
    }

    public function test_admin_can_update_student(): void
    {
        $student = Student::factory()->create(['current_semester' => 1]);

        $this->actingAs($this->admin())
            ->put("/admin/students/{$student->id}", [
                'reg_no' => $student->reg_no,
                'programme_id' => $student->programme_id,
                'current_semester' => 3,
                'year_admitted' => $student->year_admitted,
            ])
            ->assertRedirect('/admin/students');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'current_semester' => 3]);
    }

    public function test_admin_can_delete_student_and_cascade_user(): void
    {
        $student = Student::factory()->create();
        $userId = $student->user_id;

        $this->actingAs($this->admin())
            ->delete("/admin/students/{$student->id}")
            ->assertRedirect('/admin/students');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_non_admin_cannot_access_students(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/students')->assertForbidden();
    }
}
