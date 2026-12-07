<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapLayerTranslation extends Model
{
    protected $fillable = [
        'map_layer_id',
        'locale',
        'title',
        'slug',
        'description',
    ];

    public function mapLayer(): BelongsTo
    {
        return $this->belongsTo(MapLayer::class);
    }
}
