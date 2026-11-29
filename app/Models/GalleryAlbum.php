<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\GalleryAlbumFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryAlbum extends Model
{
    /** @use HasFactory<GalleryAlbumFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'slug',
        'event_date',
        'cover_media_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(GalleryAlbumImage::class, 'album_id')
            ->orderBy('position')
            ->orderBy('id');
    }

    public function translationModel(): string
    {
        return GalleryAlbumTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'album_id';
    }

    /** @param Builder<self> $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
