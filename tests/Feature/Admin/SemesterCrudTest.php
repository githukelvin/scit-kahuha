<?php

namespace Tests\Feature\Admin;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SemesterCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Y2S1',
            'academic_year' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-01-31',
            'is_active' => 0,
        ], $overrides);
    }

    public function test_admin_can_list_semesters(): void
    {
        Semester::factory()->count(2)->create();
        $this->actingAs($this->admin())->get('/admin/semesters')->assertOk();
    }

    public function test_admin_can_create_semester(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/semesters', $this->validPayload())
            ->assertRedirect('/admin/semesters');

        $this->assertDatabaseHas('semesters', ['name' => 'Y2S1', 'academic_year' => '2025/2026']);
    }

    public function test_admin_can_update_semester(): void
    {
        $semester = Semester::factory()->create(['name' => 'Y1S1', 'academic_year' => '2024/2025']);

        $this->actingAs($this->admin())
            ->put("/admin/semesters/{$semester->id}", $this->validPayload(['name' => 'Y9S9']))
            ->assertRedirect('/admin/semesters');

        $this->assertDatabaseHas('semesters', ['id' => $semester->id, 'name' => 'Y9S9']);
    }

    public function test_admin_can_delete_semester(): void
    {
        $semester = Semester::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/semesters/{$semester->id}")
            ->assertRedirect('/admin/semesters');

        $this->assertDatabaseMissing('semesters', ['id' => $semester->id]);
    }

    public function test_non_admin_cannot_access_semesters(): void
    {
        Role::firstOrCreate(['name' => 'student']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/semesters')->assertForbidden();
    }
}
