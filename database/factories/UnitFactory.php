<?php

namespace Database\Factories;

use App\Models\Programme;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        $prefix = $this->faker->randomElement(['SCIT', 'ELEC', 'MATH', 'COMM']);
        $code = $prefix.$this->faker->numberBetween(1000, 4999);

        return [
            'programme_id' => Programme::factory(),
            'code' => $code,
            'name' => $this->faker->randomElement([
                'Introduction to Programming',
                'Data Structures and Algorithms',
                'Database Systems',
                'Computer Networks',
                'Operating Systems',
                'Software Engineering',
                'Web Application Development',
                'Mobile Application Development',
                'Discrete Mathematics',
                'Statistics and Probability',
            ]),
            'credit_hours' => $this->faker->numberBetween(3, 4),
        ];
    }
}
