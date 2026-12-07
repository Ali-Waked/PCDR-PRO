<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HumanitarianIndicatorTranslation extends Model
{
    protected $fillable = [
        'humanitarian_indicator_id',
        'locale',
        'title',
        'summary',
        'methodology_note',
    ];

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(HumanitarianIndicator::class, 'humanitarian_indicator_id');
    }
}
