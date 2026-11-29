<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryAlbumTranslation>
 */
class GalleryAlbumTranslationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'album_id' => GalleryAlbum::factory(),
            'locale' => 'ar',
            'title' => fake()->sentence(3),
            'short_description' => fake()->sentence(8),
        ];
    }
}
