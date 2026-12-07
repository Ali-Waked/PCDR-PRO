<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    protected $fillable = [
        'strategic_pillar_id',
        'cover_media_id',
        'status',
        'published_at',
        'display_order',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'display_order' => 'integer',
            'strategic_pillar_id' => 'integer',
            'cover_media_id' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $needle = '%'.addcslashes($term, '%_\\').'%';

        return $query->whereHas('translations', function (Builder $query) use ($needle): void {
            $query->where('title', 'like', $needle)
                ->orWhere('summary', 'like', $needle);
        });
    }

    public function scopeWorkflowStatus(Builder $query, ContentStatus|string|null $status): Builder
    {
        $value = $status instanceof ContentStatus ? $status->value : $status;

        if ($value === null || ! in_array($value, ContentStatus::values(), true)) {
            return $query;
        }

        return $query->where('status', $value);
    }

    public function translationModel(): string
    {
        return ProgramTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'program_id';
    }

    public function strategicPillar(): BelongsTo
    {
        return $this->belongsTo(StrategicPillar::class);
    }
}
