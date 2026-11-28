<?php

namespace Database\Factories;

use App\Enums\Student\EnlistmentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StudentEnlistment>
 */
class StudentEnlistmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'status' => EnlistmentStatus::DEFERMENT,
            'military_number_year' => (string) fake()->numberBetween(2000, 2008),
            'military_number_center' => fake()->numerify('###'),
            'military_number_serial' => fake()->numerify('#####'),
            'recruitment_area' => 'منطقة تجنيد الإسكندرية',
        ];
    }

    public function temporaryExemption(): static
    {
        return $this->state(fn () => [
            'status' => EnlistmentStatus::TEMPORARY_EXEMPTION,
            'decision_number' => fake()->numerify('####'),
            'decision_date' => now()->subYear()->toDateString(),
            'exemption_expiry_date' => now()->addYear()->toDateString(),
        ]);
    }
}
