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
use Illuminate\Database\Eloquent\SoftDeletes;

class HumanitarianIndicator extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    protected $fillable = [
        'category',
        'status',
        'published_at',
        'value',
        'unit',
        'period',
        'geographic_scope',
        'source_name',
        'source_url',
        'as_of_date',
        'display_order',
        'is_public',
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
        ];
    }

    public function translationModel(): string
    {
        return HumanitarianIndicatorTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'humanitarian_indicator_id';
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()->where('is_public', true);
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicationsService::clearHomepageCache());
        static::deleted(fn () => PublicationsService::clearHomepageCache());
    }
}
