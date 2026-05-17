<?php

namespace Tests\Feature\Admin;

use App\Models\Semester;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnitOfferingCrudTest extends TestCase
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

    private function lecturer(): User
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        $u->assignRole('lecturer');

        return $u;
    }

    public function test_admin_can_list_unit_offerings(): void
    {
        UnitOffering::factory()->count(2)->create();
        $this->actingAs($this->admin())->get('/admin/unit-offerings')->assertOk();
    }

    public function test_admin_can_create_unit_offering(): void
    {
        $unit = Unit::factory()->create();
        $semester = Semester::factory()->create();
        $lecturer = $this->lecturer();

        $this->actingAs($this->admin())
            ->post('/admin/unit-offerings', [
                'unit_id' => $unit->id,
                'semester_id' => $semester->id,
                'lecturer_id' => $lecturer->id,
                'status' => 'open',
            ])
            ->assertRedirect('/admin/unit-offerings');

        $this->assertDatabaseHas('unit_offerings', [
            'unit_id' => $unit->id,
            'semester_id' => $semester->id,
            'lecturer_id' => $lecturer->id,
        ]);
    }

    public function test_admin_can_update_unit_offering(): void
    {
        $offering = UnitOffering::factory()->create(['status' => 'open']);
        $newLecturer = $this->lecturer();

        $this->actingAs($this->admin())
            ->put("/admin/unit-offerings/{$offering->id}", [
                'unit_id' => $offering->unit_id,
                'semester_id' => $offering->semester_id,
                'lecturer_id' => $newLecturer->id,
                'status' => 'submitted',
            ])
            ->assertRedirect('/admin/unit-offerings');

        $this->assertDatabaseHas('unit_offerings', [
            'id' => $offering->id,
            'lecturer_id' => $newLecturer->id,
            'status' => 'submitted',
        ]);
    }

    public function test_admin_can_delete_unit_offering(): void
    {
        $offering = UnitOffering::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/unit-offerings/{$offering->id}")
            ->assertRedirect('/admin/unit-offerings');

        $this->assertDatabaseMissing('unit_offerings', ['id' => $offering->id]);
    }

    public function test_non_admin_cannot_access_unit_offerings(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/unit-offerings')->assertForbidden();
    }
}
