<?php

namespace Database\Factories;

use App\Enums\ExamAttemptStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ExamAttempt>
 */
class ExamAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'status' => ExamAttemptStatus::IN_PROGRESS,
        ];
    }
}
