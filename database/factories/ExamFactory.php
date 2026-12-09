<?php

namespace Database\Factories;

use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Exam>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'semester' => Semester::FIRST,
            'title' => 'اختبار '.fake()->word(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'duration_minutes' => 30,
            'questions_count' => 5,
            'total_marks' => 10,
            'shuffle_options' => true,
            'max_attempts' => 1,
            'result_visibility' => ExamResultVisibility::IMMEDIATE,
            'show_correct_answers' => false,
            'status' => ExamStatus::PUBLISHED,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ExamStatus::DRAFT]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => ['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    }

    public function ended(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
    }
}
