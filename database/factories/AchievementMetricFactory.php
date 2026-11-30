<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AchievementMetric;
use App\Models\AchievementYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementMetric>
 */
class AchievementMetricFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'achievement_year_id' => AchievementYear::factory(),
            'key' => 'metric-'.fake()->unique()->numberBetween(1, 999999),
            'label_ar' => 'مؤشر تجريبي',
            'label_en' => 'Sample metric',
            'value' => fake()->numberBetween(1, 1000),
            'unit_ar' => null,
            'unit_en' => null,
            'description_ar' => null,
            'description_en' => null,
            'icon' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['is_visible' => false]);
    }
}
