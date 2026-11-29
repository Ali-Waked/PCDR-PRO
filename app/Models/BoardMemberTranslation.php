<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BoardMemberTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardMemberTranslation extends Model
{
    /** @use HasFactory<BoardMemberTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'board_member_id',
        'locale',
        'name',
        'position_label',
        'lead',
        'bio',
        'qualification',
        'current_job',
        'seo_title',
        'seo_description',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(BoardMember::class, 'board_member_id');
    }
}
