<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuccessStory>
 */
class SuccessStoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'status' => ContentStatus::Draft,
            'published_at' => null,
            'cover_media_id' => null,
            'is_featured' => false,
            'display_order' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ContentStatus::Published,
            'published_at' => $attributes['published_at'] ?? now()->subDay(),
        ]);
    }
}
