<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Models\Concerns\HasTranslations;
use Database\Factories\BoardMemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BoardMember extends Model
{
    /** @use HasFactory<BoardMemberFactory> */
    use HasFactory;

    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'board_term_id',
        'slug',
        'position',
        'position_label_ar',
        'position_label_en',
        'photo_media_id',
        'member_since',
        'sort_order',
        'social_links',
        'email',
        'phone',
        'show_contact',
        'consent_obtained',
        'consent_date',
        'consent_note',
        'status',
        'published_at',
        'lead_ar',
        'lead_en',
        'bio_ar',
        'bio_en',
        'qualification_ar',
        'qualification_en',
        'current_job_ar',
        'current_job_en',
        'seo_title_ar',
        'seo_title_en',
        'seo_description_ar',
        'seo_description_en',
        'created_by',
        'updated_by',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'position' => 'member',
        'sort_order' => 0,
        'show_contact' => false,
        'consent_obtained' => false,
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'position' => BoardPosition::class,
            'member_since' => 'integer',
            'sort_order' => 'integer',
            'social_links' => 'array',
            'show_contact' => 'boolean',
            'consent_obtained' => 'boolean',
            'consent_date' => 'date',
            'published_at' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function translationModel(): string
    {
        return BoardMemberTranslation::class;
    }

    public function translationForeignKey(): string
    {
        return 'board_member_id';
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(BoardTerm::class, 'board_term_id');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function isChairman(): Attribute
    {
        return Attribute::get(fn (): bool => $this->position === BoardPosition::chairman);
    }

    /** @param Builder<$this> $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', BoardStatus::published->value);
    }

    /** @param Builder<$this> $query */
    public function scopeForTerm(Builder $query, int $termId): Builder
    {
        return $query->where('board_term_id', $termId);
    }

    /** @param Builder<$this> $query */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
