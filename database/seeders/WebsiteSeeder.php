<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\NavigationItem;
use App\Models\NavigationMenu;
use App\Models\StrategicPillar;
use App\Services\NavigationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Structural navigation and strategic-goal reference data.
 *
 * Titles are taken from config/website.php, which transcribes the approved
 * strategic plan. English wording is a working translation, not a formally
 * approved translation. No people, partners, projects, results or contact
 * details are invented. Existing administrator-managed values are preserved.
 */
final class WebsiteSeeder extends Seeder
{
    /** @var list<string> */
    private const LOCALES = ['ar', 'en'];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedNavigation();
            $this->seedPillars();
        });

        app(NavigationService::class)->flush();
    }

    private function seedNavigation(): void
    {
        // Existing installations keep their navigation rows and translations;
        // only the structural key changes so old children resolve to the new
        // independent pages rather than aggregate-page fragments.
        $this->migrateLegacyChildLinks();
        $this->reorganizeInformationCenter();
        // NOTE: legacy programs->projects migration intentionally not run.
        // The approved sitemap includes both /programs and /projects.

        $items = [
            [
                'key' => 'home', 'ar' => 'الرئيسية', 'en' => 'Home', 'children' => [],
            ],
            [
                'key' => 'about', 'ar' => 'عن الجمعية', 'en' => 'About',
                'children' => [
                    ['key' => 'about', 'ar' => 'من نحن', 'en' => 'Who We Are'],
                    ['key' => 'about_vision', 'ar' => 'الرؤية والرسالة', 'en' => 'Vision & Mission'],
                    ['key' => 'about_objectives', 'ar' => 'الأهداف الاستراتيجية', 'en' => 'Strategic Objectives'],
                    ['key' => 'about_achievements', 'ar' => 'إنجازاتنا بالأرقام', 'en' => 'Achievements in Numbers'],
                    ['key' => 'about_board', 'ar' => 'مجلس الإدارة', 'en' => 'Board of Directors'],
                ],
            ],
            [
                'key' => 'work_areas', 'ar' => 'مجالات العمل', 'en' => 'Work Areas', 'children' => [],
            ],
            [
                'key' => 'information_center', 'ar' => 'مركز المعلومات الإنساني', 'en' => 'Humanitarian Information Center',
                'children' => [
                    ['key' => 'maps', 'ar' => 'الخرائط والبدائل المكانية', 'en' => 'Maps & Spatial Alternatives'],
                    ['key' => 'reports', 'ar' => 'الدراسات والتقارير', 'en' => 'Studies & Reports'],
                    ['key' => 'projects', 'ar' => 'مشروعاتنا', 'en' => 'Our Projects'],
                    ['key' => 'programs', 'ar' => 'برامجنا', 'en' => 'Our Programs'],
                    ['key' => 'indicators', 'ar' => 'المؤشرات الإنسانية', 'en' => 'Humanitarian Indicators'],
                ],
            ],
            [
                'key' => 'media', 'ar' => 'المركز الإعلامي', 'en' => 'Media Center',
                'children' => [
                    ['key' => 'media_news', 'ar' => 'الأخبار والأنشطة', 'en' => 'News & Activities'],
                    ['key' => 'media_stories', 'ar' => 'قصص النجاح والأثر', 'en' => 'Success Stories & Impact'],
                    ['key' => 'media_albums', 'ar' => 'المكتبة الإعلامية', 'en' => 'Media Library'],
                ],
            ],
            [
                'key' => 'partners', 'ar' => 'الشراكات والتمويل', 'en' => 'Partnerships & Funding', 'children' => [],
            ],
            [
                'key' => 'participate', 'ar' => 'التطوع والمشاركة', 'en' => 'Volunteering & Participation', 'children' => [],
            ],
            [
                'key' => 'contact', 'ar' => 'اتصل بنا', 'en' => 'Contact Us', 'children' => [],
            ],
        ];

        foreach (['primary' => 'Primary menu', 'footer' => 'Footer menu'] as $key => $label) {
            $menu = NavigationMenu::query()->firstOrCreate(['key' => $key], ['label' => $label]);

            foreach ($items as $order => $item) {
                $root = $this->seedMenuItem($menu, null, $item, $order);

                foreach ($item['children'] as $childOrder => $child) {
                    $this->seedMenuItem($menu, $root, $child, $childOrder);
                }
            }
        }

        $this->normalizeProjectLabels();

        // The parent rows remain dropdown labels only for groups that do not have
        // a dedicated landing child link. "About" now includes an explicit
        // "Who we are" child (link_value=about), so we only disable the media
        // aggregate duplicate child.
        $mediaParentIds = NavigationItem::query()
            ->whereNull('parent_id')
            ->where('link_value', 'media')
            ->pluck('id');
        NavigationItem::query()
            ->whereIn('parent_id', $mediaParentIds)
            ->where('link_type', 'internal')
            ->where('link_value', 'media')
            ->update(['is_enabled' => false]);

        // Older seeds exposed retired pages and previously removed public links.
        // Keep their rows for history, but stop presenting them in the public menus.
        NavigationItem::query()
            ->whereHas('menu', fn ($query) => $query->whereIn('key', ['primary', 'footer']))
            ->where('link_type', 'internal')
            ->whereIn('link_value', [
                'pillars', 'news', 'publications', 'transparency', 'partnerships', 'involve',
                'tenders', 'jobs', 'volunteer', 'media_publications',
            ])
            ->update(['is_enabled' => false, 'is_active' => false]);
    }

    private function migrateLegacyChildLinks(): void
    {
        $map = [
            'vision' => 'about_vision',
            'objectives' => 'about_objectives',
            'achievements' => 'about_achievements',
            'board' => 'about_board',
            'news' => 'media_news',
            'albums' => 'media_albums',
            'stories' => 'media_stories',
        ];
        $groupParentIds = NavigationItem::query()
            ->whereNull('parent_id')
            ->whereIn('link_value', ['about', 'media'])
            ->pluck('id');

        foreach ($map as $legacyKey => $newKey) {
            NavigationItem::query()
                ->whereIn('parent_id', $groupParentIds)
                ->where('link_type', 'internal')
                ->where('link_value', $legacyKey)
                ->get()
                ->each(function (NavigationItem $item) use ($newKey): void {
                    $duplicate = NavigationItem::query()
                        ->where('navigation_menu_id', $item->navigation_menu_id)
                        ->where('parent_id', $item->parent_id)
                        ->where('link_type', 'internal')
                        ->where('link_value', $newKey)
                        ->whereKeyNot($item->id)
                        ->exists();

                    $item->update($duplicate
                        ? ['is_enabled' => false]
                        : ['link_value' => $newKey, 'is_enabled' => true]);
                });
        }
    }

    /**
     * Move the four knowledge destinations under the Humanitarian Information
     * Center and drop the Media Center copy of Studies & Reports. The operation
     * is idempotent and preserves administrator-authored labels.
     */
    private function reorganizeInformationCenter(): void
    {
        $desired = ['maps', 'reports', 'projects', 'programs', 'indicators'];

        foreach (['primary', 'footer'] as $menuKey) {
            $menu = NavigationMenu::query()->where('key', $menuKey)->first();

            if ($menu === null) {
                continue;
            }

            $parent = NavigationItem::query()
                ->where('navigation_menu_id', $menu->id)
                ->whereNull('parent_id')
                ->where('link_type', 'internal')
                ->where('link_value', 'information_center')
                ->first();

            if ($parent === null) {
                continue;
            }

            foreach ($desired as $order => $key) {
                $candidates = NavigationItem::query()
                    ->where('navigation_menu_id', $menu->id)
                    ->where('link_type', 'internal')
                    ->where('link_value', $key)
                    ->orderByRaw('CASE WHEN parent_id = ? THEN 0 ELSE 1 END', [$parent->id])
                    ->orderBy('id')
                    ->get();

                if ($candidates->isEmpty()) {
                    continue;
                }

                /** @var NavigationItem $canonical */
                $canonical = $candidates->first();

                $canonical->update([
                    'parent_id' => $parent->id,
                    'is_enabled' => true,
                    'is_active' => true,
                    'sort_order' => $order,
                    'display_order' => $order,
                ]);

                NavigationItem::query()
                    ->whereKeyNot($canonical->getKey())
                    ->whereIn('id', $candidates->skip(1)->pluck('id')->all())
                    ->update(['is_enabled' => false, 'is_active' => false]);
            }
        }

        // Rename only the known legacy maps labels to the approved wording.
        $mapsIds = NavigationItem::query()
            ->where('link_type', 'internal')
            ->where('link_value', 'maps')
            ->pluck('id')
            ->all();

        if ($mapsIds !== []) {
            DB::table('navigation_item_translations')
                ->whereIn('navigation_item_id', $mapsIds)
                ->where('label', 'الخرائط والبيانات المكانية')
                ->update(['label' => 'الخرائط والبدائل المكانية']);
            DB::table('navigation_item_translations')
                ->whereIn('navigation_item_id', $mapsIds)
                ->where('label', 'Maps & Spatial Data')
                ->update(['label' => 'Maps & Spatial Alternatives']);
        }
    }

    /**
     * Retarget the removed top-level Programs link without overwriting an
     * existing Projects item: duplicates are kept as disabled history.
     */
    private function migrateLegacyProgramLink(): void
    {
        NavigationItem::query()
            ->whereHas('menu', fn ($query) => $query->whereIn('key', ['primary', 'footer']))
            ->whereNull('parent_id')
            ->where('link_type', 'internal')
            ->where('link_value', 'programs')
            ->get()
            ->each(function (NavigationItem $item): void {
                $duplicate = NavigationItem::query()
                    ->where('navigation_menu_id', $item->navigation_menu_id)
                    ->whereNull('parent_id')
                    ->where('link_type', 'internal')
                    ->where('link_value', 'projects')
                    ->whereKeyNot($item->id)
                    ->exists();

                $item->update($duplicate
                    ? ['is_enabled' => false, 'is_active' => false]
                    : ['link_value' => 'projects', 'is_enabled' => true, 'is_active' => true]);
            });
    }

    /**
     * Convert only the known legacy labels on rows that now point to Projects;
     * administrator-authored wording is left untouched.
     */
    private function normalizeProjectLabels(): void
    {
        $itemIds = NavigationItem::query()
            ->where('link_type', 'internal')
            ->where('link_value', 'projects')
            ->pluck('id')
            ->all();

        if ($itemIds === []) {
            return;
        }

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $itemIds)
            ->whereIn('label', ['Programs & projects', 'Programs'])
            ->update(['label' => 'Projects']);

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $itemIds)
            ->whereIn('label', ['برامجنا ومشاريعنا', 'البرامج'])
            ->update(['label' => 'المشاريع']);
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedMenuItem(NavigationMenu $menu, ?NavigationItem $parent, array $definition, int $order): NavigationItem
    {
        $record = NavigationItem::query()->firstOrCreate(
            [
                'navigation_menu_id' => $menu->id,
                'parent_id' => $parent?->id,
                'link_type' => 'internal',
                'link_value' => $definition['key'],
            ],
            [
                'is_enabled' => true,
                'is_active' => true,
                'display_order' => $order,
                'sort_order' => $order,
                'location' => $definition['location'] ?? 'primary',
                'style' => $definition['style'] ?? null,
            ],
        );

        foreach (self::LOCALES as $locale) {
            $translation = $record->translations()->firstOrNew(['locale' => $locale]);

            if (filled($translation->label)) {
                continue;
            }

            $translation->forceFill(['label' => $definition[$locale]])->save();
        }

        return $record;
    }

    private function seedPillars(): void
    {
        $objectives = $this->strategicObjectives();

        foreach (config('website.pillars', []) as $order => $definition) {
            $code = (string) $definition['code'];
            $displayOrder = $order + 1;
            $pillar = StrategicPillar::query()->firstOrCreate(
                ['display_order' => $displayOrder],
                [
                    'status' => ContentStatus::Published,
                    'published_at' => now(),
                ],
            );

            foreach (self::LOCALES as $locale) {
                $translation = $pillar->translations()->firstOrNew(['locale' => $locale]);
                $values = [
                    'title' => $definition[$locale],
                    'description' => $objectives[$code][$locale],
                ];

                foreach ($values as $field => $value) {
                    if (filled($translation->getAttribute($field))) {
                        continue;
                    }

                    $translation->setAttribute($field, $value);
                }

                if ($translation->isDirty()) {
                    $translation->save();
                }
            }
        }
    }

    /**
     * Strategic objectives transcribed from the approved plan (chapter two).
     * English values are faithful working translations for the bilingual site.
     *
     * @return array<string, array{ar: string, en: string}>
     */
    private function strategicObjectives(): array
    {
        return [
            '01' => [
                'ar' => 'بناء منظومة استجابة إنسانية سريعة وفعالة ومنظمة للتعامل مع الأزمات والكوارث، وتلبية الاحتياجات الأساسية للأسر المتضررة.',
                'en' => 'Build a fast, effective and organised humanitarian response system for crises and disasters, and meet the basic needs of affected families.',
            ],
            '02' => [
                'ar' => 'تعزيز الأمن الغذائي للأسر الفقيرة والمتضررة وضمان وصول المساعدات الغذائية بصورة عادلة ومنتظمة.',
                'en' => 'Strengthen food security for poor and affected families and ensure fair and regular access to food assistance.',
            ],
            '03' => [
                'ar' => 'الانتقال بالأسر من الاعتماد المستمر على المساعدات إلى تعزيز القدرة على الإنتاج وتحقيق دخل مستدام.',
                'en' => 'Move families from continued dependence on assistance toward productive capacity and sustainable income.',
            ],
            '04' => [
                'ar' => 'تقديم خدمات حماية ورعاية متكاملة للفئات الأكثر هشاشة، وتعزيز التماسك الاجتماعي والقدرة على تجاوز آثار الأزمات.',
                'en' => 'Provide integrated protection and care services for the most vulnerable groups and strengthen social cohesion and the ability to overcome the effects of crises.',
            ],
            '05' => [
                'ar' => 'تحسين الظروف الصحية والبيئية للأسر والمجتمعات المتضررة والحد من المخاطر الصحية الناتجة عن الأزمات والكوارث.',
                'en' => 'Improve the health and environmental conditions of affected families and communities and reduce health risks arising from crises and disasters.',
            ],
            '06' => [
                'ar' => 'الحد من الآثار التعليمية للأزمات وتمكين الأطفال والشباب من اكتساب المهارات والمعارف اللازمة للمستقبل.',
                'en' => 'Reduce the educational effects of crises and enable children and young people to acquire the skills and knowledge needed for the future.',
            ],
            '07' => [
                'ar' => 'المساهمة في تحسين ظروف السكن والتعافي المجتمعي وتعزيز قدرة الأسر المتضررة على استعادة حياتها الطبيعية.',
                'en' => 'Contribute to improving housing conditions and community recovery and strengthen the ability of affected families to restore normal life.',
            ],
            '08' => [
                'ar' => 'بناء قاعدة مجتمعية واسعة تشارك في تحديد الاحتياجات وتنفيذ المشاريع ومراقبة أثرها.',
                'en' => 'Build a broad community base that participates in identifying needs, implementing projects and monitoring their impact.',
            ],
            '09' => [
                'ar' => 'تطوير قدرة الجمعية على الوصول إلى مصادر التمويل وتعزيز حضورها المؤسسي محلياً ودولياً.',
                'en' => "Develop the organisation's ability to access funding sources and strengthen its institutional presence locally and internationally.",
            ],
            '10' => [
                'ar' => 'تعزيز حضور الجمعية وإبراز رسالتها الإنسانية وتوثيق احتياجات المجتمع ونتائج التدخلات وتطوير التواصل مع الجمهور والشركاء.',
                'en' => "Strengthen the organisation's presence, communicate its humanitarian message, document community needs and intervention results, and develop communication with the public and partners.",
            ],
            '11' => [
                'ar' => 'بناء قرارات الجمعية ومشاريعها على معلومات موثوقة واحتياجات فعلية وتعزيز قدرتها على تحليل الأزمات وتحديد التدخلات ذات الأولوية.',
                'en' => "Base the organisation's decisions and projects on reliable information and actual needs and strengthen its ability to analyse crises and identify priority interventions.",
            ],
        ];
    }
}
