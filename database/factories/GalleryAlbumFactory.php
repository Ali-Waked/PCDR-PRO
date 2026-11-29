<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GalleryAlbum;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GalleryAlbum>
 */
class GalleryAlbumFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slug' => 'album-'.Str::lower(Str::random(10)),
            'event_date' => fake()->date(),
            'cover_media_id' => Media::factory()->publicImage(),
            'status' => 'published',
        ];
    }
}
