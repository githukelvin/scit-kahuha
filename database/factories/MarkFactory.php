<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Mark;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mark>
 */
class MarkFactory extends Factory
{
    protected $model = Mark::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(array_keys(Mark::ASSESSMENTS));
        $max = Mark::ASSESSMENTS[$type];

        return [
            'enrollment_id' => Enrollment::factory(),
            'assessment_type' => $type,
            'score' => $this->faker->randomFloat(2, 0, $max),
            'max_score' => $max,
            'entered_by' => null,
        ];
    }
}
