<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BoardStatus;
use App\Models\BoardTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoardTerm>
 */
class BoardTermFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $startYear = fake()->unique()->numberBetween(2000, 2090);

        return [
            'start_year' => $startYear,
            'end_year' => $startYear + 3,
            'is_current' => false,
            'description_ar' => 'وصف تجريبي لدورة مجلس إدارة.',
            'description_en' => 'Sample board term description.',
            'status' => BoardStatus::published->value,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function current(): static
    {
        return $this->state(fn (): array => ['is_current' => true]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => BoardStatus::draft->value]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['status' => BoardStatus::archived->value]);
    }
}
