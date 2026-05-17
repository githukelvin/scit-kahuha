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

    /** Monotonic counter for guaranteed-unique (name, academic_year) tuples. */
    private static int $counter = 0;

    public function definition(): array
    {
        $i = self::$counter++;
        $year = ($i % 4) + 1;                 // 1..4
        $sem = (intdiv($i, 4) % 2) + 1;       // 1..2
        $academicYearStart = 2024 + (intdiv($i, 8) % 50);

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
