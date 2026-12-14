<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Publication;
use App\Services\PublicationsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class KnowledgeCenterController extends PublicController
{
    public function reports(string $locale, Request $request, PublicationsService $service): Response
    {
        $this->assertPageVisible('reports');
        $type = $request->string('type')->toString() ?: null;
        $search = $request->string('q')->toString() ?: null;
        $allowed = Publication::types();
        if ($type !== null && ! in_array($type, $allowed, true)) {
            $type = null;
        }

        $listing = $service->list($locale, $type, 12, $search);
        $counts = $service->typeCounts($locale, $allowed, $search);
        $types = collect($this->typeOptions($locale, $allowed))
            ->map(fn (array $option) => $option + ['count' => $counts[$option['value']] ?? 0])
            ->all();
        $featured = $type === null && $search === null
            ? collect($listing['items'])->first(fn (array $item): bool => ! empty($item['coverUrl']) || ! empty($item['summary']))
            : null;

        return Inertia::render('Public/Reports/Index', [
            'page' => [
                'eyebrow' => $locale === 'ar' ? 'المعرفة والأدلة' : 'Knowledge & Evidence',
                'title' => $locale === 'ar' ? 'الدراسات والتقارير' : 'Studies & Reports',
                'lead' => $locale === 'ar'
                    ? 'تقارير ودراسات وأوراق سياسات منشورة تدعم اتخاذ القرار والاستجابة الإنسانية.'
                    : 'Published reports, studies, and policy papers supporting decision-making and humanitarian response.',
            ],
            'items' => $listing['items'],
            'featured' => $featured,
            'pagination' => $listing['meta'],
            'filters' => [
                'type' => $type,
                'q' => $search,
                'types' => $types,
                'total' => array_sum($counts),
            ],
            'meta' => $this->pageSeo(
                $locale,
                'reports',
                $locale === 'ar' ? 'الدراسات والتقارير' : 'Studies & Reports',
                $locale === 'ar' ? 'تقارير ودراسات وأوراق سياسات منشورة.' : 'Published reports, studies, and policy papers.',
                "{$locale}/reports",
            ),
        ]);
    }

    public function reportShow(string $locale, string $slug, PublicationsService $service): Response
    {
        $this->assertPageVisible('reports');
        $publication = $service->findPublicBySlug($locale, $slug);
        abort_unless($publication !== null, 404);

        $record = $service->detail($locale, $slug);
        abort_unless(is_array($record), 404);

        $related = $service->related($locale, $publication, 3);

        return Inertia::render('Public/Reports/Show', [
            'record' => $record,
            'related' => $related,
            'meta' => $this->pageSeo(
                $locale,
                'reports',
                (string) ($record['title'] ?? ''),
                $record['summary'] ?? null,
                "{$locale}/reports/{$slug}",
            ),
        ]);
    }

    public function indicators(string $locale, PublicationsService $service): Response
    {
        $this->assertPageVisible('indicators');

        $ar = $locale === 'ar';
        $items = $service->indicators($locale, null, 100);

        $groups = [];
        foreach ($items as $item) {
            $category = (string) ($item['category'] ?? '');
            $groups[$category][] = $item;
        }

        $categories = array_map(
            fn (string $key, array $records): array => [
                'key' => $key !== '' ? $key : 'general',
                'label' => $this->indicatorCategoryLabel($key, $locale),
                'items' => $records,
            ],
            array_keys($groups),
            array_values($groups),
        );

        return Inertia::render('Public/Indicators/Index', [
            'page' => [
                'eyebrow' => $ar ? 'المعرفة والبيانات' : 'Knowledge & Data',
                'title' => $ar ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators',
                'lead' => $ar
                    ? 'مؤشرات إنسانية منشورة مع مصدرها وتاريخ آخر تحديث. تُعرض القيم فقط عندما تكون معتمدة للنشر العام، وتُترك الحقول غير المتوفرة فارغة بلا تقدير.'
                    : 'Published humanitarian indicators with their source and last update date. Values are shown only when approved for public release; unavailable fields stay empty without estimation.',
            ],
            'categories' => $categories,
            'total' => count($items),
            'meta' => $this->pageSeo(
                $locale,
                'indicators',
                $ar ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators',
                $ar
                    ? 'مؤشرات إنسانية منشورة مع المصدر وتاريخ آخر تحديث.'
                    : 'Published humanitarian indicators with source and last update date.',
                "{$locale}/indicators",
            ),
        ]);
    }

    private function indicatorCategoryLabel(string $category, string $locale): string
    {
        $ar = $locale === 'ar';
        $labels = [
            'social_protection' => $ar ? 'الحماية الاجتماعية' : 'Social protection',
            'needs' => $ar ? 'الاحتياجات الإنسانية' : 'Humanitarian needs',
            'protection' => $ar ? 'الحماية' : 'Protection',
            'recovery' => $ar ? 'التعافي المبكر' : 'Early recovery',
            'coordination' => $ar ? 'التنسيق الإنساني' : 'Humanitarian coordination',
        ];

        return $labels[$category] ?? ($category !== '' ? $category : ($ar ? 'مؤشرات عامة' : 'General indicators'));
    }

    /**
     * @param  list<string>  $types
     * @return list<array{value:string,label:string}>
     */
    private function typeOptions(string $locale, array $types): array
    {
        $labels = $this->typeLabels($locale);
        $options = [];
        foreach ($types as $type) {
            $options[] = ['value' => $type, 'label' => $labels[$type] ?? $type];
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private function typeLabels(string $locale): array
    {
        $ar = $locale === 'ar';

        return [
            Publication::TYPE_HUMANITARIAN_NEED => $ar ? 'تقارير الاحتياجات الإنسانية' : 'Humanitarian Needs Reports',
            Publication::TYPE_NEEDS_ASSESSMENT => $ar ? 'تقييمات الاحتياجات الإنسانية' : 'Humanitarian Needs Assessments',
            Publication::TYPE_RESEARCH => $ar ? 'دراسات وأبحاث' : 'Research Studies',
            Publication::TYPE_POLICY_PAPER => $ar ? 'أوراق السياسات والتوصيات' : 'Policy Papers & Recommendations',
            Publication::TYPE_PERIODIC_REPORT => $ar ? 'التقارير الدورية' : 'Periodic Reports',
            Publication::TYPE_ANNUAL_REPORT => $ar ? 'التقارير السنوية' : 'Annual Reports',
            Publication::TYPE_EARLY_RECOVERY => $ar ? 'تقارير التعافي المبكر' : 'Early Recovery Reports',
            Publication::TYPE_RECONSTRUCTION => $ar ? 'تقارير إعادة الإعمار' : 'Reconstruction Reports',
            Publication::TYPE_GENERAL => $ar ? 'تقارير عامة' : 'General Reports',
        ];
    }

    public function funding(string $locale, Request $request, PublicationsService $service): Response
    {
        $this->assertPageVisible('partners');

        $ar = $locale === 'ar';
        $items = $service->fundingOpportunities($locale, 30);

        return Inertia::render('Public/Funding/Index', [
            'page' => [
                'eyebrow' => $ar ? 'الشراكات والتمويل' : 'Partnerships & Funding',
                'title' => $ar ? 'فرص التمويل والشراكة' : 'Funding & Partnership Opportunities',
                'lead' => $ar
                    ? 'فرص تمويل وشراكة ومناقصات معتمدة للنشر العام. تُعرض القيم المالية فقط عندما تكون معتمدة، وتخضع جميع الفرص لضوابط الجمعية.'
                    : 'Approved funding, partnership, and tender opportunities for public display. Financial figures are shown only when approved, and all opportunities follow the association’s procedures.',
            ],
            'items' => $items,
            'meta' => $this->pageSeo(
                $locale,
                'partners',
                $ar ? 'فرص التمويل والشراكة' : 'Funding & Partnership Opportunities',
                $ar ? 'فرص تمويل وشراكة معتمدة للنشر العام.' : 'Approved funding and partnership opportunities for public display.',
                "{$locale}/funding-opportunities",
            ),
        ]);
    }

    public function fundingShow(string $locale, string $slug, PublicationsService $service): Response
    {
        $this->assertPageVisible('partners');

        $record = $service->fundingDetail($locale, $slug);
        abort_unless(is_array($record), 404);

        return Inertia::render('Public/Funding/Show', [
            'record' => $record,
            'meta' => $this->pageSeo(
                $locale,
                'partners',
                (string) ($record['title'] ?? ''),
                $record['summary'] ?? null,
                "{$locale}/funding-opportunities/{$slug}",
            ),
        ]);
    }
}
