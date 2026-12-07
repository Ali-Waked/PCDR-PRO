<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerOpportunityTranslation extends Model
{
    protected $fillable = [
        'volunteer_opportunity_id',
        'locale',
        'title',
        'slug',
        'summary',
        'description',
        'requirements',
    ];

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(VolunteerOpportunity::class, 'volunteer_opportunity_id');
    }
}
