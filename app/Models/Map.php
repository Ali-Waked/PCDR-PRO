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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Map extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    public const TYPE_INTERVENTION_AREAS = 'intervention_areas';

    public const TYPE_AFFECTED_AREAS = 'affected_areas';

    public const TYPE_COMMUNITY_SERVICES = 'community_services';

    public const TYPE_PROJECT_LOCATIONS = 'project_locations';

    public const TYPE_NEEDS_ASSESSMENTS = 'needs_assessments';

    public const TYPE_EDUCATION_COVERAGE = 'education_coverage';

    public const TYPE_HEALTH_COVERAGE = 'health_coverage';

    public const TYPE_INFRASTRUCTURE_REHABILITATION = 'infrastructure_rehabilitation';

    public const TYPE_GEOGRAPHIC_INDICATORS = 'geographic_indicators';

    public const MODE_INTERACTIVE = 'interactive';

    public const MODE_STATIC = 'static';

    public const MODE_ATTACHMENTS = 'attachments';

    public const VERIFICATION_VERIFIED = 'verified';

    public const VERIFICATION_PROVISIONAL = 'provisional';

    public const VERIFICATION_DEMO = 'demo';

    public const VERIFICATION_UNVERIFIED = 'unverified';

    protected $fillable = [
        'map_type',
        'publication_mode',
        'status',
        'published_at',
        'display_order',
        'source_name',
        'source_url',
        'collection_date',
        'last_updated_date',
        'verification_status',
        'is_demo',
        'is_public',
        'safety_reviewed',
        'static_media_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'collection_date' => 'date',
            'last_updated_date' => 'date',
            'display_order' => 'integer',
            'is_demo' => 'boolean',
            'is_public' => 'boolean',
            'safety_reviewed' => 'boolean',
        ];
    }

    /** @return array<string, array{ar: string, en: string}> */
    public static function types(): array
    {
        return [
            self::TYPE_INTERVENTION_AREAS => ['ar' => 'خرائط التدخلات والمناطق المستهدفة', 'en' => 'Intervention and target areas'],
            self::TYPE_AFFECTED_AREAS => ['ar' => 'خرائط المناطق المتضررة', 'en' => 'Affected areas'],
            self::TYPE_COMMUNITY_SERVICES => ['ar' => 'خرائط الخدمات والمرافق المجتمعية', 'en' => 'Community services and facilities'],
            self::TYPE_PROJECT_LOCATIONS => ['ar' => 'خرائط مواقع المشروعات', 'en' => 'Project locations'],
            self::TYPE_NEEDS_ASSESSMENTS => ['ar' => 'خرائط الاحتياجات والتقييمات', 'en' => 'Needs and assessments'],
            self::TYPE_EDUCATION_COVERAGE => ['ar' => 'خرائط التغطية التعليمية', 'en' => 'Education coverage'],
            self::TYPE_HEALTH_COVERAGE => ['ar' => 'خرائط التغطية الصحية والخدمات', 'en' => 'Health and service coverage'],
            self::TYPE_INFRASTRUCTURE_REHABILITATION => ['ar' => 'خرائط البنية التحتية وإعادة التأهيل', 'en' => 'Infrastructure and rehabilitation'],
            self::TYPE_GEOGRAPHIC_INDICATORS => ['ar' => 'خرائط المؤشرات الجغرافية المجمعة', 'en' => 'Generalized geographic indicators'],
        ];
    }

    /** @return list<string> */
    public static function typeValues(): array
    {
        return array_keys(self::types());
    }

    /** @return array<string, array{ar: string, en: string}> */
    public static function publicationModes(): array
    {
        return [
            self::MODE_INTERACTIVE => ['ar' => 'خريطة تفاعلية (GeoJSON)', 'en' => 'Interactive map (GeoJSON)'],
            self::MODE_STATIC => ['ar' => 'خريطة ثابتة (صورة أو PDF)', 'en' => 'Static map (image or PDF)'],
            self::MODE_ATTACHMENTS => ['ar' => 'خريطة تفاعلية مع مرفقات', 'en' => 'Interactive map with attachments'],
        ];
    }

    /** @return array<string, array{ar: string, en: string}> */
    public static function verificationStatuses(): array
    {
        return [
            self::VERIFICATION_VERIFIED => ['ar' => 'مُتحقَّق منها', 'en' => 'Verified'],
            self::VERIFICATION_PROVISIONAL => ['ar' => 'مؤقتة', 'en' => 'Provisional'],
            self::VERIFICATION_DEMO => ['ar' => 'بيانات تجريبية', 'en' => 'Demo data'],
            self::VERIFICATION_UNVERIFIED => ['ar' => 'غير مُتحقَّق منها', 'en' => 'Not verified'],
        ];
    }

    public function translationModel(): string
    {
        return MapTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'map_id';
    }

    /** @return HasMany<MapLayer, $this> */
    public function layers(): HasMany
    {
        return $this->hasMany(MapLayer::class, 'map_id')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    /** @return HasMany<MapAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(MapAttachment::class, 'map_id')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function staticMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'static_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @param Builder<self> $query */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()
            ->where('is_public', true)
            ->where('safety_reviewed', true);
    }

    public function typeLabel(string $locale): string
    {
        return self::types()[$this->map_type][$locale] ?? (string) $this->map_type;
    }

    public function modeLabel(string $locale): string
    {
        return self::publicationModes()[$this->publication_mode][$locale] ?? (string) $this->publication_mode;
    }

    public function verificationLabel(string $locale): string
    {
        return self::verificationStatuses()[$this->verification_status][$locale] ?? (string) $this->verification_status;
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicationsService::clearHomepageCache());
        static::deleted(fn () => PublicationsService::clearHomepageCache());
    }
}
