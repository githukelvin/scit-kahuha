<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Result;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Result>
 */
class ResultFactory extends Factory
{
    protected $model = Result::class;

    public function definition(): array
    {
        $total = $this->faker->randomFloat(2, 0, 100);
        $grade = match (true) {
            $total >= 70 => 'A',
            $total >= 60 => 'B',
            $total >= 50 => 'C',
            $total >= 40 => 'D',
            default => 'F',
        };

        return [
            'enrollment_id' => Enrollment::factory(),
            'total_score' => $total,
            'grade' => $grade,
            'credit_points' => Result::GRADE_POINTS[$grade] * 3,
            'status' => 'published',
            'approved_by' => null,
            'published_at' => now(),
        ];
    }
}
