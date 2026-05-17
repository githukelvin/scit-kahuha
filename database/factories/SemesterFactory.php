<?php

namespace Database\Factories;

use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
{
    protected $model = Semester::class;

    public function definition(): array
    {
        $year = $this->faker->numberBetween(1, 4);
        $sem = $this->faker->numberBetween(1, 2);
        $academicYearStart = 2024 + $this->faker->numberBetween(0, 3);

        return [
            'name' => "Y{$year}S{$sem}",
            'academic_year' => $academicYearStart.'/'.($academicYearStart + 1),
            'start_date' => "{$academicYearStart}-09-01",
            'end_date' => ($academicYearStart + 1).'-01-31',
            'is_active' => false,
        ];
    }

    public function active(): self
    {
        return $this->state(fn () => ['is_active' => true]);
    }
}
