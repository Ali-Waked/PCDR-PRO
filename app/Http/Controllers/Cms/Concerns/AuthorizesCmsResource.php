<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms\Concerns;

use App\Services\CmsAccess;

trait AuthorizesCmsResource
{
    protected function authorizeCms(string $permission): void
    {
        abort_unless(
            auth()->check() && app(CmsAccess::class)->allows(auth()->user(), $permission),
            403,
        );
    }
}
