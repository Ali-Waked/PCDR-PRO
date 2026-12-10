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

class Publication extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    public const TYPE_HUMANITARIAN_NEED = 'humanitarian_need';

    public const TYPE_NEEDS_ASSESSMENT = 'needs_assessment';

    public const TYPE_RESEARCH = 'research';

    public const TYPE_POLICY_PAPER = 'policy_paper';

    public const TYPE_PERIODIC_REPORT = 'periodic_report';

    public const TYPE_ANNUAL_REPORT = 'annual_report';

    public const TYPE_EARLY_RECOVERY = 'early_recovery';

    public const TYPE_RECONSTRUCTION = 'reconstruction';

    public const TYPE_GENERAL = 'general';

    /** @return list<string> */
    public static function types(): array
    {
        return [
            self::TYPE_HUMANITARIAN_NEED,
            self::TYPE_NEEDS_ASSESSMENT,
            self::TYPE_RESEARCH,
            self::TYPE_POLICY_PAPER,
            self::TYPE_PERIODIC_REPORT,
            self::TYPE_ANNUAL_REPORT,
            self::TYPE_EARLY_RECOVERY,
            self::TYPE_RECONSTRUCTION,
            self::TYPE_GENERAL,
        ];
    }

    /** @return list<string> */
    public static function centerTypes(): array
    {
        return [
            self::TYPE_HUMANITARIAN_NEED,
            self::TYPE_NEEDS_ASSESSMENT,
            self::TYPE_EARLY_RECOVERY,
            self::TYPE_RECONSTRUCTION,
            self::TYPE_POLICY_PAPER,
        ];
    }

    protected $fillable = [
        'type',
        'status',
        'published_at',
        'publication_date',
        'data_source_date',
        'source_name',
        'author_name',
        'geographic_scope',
        'is_featured',
        'is_public',
        'display_order',
        'cover_media_id',
        'file_media_id',
        'created_by',
        'updated_by',
        'reviewed_by',
        'safety_review_status',
        'safety_review_notes',
        'safety_reviewed_at',
        'last_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'publication_date' => 'date',
            'data_source_date' => 'date',
            'last_reviewed_at' => 'datetime',
            'safety_reviewed_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function translationModel(): string
    {
        return PublicationTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'publication_id';
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'file_media_id');
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()->where('is_public', true);
    }

    public function scopeOfType(Builder $query, string|array|null $type): Builder
    {
        if ($type === null || $type === '' || $type === []) {
            return $query;
        }

        return $query->whereIn('type', (array) $type);
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicationsService::clearHomepageCache());
        static::deleted(fn () => PublicationsService::clearHomepageCache());
    }
}
