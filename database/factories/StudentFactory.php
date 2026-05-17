<?php

namespace Database\Factories;

use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reg_no' => 'SCIE/'.str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT).'P/2020',
            'programme_id' => Programme::factory(),
            'current_semester' => $this->faker->numberBetween(1, 6),
            'year_admitted' => $this->faker->numberBetween(2020, 2025),
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Student $student): void {
            $student->user->assignRole('student');
        });
    }
}
