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

    public const CATEGORY_COMMUNITY_SUPPORT = 'community_support';

    public const CATEGORY_EDUCATION = 'education';

    public const CATEGORY_HEALTH = 'health';

    public const CATEGORY_FOOD_SECURITY = 'food_security';

    public const CATEGORY_INFRASTRUCTURE = 'infrastructure';

    public const CATEGORY_VOLUNTEER = 'volunteer';

    public const CATEGORY_EVENTS = 'events';

    public const FORMAT_PHOTO = 'photo';

    public const FORMAT_VIDEO = 'video';

    public const FORMAT_INFOGRAPHIC = 'infographic';

    public const FORMAT_DOCUMENT = 'document';

    protected $fillable = [
        'slug',
        'category',
        'media_format',
        'event_date',
        'cover_media_id',
        'status',
        'display_order',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'display_order' => 'integer',
            'is_demo' => 'boolean',
        ];
    }

    /** @return array<string, array{ar: string, en: string}> */
    public static function categories(): array
    {
        return [
            self::CATEGORY_COMMUNITY_SUPPORT => ['ar' => 'الدعم المجتمعي', 'en' => 'Community support'],
            self::CATEGORY_EDUCATION => ['ar' => 'التعليم', 'en' => 'Education'],
            self::CATEGORY_HEALTH => ['ar' => 'الصحة', 'en' => 'Health'],
            self::CATEGORY_FOOD_SECURITY => ['ar' => 'الأمن الغذائي', 'en' => 'Food security'],
            self::CATEGORY_INFRASTRUCTURE => ['ar' => 'البنية التحتية', 'en' => 'Infrastructure'],
            self::CATEGORY_VOLUNTEER => ['ar' => 'التطوع والمشاركة', 'en' => 'Volunteering & participation'],
            self::CATEGORY_EVENTS => ['ar' => 'الفعاليات والأنشطة', 'en' => 'Events & activities'],
        ];
    }

    /** @return list<string> */
    public static function categoryValues(): array
    {
        return array_keys(self::categories());
    }

    /** @return array<string, array{ar: string, en: string}> */
    public static function formats(): array
    {
        return [
            self::FORMAT_PHOTO => ['ar' => 'صور فوتوغرافية', 'en' => 'Photographs'],
            self::FORMAT_VIDEO => ['ar' => 'فيديو', 'en' => 'Video'],
            self::FORMAT_INFOGRAPHIC => ['ar' => 'إنفوجرافيك', 'en' => 'Infographic'],
            self::FORMAT_DOCUMENT => ['ar' => 'مستندات', 'en' => 'Documents'],
        ];
    }

    /** @return list<string> */
    public static function formatValues(): array
    {
        return array_keys(self::formats());
    }

    public function categoryLabel(string $locale): string
    {
        return self::categories()[$this->category][$locale] ?? (string) $this->category;
    }

    public function formatLabel(string $locale): string
    {
        return self::formats()[$this->media_format][$locale] ?? (string) $this->media_format;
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
