<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AchievementYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'report_type',
        'status',
        'is_default',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_default' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @return HasMany<AchievementMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(AchievementMetric::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<AchievementMetric, $this> */
    public function visibleMetrics(): HasMany
    {
        return $this->metrics()->where('is_visible', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isTarget(): bool
    {
        return $this->report_type === 'target';
    }
}
