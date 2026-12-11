<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Publication;
use App\Services\PublicationsService;
use App\Services\WebsiteStructureService;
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

    public function informationCenter(string $locale, Request $request, PublicationsService $service, WebsiteStructureService $structure): Response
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

        $ar = $locale === 'ar';
        $reportsPage = $structure->publicPage('reports', $locale);
        $projectsPage = $structure->publicPage('projects', $locale);
        $partnersPage = $structure->publicPage('partners', $locale);
        $infoCenterPage = $structure->publicPage('information_center', $locale);

        $resourceCards = array_values(array_filter([
            ($reportsPage['enabled'] ?? false) ? [
                'key' => 'reports',
                'pageKey' => 'reports',
                'title' => $ar ? 'الدراسات والتقارير' : 'Studies & Reports',
                'body' => $ar ? 'تقارير ودراسات وأوراق سياسات منشورة جاهزة للتحميل.' : 'Published reports, studies, and policy papers ready to download.',
                'count' => (int) ($listing['meta']['total'] ?? count($listing['items'])),
                'href' => $reportsPage['url'],
                'icon' => 'doc',
            ] : null,
            ($reportsPage['enabled'] ?? false) ? [
                'key' => 'publications',
                'pageKey' => 'reports',
                'title' => $ar ? 'المنشورات' : 'Publications',
                'body' => $ar ? 'منشورات ومعارف مؤسسية منشورة ضمن مركز المعرفة.' : 'Published institutional publications within the knowledge center.',
                'count' => (int) ($listing['meta']['total'] ?? count($listing['items'])),
                'href' => $reportsPage['url'],
                'icon' => 'book',
            ] : null,
            [
                'key' => 'indicators',
                'pageKey' => 'information_center',
                'title' => $ar ? 'المؤشرات الإنسانية' : 'Humanitarian Indicators',
                'body' => $ar ? 'مؤشرات منشورة مع المصدر وتاريخ آخر تحديث.' : 'Published indicators with source and last update date.',
                'count' => count($indicators),
                'href' => '#center-indicators',
                'icon' => 'chart',
            ],
            ($infoCenterPage['enabled'] ?? false) ? [
                'key' => 'maps',
                'pageKey' => 'information_center',
                'title' => $ar ? 'الخرائط والبيانات المكانية' : 'Maps & Spatial Data',
                'body' => $ar ? 'خرائط معتمدة للنشر العام دون كشف بيانات حساسة.' : 'Publicly approved maps without exposing sensitive data.',
                'count' => count($mapItems),
                'href' => '#center-maps',
                'icon' => 'map',
            ] : null,
            ($projectsPage['enabled'] ?? false) ? [
                'key' => 'projects',
                'pageKey' => 'projects',
                'title' => $ar ? 'قاعدة المشروعات' : 'Projects Database',
                'body' => $ar ? 'مشروعات منشورة واحتياجات تمويلية معتمدة للعرض.' : 'Published projects and approved funding needs.',
                'count' => count($projects),
                'href' => $projectsPage['url'],
                'icon' => 'folder',
            ] : null,
            ($partnersPage['enabled'] ?? false) ? [
                'key' => 'funding',
                'pageKey' => 'partners',
                'title' => $ar ? 'فرص التمويل والشراكة' : 'Funding & Partnerships',
                'body' => $ar ? 'فرص تمويل وشراكة منشورة للجهات والمانحين.' : 'Published funding and partnership opportunities.',
                'count' => count($fundingOpportunities),
                'href' => $partnersPage['url'],
                'icon' => 'hand',
            ] : null,
        ]));

        $reportsEnabled = (bool) ($reportsPage['enabled'] ?? false);

        return Inertia::render('Public/InformationCenter/Index', [
            'reportsEnabled' => $reportsEnabled,
            'reportsUrl' => $reportsPage['url'] ?? route('public.reports.index', ['locale' => $locale]),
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
            'resourceCards' => $resourceCards,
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
     * @return array<int, array<string, mixed>>
     */
    private function publicProjects(string $locale): array
    {
        $content = app(\App\Services\EditorialContentService::class)->index('projects', $locale);

        return is_array($content['items'] ?? null) ? $content['items'] : [];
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
