<?php

namespace Tests\Feature\Admin;

use App\Models\Programme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProgrammeCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_list_programmes(): void
    {
        Programme::factory()->count(2)->create();

        $this->actingAs($this->admin())->get('/admin/programmes')->assertOk();
    }

    public function test_admin_can_create_programme(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/programmes', [
                'code' => 'DBA',
                'name' => 'Diploma in Business Administration',
                'type' => 'diploma',
                'duration_semesters' => 6,
            ])
            ->assertRedirect('/admin/programmes');

        $this->assertDatabaseHas('programmes', ['code' => 'DBA']);
    }

    public function test_admin_can_update_programme(): void
    {
        $programme = Programme::factory()->create(['code' => 'OLD']);

        $this->actingAs($this->admin())
            ->put("/admin/programmes/{$programme->id}", [
                'code' => 'NEW',
                'name' => 'Renamed Programme',
                'type' => 'btech',
                'duration_semesters' => 8,
            ])
            ->assertRedirect('/admin/programmes');

        $this->assertDatabaseHas('programmes', ['id' => $programme->id, 'code' => 'NEW']);
    }

    public function test_admin_can_delete_programme(): void
    {
        $programme = Programme::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/programmes/{$programme->id}")
            ->assertRedirect('/admin/programmes');

        $this->assertDatabaseMissing('programmes', ['id' => $programme->id]);
    }

    public function test_non_admin_cannot_access_programmes(): void
    {
        Role::firstOrCreate(['name' => 'student']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/programmes')->assertForbidden();
    }
}
