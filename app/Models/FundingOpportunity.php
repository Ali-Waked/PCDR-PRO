<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FundingOpportunity extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    public const CATEGORY_FUNDING = 'funding';

    public const CATEGORY_PARTNERSHIP = 'partnership';

    public const CATEGORY_TENDER = 'tender';

    public const CATEGORY_CAPACITY = 'capacity';

    /** @return list<string> */
    public static function categories(): array
    {
        return [
            self::CATEGORY_FUNDING,
            self::CATEGORY_PARTNERSHIP,
            self::CATEGORY_TENDER,
            self::CATEGORY_CAPACITY,
        ];
    }

    protected $fillable = [
        'category',
        'status',
        'published_at',
        'display_order',
        'reference_code',
        'deadline',
        'geographic_scope',
        'donor_name',
        'amount_label',
        'currency',
        'is_public',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'deadline' => 'date',
            'display_order' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    public function translationModel(): string
    {
        return FundingOpportunityTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'funding_opportunity_id';
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()->where('is_public', true);
    }

    public function isOpen(): bool
    {
        return $this->deadline === null || $this->deadline->isFuture() || $this->deadline->isToday();
    }
}
