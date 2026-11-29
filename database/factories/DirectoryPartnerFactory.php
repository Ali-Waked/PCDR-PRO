<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\DirectoryPartner;
use App\Models\DirectoryPartnerCategory;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DirectoryPartner> */
final class DirectoryPartnerFactory extends Factory
{
    protected $model = DirectoryPartner::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'directory_partner_category_id' => DirectoryPartnerCategory::factory(),
            'logo_media_id' => Media::factory()->publicImage(),
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    public function draft(): self
    {
        return $this->state(fn (): array => [
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function withoutLogo(): self
    {
        return $this->state(fn (): array => [
            'logo_media_id' => null,
        ]);
    }
}
