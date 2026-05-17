<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_list_users(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')->assertOk();
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/users', [
                'name' => 'New Lecturer',
                'email' => 'new.lecturer@scit.tukenya.ac.ke',
                'role' => 'lecturer',
            ])
            ->assertRedirect('/admin/users');

        $user = User::where('email', 'new.lecturer@scit.tukenya.ac.ke')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('lecturer'));
    }

    public function test_admin_can_update_user(): void
    {
        $target = User::factory()->create(['name' => 'Old Name']);
        $target->assignRole('student');

        $this->actingAs($this->admin())
            ->put("/admin/users/{$target->id}", [
                'name' => 'New Name',
                'email' => $target->email,
                'role' => 'lecturer',
            ])
            ->assertRedirect('/admin/users');

        $target->refresh();
        $this->assertSame('New Name', $target->name);
        $this->assertTrue($target->hasRole('lecturer'));
        $this->assertFalse($target->hasRole('student'));
    }

    public function test_admin_can_delete_user(): void
    {
        $target = User::factory()->create();
        $target->assignRole('student');

        $this->actingAs($this->admin())
            ->delete("/admin/users/{$target->id}")
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_non_admin_cannot_access_users(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }
}
