<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\CourseMaterialView>
 */
class CourseMaterialViewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_viewed_at' => now(),
            'last_viewed_at' => now(),
            'views_count' => 1,
        ];
    }
}
