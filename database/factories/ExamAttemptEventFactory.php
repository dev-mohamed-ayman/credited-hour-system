<?php

namespace Database\Factories;

use App\Enums\ExamViolationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ExamAttemptEvent>
 */
class ExamAttemptEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ExamViolationType::TAB_HIDDEN,
            'counted' => true,
        ];
    }
}
