<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VolunteerOpportunity extends Model
{
    use HasFactory;
    use HasTranslations;
    use Publishable;
    use SoftDeletes;

    protected $fillable = [
        'status',
        'published_at',
        'display_order',
        'location',
        'commitment',
        'deadline',
        'slots',
        'is_remote',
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
            'slots' => 'integer',
            'is_remote' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function translationModel(): string
    {
        return VolunteerOpportunityTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'volunteer_opportunity_id';
    }

    public function applications(): HasMany
    {
        return $this->hasMany(VolunteerApplication::class);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()->where('is_public', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
        });
    }

    public function isOpen(): bool
    {
        return $this->deadline === null || $this->deadline->isFuture() || $this->deadline->isToday();
    }
}
