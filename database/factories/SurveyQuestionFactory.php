<?php

namespace Database\Factories;

use App\Enums\SurveyQuestionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\SurveyQuestion>
 */
class SurveyQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => SurveyQuestionType::RATING,
            'body' => fake()->sentence().'؟',
            'is_required' => true,
            'sort_order' => 1,
        ];
    }
}
