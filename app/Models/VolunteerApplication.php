<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class VolunteerApplication extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_NEW = 'new';

    public const STATUS_REVIEWING = 'reviewing';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_ARCHIVED = 'archived';

    /** @return list<string> */
    public static function statuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_REVIEWING,
            self::STATUS_ACCEPTED,
            self::STATUS_DECLINED,
            self::STATUS_ARCHIVED,
        ];
    }

    protected $fillable = [
        'volunteer_opportunity_id',
        'reference',
        'locale',
        'full_name',
        'email',
        'phone',
        'city',
        'age_group',
        'availability',
        'motivation',
        'consent_at',
        'status',
        'reviewed_by',
        'reviewed_at',
        'internal_note',
    ];

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VolunteerApplication $application): void {
            if (blank($application->reference)) {
                $application->reference = (string) Str::uuid();
            }
            if (blank($application->status)) {
                $application->status = self::STATUS_NEW;
            }
        });
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(VolunteerOpportunity::class, 'volunteer_opportunity_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
