<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Program;
use Inertia\Inertia;
use Inertia\Response;

final class ProgramsController extends PublicController
{
    public function index(string $locale): Response
    {
        $this->assertPageVisible('programs');

        $items = Program::query()
            ->with(['translations', 'strategicPillar.translations'])
            ->published()
            ->orderBy('display_order')
            ->orderByDesc('published_at')
            ->get()
            ->map(function (Program $program) use ($locale): array {
                $t = $program->translate($locale);

                return [
                    'id' => $program->id,
                    'title' => $t?->title,
                    'summary' => $t?->summary,
                    'pillar' => $program->strategicPillar?->translate($locale)?->title,
                    'url' => null,
                ];
            })
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();

        return Inertia::render('Public/Programs/Index', [
            'page' => [
                'eyebrow' => $locale === 'ar' ? 'عملنا المؤسسي' : 'Our Work',
                'title' => $locale === 'ar' ? 'برامجنا' : 'Our Programs',
                'lead' => $locale === 'ar'
                    ? 'برامج تنفيذية تعكس أولويات الجمعية في الاستجابة الإنسانية والحماية والتعافي والتنمية.'
                    : 'Executive programs reflecting the association’s priorities in humanitarian response, protection, recovery, and development.',
            ],
            'items' => $items,
            'meta' => $this->pageSeo(
                $locale,
                'programs',
                $locale === 'ar' ? 'برامجنا' : 'Our Programs',
                $locale === 'ar' ? 'البرامج التنفيذية للجمعية.' : 'PCDR executive programs.',
                "{$locale}/programs",
            ),
        ]);
    }
}
