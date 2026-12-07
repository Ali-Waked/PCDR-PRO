<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundingOpportunityTranslation extends Model
{
    protected $fillable = [
        'funding_opportunity_id',
        'locale',
        'title',
        'slug',
        'summary',
        'description',
        'eligibility',
        'how_to_apply',
    ];

    public function fundingOpportunity(): BelongsTo
    {
        return $this->belongsTo(FundingOpportunity::class);
    }
}
