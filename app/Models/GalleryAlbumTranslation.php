<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GalleryAlbumTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryAlbumTranslation extends Model
{
    /** @use HasFactory<GalleryAlbumTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'album_id',
        'locale',
        'title',
        'short_description',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }
}
