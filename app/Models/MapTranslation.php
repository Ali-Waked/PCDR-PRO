<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapTranslation extends Model
{
    protected $fillable = [
        'map_id',
        'locale',
        'title',
        'slug',
        'description',
        'caption',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class, 'map_id');
    }
}
