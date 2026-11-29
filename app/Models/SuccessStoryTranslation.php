<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuccessStoryTranslation extends Model
{
    protected $fillable = [
        'success_story_id',
        'locale',
        'slug',
        'title',
        'short_description',
        'content',
    ];

    public function story(): BelongsTo
    {
        return $this->belongsTo(SuccessStory::class);
    }
}
