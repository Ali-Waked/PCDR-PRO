<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumImage;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryAlbumImage>
 */
class GalleryAlbumImageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'album_id' => GalleryAlbum::factory(),
            'media_id' => Media::factory()->publicImage(),
            'position' => 1,
        ];
    }
}
