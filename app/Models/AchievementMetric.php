<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AchievementMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'achievement_year_id',
        'key',
        'label_ar',
        'label_en',
        'value',
        'unit_ar',
        'unit_en',
        'description_ar',
        'description_en',
        'icon',
        'sort_order',
        'is_visible',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<AchievementYear, $this> */
    public function year(): BelongsTo
    {
        return $this->belongsTo(AchievementYear::class, 'achievement_year_id');
    }
}
