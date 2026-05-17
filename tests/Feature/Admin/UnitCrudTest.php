<?php

namespace Tests\Feature\Admin;

use App\Models\Programme;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnitCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_list_units(): void
    {
        Unit::factory()->count(2)->create();
        $this->actingAs($this->admin())->get('/admin/units')->assertOk();
    }

    public function test_admin_can_create_unit(): void
    {
        $programme = Programme::factory()->create();

        $this->actingAs($this->admin())
            ->post('/admin/units', [
                'programme_id' => $programme->id,
                'code' => 'TEST1234',
                'name' => 'Test Unit',
                'credit_hours' => 3,
            ])
            ->assertRedirect('/admin/units');

        $this->assertDatabaseHas('units', ['code' => 'TEST1234', 'programme_id' => $programme->id]);
    }

    public function test_admin_can_update_unit(): void
    {
        $unit = Unit::factory()->create(['code' => 'OLD0001']);

        $this->actingAs($this->admin())
            ->put("/admin/units/{$unit->id}", [
                'programme_id' => $unit->programme_id,
                'code' => 'NEW0001',
                'name' => 'Renamed',
                'credit_hours' => 4,
            ])
            ->assertRedirect('/admin/units');

        $this->assertDatabaseHas('units', ['id' => $unit->id, 'code' => 'NEW0001']);
    }

    public function test_admin_can_delete_unit(): void
    {
        $unit = Unit::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/units/{$unit->id}")
            ->assertRedirect('/admin/units');

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_non_admin_cannot_access_units(): void
    {
        Role::firstOrCreate(['name' => 'student']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/units')->assertForbidden();
    }
}
