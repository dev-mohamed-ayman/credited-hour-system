<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => QuestionType::SINGLE_CHOICE,
            'body' => fake()->sentence().'؟',
            'is_active' => true,
        ];
    }

    /**
     * Four options, the first one correct.
     */
    public function withOptions(int $count = 4): static
    {
        return $this->afterCreating(function (Question $question) use ($count) {
            foreach (range(1, $count) as $index) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'body' => 'اختيار '.$index,
                    'is_correct' => $index === 1,
                    'sort_order' => $index,
                ]);
            }
        });
    }
}
