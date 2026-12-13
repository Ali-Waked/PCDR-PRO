<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Map;
use App\Services\MapsService;
use Inertia\Inertia;
use Inertia\Response;

final class MapsController extends PublicController
{
    public function index(string $locale, MapsService $maps): Response
    {
        $this->assertPageVisible('maps');

        $payload = $maps->index($locale);

        return Inertia::render('Public/Maps/Index', [
            'maps' => $payload,
            'provider' => config('maps'),
            'meta' => $this->pageSeo(
                $locale,
                'maps',
                $locale === 'ar' ? 'الخرائط والبيانات المكانية' : 'Maps and spatial data',
                $locale === 'ar'
                    ? 'خرائط مؤسسية تفاعلية وثابتة تعرض بيانات جغرافية معتمدة للنشر العام دون كشف بيانات حساسة.'
                    : 'Institutional interactive and static maps showing geographic data approved for public release without exposing sensitive data.',
                "{$locale}/maps",
            ),
        ]);
    }

    public function show(string $locale, string $slug, MapsService $maps): Response
    {
        $this->assertPageVisible('maps');

        $map = $maps->findPublic($locale, $slug);

        abort_unless(is_array($map), 404);

        return Inertia::render('Public/Maps/Show', [
            'map' => $map,
            'provider' => config('maps'),
            'mapTypes' => collect(Map::types())
                ->map(fn (array $labels, string $key): array => [
                    'key' => $key,
                    'label' => $labels[$locale] ?? $labels['en'],
                ])
                ->values()
                ->all(),
            'meta' => $this->pageSeo(
                $locale,
                'maps',
                (string) $map['title'],
                (string) ($map['description'] ?? ''),
                "{$locale}/maps/{$slug}",
            ),
        ]);
    }
}
