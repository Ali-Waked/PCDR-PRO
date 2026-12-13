<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ContentSlugRedirect extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'content_type',
        'content_id',
        'locale',
        'path',
        'target_path',
        'status_code',
        'hits',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
        ];
    }
}
