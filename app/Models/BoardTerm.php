<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BoardStatus;
use App\Models\Concerns\HasTranslations;
use Database\Factories\BoardTermFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BoardTerm extends Model
{
    /** @use HasFactory<BoardTermFactory> */
    use HasFactory;

    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'start_year',
        'end_year',
        'is_current',
        'description_ar',
        'description_en',
        'status',
        'sort_order',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_current' => false,
        'status' => 'draft',
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
            'is_current' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function translationModel(): string
    {
        return BoardTermTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'board_term_id';
    }

    /** @return HasMany<BoardMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(BoardMember::class);
    }

    /** @param Builder<$this> $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', BoardStatus::published->value);
    }

    /** @param Builder<$this> $query */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** @return Collection<int, BoardMember> */
    public function orderedMembers(): Collection
    {
        return $this->members()->with(['translations', 'photo'])->ordered()->get();
    }
}
