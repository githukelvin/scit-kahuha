<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'enrollment_id' => Enrollment::factory(),
            'lecturer_id' => User::factory(),
            'subject' => $this->faker->sentence(6),
            'description' => $this->faker->paragraph(4),
            'status' => Complaint::STATUS_OPEN,
            'resolution' => null,
            'resolved_at' => null,
        ];
    }

    public function inReview(): static
    {
        return $this->state(fn () => ['status' => Complaint::STATUS_IN_REVIEW]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'status' => Complaint::STATUS_RESOLVED,
            'resolution' => $this->faker->paragraph(2),
            'resolved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => Complaint::STATUS_REJECTED,
            'resolution' => $this->faker->paragraph(2),
            'resolved_at' => now(),
        ]);
    }
}
