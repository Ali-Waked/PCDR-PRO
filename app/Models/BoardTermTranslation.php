<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BoardTermTranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardTermTranslation extends Model
{
    /** @use HasFactory<BoardTermTranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'board_term_id',
        'locale',
        'title',
        'description',
    ];

    public function term(): BelongsTo
    {
        return $this->belongsTo(BoardTerm::class, 'board_term_id');
    }
}
