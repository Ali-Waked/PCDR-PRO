<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use App\Services\PublicationsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MapLayer extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    public const TYPE_POINTS = 'points';

    public const TYPE_LINES = 'lines';

    public const TYPE_POLYGONS = 'polygons';

    /** @return list<string> */
    public static function types(): array
    {
        return [self::TYPE_POINTS, self::TYPE_LINES, self::TYPE_POLYGONS];
    }

    protected $fillable = [
        'map_id',
        'layer_type',
        'status',
        'published_at',
        'display_order',
        'geojson',
        'legend',
        'source_name',
        'source_url',
        'as_of_date',
        'is_public',
        'safety_reviewed',
        'is_demo',
        'style_color',
        'style_opacity',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'as_of_date' => 'date',
            'display_order' => 'integer',
            'is_public' => 'boolean',
            'safety_reviewed' => 'boolean',
            'is_demo' => 'boolean',
            'style_opacity' => 'integer',
        ];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class, 'map_id');
    }

    public function translationModel(): string
    {
        return MapLayerTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'map_layer_id';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()
            ->where('is_public', true)
            ->whereNotNull('geojson');
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicationsService::clearHomepageCache());
        static::deleted(fn () => PublicationsService::clearHomepageCache());
    }
}
