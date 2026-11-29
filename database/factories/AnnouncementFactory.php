<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'audience_label' => 'كل الطلاب',
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'recipients_count' => 0,
        ];
    }
}
