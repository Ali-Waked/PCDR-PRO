<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class BoardCache
{
    public const PUBLIC_INDEX_KEY = 'board.public.index';

    public const PUBLIC_SITEMAP_KEY = 'board.public.sitemap';

    /** @var list<string> */
    private const KEYS = [
        self::PUBLIC_INDEX_KEY,
        self::PUBLIC_SITEMAP_KEY,
        'board.public.terms',
        'board.public.members',
        'board.public.summary',
    ];

    public function __construct(
        private readonly HomepageService $homepage,
        private readonly NavigationService $navigation,
    ) {}

    public function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }

        $this->homepage->flush();
        $this->navigation->flush();
    }
}
