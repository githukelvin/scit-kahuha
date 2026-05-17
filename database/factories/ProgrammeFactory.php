<?php

namespace Database\Factories;

use App\Models\Programme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Programme>
 */
class ProgrammeFactory extends Factory
{
    protected $model = Programme::class;

    public function definition(): array
    {
        $code = $this->faker->unique()->randomElement(['DIT', 'BSCC', 'DBIT', 'BSEE', 'BSCS']);

        return [
            'code' => $code,
            'name' => match ($code) {
                'DIT' => 'Diploma in Information Technology',
                'BSCC' => 'Bachelor of Technology in Computer Science',
                'DBIT' => 'Diploma in Business Information Technology',
                'BSEE' => 'Bachelor of Technology in Electrical Engineering',
                default => 'Bachelor of Technology in Computer Science',
            },
            'type' => str_starts_with($code, 'D') ? 'diploma' : 'btech',
            'duration_semesters' => str_starts_with($code, 'D') ? 6 : 8,
        ];
    }
}
