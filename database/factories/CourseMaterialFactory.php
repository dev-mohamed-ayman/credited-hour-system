<?php

namespace Database\Factories;

use App\Enums\MaterialDownloadPolicy;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\CourseMaterial>
 */
class CourseMaterialFactory extends Factory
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
            'title' => fake()->sentence(3),
            'section_title' => 'الأسبوع الأول',
            'file_path' => 'course-materials/'.fake()->uuid().'.pdf',
            'original_name' => 'lecture.pdf',
            'size' => 1024,
            'download_policy' => MaterialDownloadPolicy::INHERIT,
            'is_published' => true,
            'published_at' => now(),
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false, 'published_at' => null]);
    }
}
