<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapAttachment extends Model
{
    public const KIND_IMAGE = 'image';

    public const KIND_PDF = 'pdf';

    public const KIND_DOCUMENT = 'document';

    protected $fillable = [
        'map_id',
        'media_id',
        'kind',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class, 'map_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }
}
