<?php

namespace Database\Factories;

use App\Enums\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Survey>
 */
class SurveyFactory extends Factory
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
            'title' => 'استبيان '.fake()->word(),
            'is_active' => true,
        ];
    }
}
