<?php

namespace Database\Factories;

use App\Models\Semester;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitOffering>
 */
class UnitOfferingFactory extends Factory
{
    protected $model = UnitOffering::class;

    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'semester_id' => Semester::factory(),
            'lecturer_id' => User::factory()->afterCreating(fn (User $u) => $u->assignRole('lecturer')),
            'status' => 'open',
        ];
    }
}
