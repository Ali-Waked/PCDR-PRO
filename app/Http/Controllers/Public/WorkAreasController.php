<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\StrategicPillar;
use Inertia\Inertia;
use Inertia\Response;

final class WorkAreasController extends PublicController
{
    public function index(string $locale): Response
    {
        $this->assertPageVisible('work_areas');

        $items = StrategicPillar::query()
            ->with('translations')
            ->published()
            ->orderBy('display_order')
            ->get()
            ->map(function (StrategicPillar $pillar) use ($locale): array {
                $t = $pillar->translate($locale);

                return [
                    'id' => $pillar->id,
                    'title' => $t?->title,
                    'summary' => $t?->description,
                    'icon' => $pillar->icon,
                ];
            })
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();

        return Inertia::render('Public/WorkAreas/Index', [
            'page' => [
                'eyebrow' => $locale === 'ar' ? 'مجالات التدخل' : 'Areas of Intervention',
                'title' => $locale === 'ar' ? 'مجالات العمل' : 'Work Areas',
                'lead' => $locale === 'ar'
                    ? 'مجالات عمل الجمعية التي توجه استجابتها الإنسانية والتنموية في مواجهة الأزمات والكوارث.'
                    : 'The association’s work areas guiding its humanitarian and development response in crises and disasters.',
            ],
            'items' => $items,
            'meta' => $this->pageSeo(
                $locale,
                'work_areas',
                $locale === 'ar' ? 'مجالات العمل' : 'Work Areas',
                $locale === 'ar' ? 'مجالات عمل الجمعية.' : 'PCDR work areas.',
                "{$locale}/work-areas",
            ),
        ]);
    }
}
