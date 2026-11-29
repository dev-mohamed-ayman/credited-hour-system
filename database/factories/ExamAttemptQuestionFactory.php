<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ExamAttemptQuestion>
 */
class ExamAttemptQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sort_order' => 1,
            'snapshot' => ['body' => 'سؤال', 'options' => []],
            'correct_option_id' => 1,
        ];
    }
}
