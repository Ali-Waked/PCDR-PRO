<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationTranslation extends Model
{
    protected $fillable = [
        'publication_id',
        'locale',
        'title',
        'slug',
        'summary',
        'body',
        'external_url',
        'file_label',
        'meta_title',
        'meta_description',
    ];

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}
