<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Project;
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

    public function informationCenter(string $locale, Request $request, PublicationsService $service): Response
    {
        $this->assertPageVisible('information_center');
        $type = $request->string('type')->toString() ?: null;
        $allowed = Publication::centerTypes();
        if ($type !== null && ! in_array($type, $allowed, true)) {
            $type = null;
        }

        $listing = $service->list($locale, $type, 9);
        $indicators = $service->indicators($locale, null, 8);
        $mapItems = $service->mapLayers($locale, 6);
        $fundingOpportunities = $service->fundingOpportunities($locale, 6);
        $projects = $this->publicProjects($locale);

        return Inertia::render('Public/InformationCenter/Index', [
            'page' => [
                'eyebrow' => $locale === 'ar' ? 'مركز المعرفة الإنسانية' : 'Humanitarian Knowledge Hub',
                'title' => $locale === 'ar'
                    ? 'مركز المعلومات والتنسيق الإنساني وإدارة الأزمات والكوارث'
                    : 'Humanitarian Information, Coordination and Crisis & Disaster Management Center',
                'lead' => $locale === 'ar'
                    ? 'مرجع مؤسسي للمعلومات والتحليل والتوثيق يدعم التنسيق الإنساني، ويقدم تقارير وبيانات وأوراق سياسات موثوقة لصناع القرار والجهات الشريكة.'
                    : 'An institutional reference for information, analysis, and documentation that supports humanitarian coordination and provides trusted reports, data, and policy papers for decision-makers and partners.',
            ],
            'sections' => $this->centerSections($locale),
            'reports' => $listing['items'],
            'reportsMeta' => $listing['meta'],
            'indicators' => $indicators,
            'mapItems' => $mapItems,
            'fundingOpportunities' => $fundingOpportunities,
            'projects' => $projects,
            'filters' => [
                'type' => $type,
                'types' => $this->typeOptions($locale, $allowed),
            ],
            'meta' => $this->pageSeo(
                $locale,
                'information_center',
                $locale === 'ar'
                    ? 'مركز المعلومات والتنسيق الإنساني وإدارة الأزمات والكوارث'
                    : 'Humanitarian Information, Coordination and Crisis & Disaster Management Center',
                $locale === 'ar'
                    ? 'تقارير احتياجات، خرائط تدخلات، قاعدة مشروعات واحتياجات تمويلية، مؤشرات حماية اجتماعية، وأوراق سياسات.'
                    : 'Needs reports, intervention maps, project and funding-needs data, social protection indicators, and policy papers.',
                "{$locale}/information-center",
            ),
        ]);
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
     * @return array<string,string>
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

    /**
     * @return list<array<string,string>>
     */
    private function centerSections(string $locale): array
    {
        $ar = $locale === 'ar';

        return [
            ['key' => 'needs', 'title' => $ar ? 'تقارير الاحتياجات الإنسانية في قطاع غزة' : 'Humanitarian Needs Reports in Gaza', 'description' => $ar ? 'تقارير موثوقة حول الأوضاع والاحتياجات الإنسانية.' : 'Trusted reports on humanitarian conditions and needs.'],
            ['key' => 'maps', 'title' => $ar ? 'خرائط التدخلات والمناطق المتضررة' : 'Intervention and Affected-Areas Maps', 'description' => $ar ? 'عرض مرئي للبيانات الجغرافية المعتمدة للنشر عند توفرها.' : 'Visual view of approved geographic data when available.'],
            ['key' => 'projects-db', 'title' => $ar ? 'قاعدة بيانات المشروعات والاحتياجات التمويلية' : 'Projects and Funding Needs Database', 'description' => $ar ? 'مشروعات منشورة واحتياجات تمويلية معتمدة للعرض العام.' : 'Published projects and funding needs approved for public display.'],
            ['key' => 'recovery', 'title' => $ar ? 'تقارير التعافي المبكر وإعادة الإعمار' : 'Early Recovery and Reconstruction Reports', 'description' => $ar ? 'متابعة جهود التعافي وإعادة الإعمار والأدلة الداعمة.' : 'Tracking recovery and reconstruction efforts and supporting evidence.'],
            ['key' => 'indicators', 'title' => $ar ? 'مؤشرات الحماية الاجتماعية والفئات الأكثر هشاشة' : 'Social Protection & Vulnerable Groups Indicators', 'description' => $ar ? 'مؤشرات منشورة بمصدر وتاريخ تحديث واضح.' : 'Published indicators with clear source and update date.'],
            ['key' => 'policy', 'title' => $ar ? 'أوراق السياسات والتوصيات' : 'Policy Papers & Recommendations', 'description' => $ar ? 'توصيات موجهة لصناع القرار والجهات الدولية.' : 'Recommendations for decision-makers and international actors.'],
        ];
    }

    /**
     * Publicly approved projects for the center's funding-needs/projects view.
     * Only published project records are shown; no internal/sensitive data.
     *
     * @return list<array<string,mixed>>
     */
    private function publicProjects(string $locale): array
    {
        return Project::query()
            ->with(['translations', 'pillar.translations'])
            ->published()
            ->orderByDesc('published_at')
            ->limit(12)
            ->get()
            ->map(function (Project $project) use ($locale): array {
                $t = $project->translate($locale);

                return [
                    'id' => $project->id,
                    'title' => $t?->title,
                    'summary' => $t?->summary,
                    'pillar' => $project->pillar?->translate($locale)?->title,
                    'url' => "/{$locale}/projects/".($t?->slug ?: $project->id),
                    'status' => $project->status?->value,
                ];
            })
            ->filter(fn (array $item): bool => filled($item['title']))
            ->values()
            ->all();
    }

    public function funding(string $locale, Request $request, PublicationsService $service): Response
    {
        $this->assertPageVisible('information_center');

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
                'information_center',
                $ar ? 'فرص التمويل والشراكة' : 'Funding & Partnership Opportunities',
                $ar ? 'فرص تمويل وشراكة معتمدة للنشر العام.' : 'Approved funding and partnership opportunities for public display.',
                "{$locale}/funding-opportunities",
            ),
        ]);
    }

    public function fundingShow(string $locale, string $slug, PublicationsService $service): Response
    {
        $this->assertPageVisible('information_center');

        $record = $service->fundingDetail($locale, $slug);
        abort_unless(is_array($record), 404);

        return Inertia::render('Public/Funding/Show', [
            'record' => $record,
            'meta' => $this->pageSeo(
                $locale,
                'information_center',
                (string) ($record['title'] ?? ''),
                $record['summary'] ?? null,
                "{$locale}/funding-opportunities/{$slug}",
            ),
        ]);
    }
}
