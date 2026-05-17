<?php

namespace Tests\Feature\Database;

use App\Models\Enrollment;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_the_expected_dataset(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(2, Programme::count());
        $this->assertSame(2, Semester::count());
        $this->assertSame(10, Unit::count());
        $this->assertSame(30, Student::count());
        $this->assertSame(10, UnitOffering::count());
        $this->assertSame(150, Enrollment::count());

        // users = 30 students + 3 lecturers + 1 admin + 1 director = 35
        $this->assertSame(35, User::count());

        // Verify named roles exist on the seeded staff
        $this->assertTrue(User::where('email', 'admin@scit.tukenya.ac.ke')->first()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'director@scit.tukenya.ac.ke')->first()->hasRole('director'));
        $this->assertSame(3, User::role('lecturer')->count());
        $this->assertSame(30, User::role('student')->count());

        // Exactly one active semester
        $this->assertSame(1, Semester::active()->count());
    }
}
