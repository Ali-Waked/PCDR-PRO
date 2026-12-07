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
            ->with(['translations', 'strategicPillar.translations', 'cover.translations'])
            ->published()
            ->orderBy('display_order')
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (Program $program): array => $this->serialize($program, $locale))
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

    public function show(string $locale, string $program): Response
    {
        $this->assertPageVisible('programs');

        $record = Program::query()
            ->with(['translations', 'strategicPillar.translations', 'cover.translations'])
            ->published()
            ->where(function ($query) use ($program, $locale): void {
                $query->whereKey($program)
                    ->orWhereHas('translations', fn ($translationQuery) => $translationQuery
                        ->where('locale', $locale)
                        ->where('slug', $program));
            })
            ->first();

        abort_if($record === null, 404);

        $item = $this->serialize($record, $locale, true);
        abort_if(blank($item['title']), 404);

        return Inertia::render('Public/Programs/Show', [
            'record' => $item,
            'meta' => $this->pageSeo(
                $locale,
                'programs',
                (string) $item['title'],
                $item['summary'] ?: $item['title'],
                "{$locale}/programs/{$program}",
                $record->cover,
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Program $program, string $locale, bool $full = false): array
    {
        $translation = $program->translate($locale);
        $cover = $program->cover;

        return [
            'id' => $program->getKey(),
            'title' => $translation?->title,
            'slug' => $translation?->slug,
            'summary' => $translation?->summary,
            'objectives' => $translation?->objectives,
            'targetGroups' => $translation?->target_groups,
            'activities' => $translation?->activities,
            'expectedResults' => $translation?->expected_results,
            'pillar' => $program->strategicPillar?->translate($locale)?->title,
            'isFeatured' => (bool) $program->is_featured,
            'coverUrl' => $cover?->url(),
            'coverAlt' => $cover?->translate($locale)?->alt_text ?: $translation?->title,
            'url' => filled($translation?->slug)
                ? route('public.programs.show', ['locale' => $locale, 'program' => $translation->slug])
                : null,
            'seo' => $full ? [
                'title' => $translation?->seo_title,
                'description' => $translation?->seo_description,
            ] : null,
        ];
    }
}
