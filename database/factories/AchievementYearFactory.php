<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AchievementYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementYear>
 */
class AchievementYearFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'year' => fake()->unique()->numberBetween(2020, 2090),
            'title_ar' => 'إنجازات عام '.fake()->numberBetween(2020, 2090),
            'title_en' => 'Achievements for '.fake()->numberBetween(2020, 2090),
            'description_ar' => 'وصف تجريبي للإنجازات.',
            'description_en' => 'Sample achievements description.',
            'report_type' => 'achieved',
            'status' => 'published',
            'is_default' => false,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => 'draft',
            'published_at' => null,
            'is_default' => false,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => 'archived',
            'is_default' => false,
        ]);
    }

    public function target(): static
    {
        return $this->state(fn (): array => ['report_type' => 'target']);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published', 'published_at' => now()]);
    }
}
