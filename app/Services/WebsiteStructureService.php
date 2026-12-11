<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\HomepageSection;
use App\Models\WebsitePage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Owns the predefined page/section registry and its presentation state.
 * It never writes to content tables: visibility changes are reversible.
 */
final class WebsiteStructureService
{
    public function __construct(
        private HomepageService $homepage,
        private NavigationService $navigation,
    ) {}

    /** @return array{pages: list<array<string, mixed>>, sections: list<array<string, mixed>>} */
    public function structure(string $locale): array
    {
        $this->ensureRegistrySections();

        $registry = config('cms_structure.sections', []);
        $pageRegistry = config('cms_structure.pages', []);
        $hiddenSectionKeys = $this->hiddenFromContentManagement();
        $allPageKeys = WebsitePage::query()->pluck('key')->all();
        $visiblePageKeys = WebsitePage::query()->visible()->pluck('key')->all();

        $sections = HomepageSection::query()
            ->with(['translations', 'items.media.translations'])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $pages = WebsitePage::query()
            ->with('translations')
            ->whereIn('key', array_keys($pageRegistry))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(function (WebsitePage $page) use ($locale, $pageRegistry, $registry, $sections, $allPageKeys, $visiblePageKeys, $hiddenSectionKeys): array {
                $key = (string) $page->key;

                return [
                    'id' => (int) $page->id,
                    'key' => $key,
                    'path' => $page->path,
                    'name' => $page->t('name', $locale) ?: ($pageRegistry[$key]['label'][$locale] ?? $key),
                    'enabled' => (bool) $page->is_enabled,
                    'order' => (int) $page->display_order,
                    'sections' => $sections
                        ->where('page_key', $key)
                        ->filter(fn (HomepageSection $section): bool => array_key_exists((string) $section->key, $registry))
                        ->reject(fn (HomepageSection $section): bool => in_array((string) $section->key, $hiddenSectionKeys, true))
                        ->values()
                        ->map(fn (HomepageSection $section): array => $this->serializeSection(
                            $section,
                            $locale,
                            $registry,
                            $allPageKeys,
                            $visiblePageKeys,
                        ))
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $sections = $sections
            ->filter(fn (HomepageSection $section): bool => array_key_exists((string) $section->key, $registry))
            ->reject(fn (HomepageSection $section): bool => in_array((string) $section->key, $hiddenSectionKeys, true))
            ->values();

        return [
            'pages' => $pages,
            'sections' => $sections
                ->map(fn (HomepageSection $section): array => $this->serializeSection(
                    $section,
                    $locale,
                    $registry,
                    $allPageKeys,
                    $visiblePageKeys,
                ))
                ->values()
                ->all(),
        ];
    }

    private function ensureRegistrySections(): void
    {
        $legacyVisionMission = HomepageSection::query()->where('key', 'vision_mission')->first();

        foreach ((array) config('cms_structure.sections', []) as $key => $definition) {
            $exists = HomepageSection::query()->where('key', $key)->exists();
            if ($exists) {
                continue;
            }

            $enabled = true;
            if (in_array($key, ['vision', 'mission'], true) && $legacyVisionMission !== null) {
                $enabled = (bool) $legacyVisionMission->is_enabled;
            }

            HomepageSection::query()->create([
                'key' => $key,
                'page_key' => $definition['page'] ?? 'home',
                'type' => $key,
                'status' => 'published',
                'published_at' => now(),
                'is_enabled' => $enabled,
                'display_order' => $definition['order'] ?? 0,
            ]);
        }
    }

    /**
     * Irrelevant/duplicate entries hidden from Content Management UI only.
     * Records and public behavior remain intact.
     *
     * @return list<string>
     */
    private function hiddenFromContentManagement(): array
    {
        return [
            'intro',
            'framework',
            'targets',
            'community',
            'knowledge',
            'cta',
            'program_areas',
            'partners',
            'vision_mission',
            'vision',
            'mission',
            'areas',
        ];
    }

    public function setPageVisibility(WebsitePage $page, bool $enabled): WebsitePage
    {
        $page->update(['is_enabled' => $enabled]);
        $this->flush();

        return $page->refresh();
    }

    public function setSectionVisibility(HomepageSection $section, bool $enabled): HomepageSection
    {
        $section->update(['is_enabled' => $enabled]);
        $this->flush();

        return $section->refresh();
    }

    /** @param list<array{id: int, display_order: int}> $order */
    public function reorderSections(array $order): void
    {
        DB::transaction(function () use ($order): void {
            foreach ($order as $entry) {
                HomepageSection::query()->findOrFail($entry['id'])->update([
                    'display_order' => $entry['display_order'],
                ]);
            }
        });

        $this->flush();
    }

    /**
     * Resolve a registered public page for cards/navigation. Returns null when
     * the page key is unknown. Visibility is the source of truth (WebsitePage).
     *
     * @return array{key:string,label:string,url:string,enabled:bool}|null
     */
    public function publicPage(string $key, string $locale): ?array
    {
        $pageKey = trim($key);
        $registry = config('cms_structure.pages.'.$pageKey);

        if (! is_array($registry)) {
            return null;
        }

        $page = WebsitePage::query()->where('key', $pageKey)->first();
        $enabled = $page === null || (bool) $page->is_enabled;

        $routeName = (string) ($registry['route'] ?? '');
        $url = $routeName !== '' && Route::has($routeName)
            ? route($routeName, ['locale' => $locale])
            : '/'.$locale.(string) ($registry['path'] ?? '/');

        $label = $page?->t('name', $locale) ?: ($registry['label'][$locale] ?? $pageKey);

        return [
            'key' => $pageKey,
            'label' => (string) $label,
            'url' => $url,
            'enabled' => $enabled,
        ];
    }

    private function flush(): void
    {
        $this->homepage->flush();
        $this->navigation->flush();
    }

    /**
     * @param  array<string, mixed>  $registry
     * @param  list<string>  $allPageKeys
     * @param  list<string>  $visiblePageKeys
     * @return array<string, mixed>
     */
    private function serializeSection(
        HomepageSection $section,
        string $locale,
        array $registry,
        array $allPageKeys,
        array $visiblePageKeys,
    ): array {
        $key = (string) $section->key;
        $definition = $registry[$key] ?? [];
        $content = (string) ($definition['content'] ?? 'content');
        $source = (string) ($definition['source'] ?? '');
        $status = $section->status instanceof ContentStatus
            ? $section->status->value
            : (string) $section->status;
        $pageKey = (string) $section->page_key;
        $pageVisible = $allPageKeys === []
            || ! in_array($pageKey, $allPageKeys, true)
            || in_array($pageKey, $visiblePageKeys, true);
        $sectionPublished = $status === ContentStatus::Published->value;

        $counts = [
            'hidden' => 0,
            'scheduled' => 0,
            'expired' => 0,
            'eligible' => 0,
        ];
        $slideCount = 0;
        $eligibleSlideCount = 0;

        foreach ($section->items as $item) {
            $state = $item->scheduleState();
            $counts[$state]++;

            if ($key === 'hero' && $item->isHeroSlide()) {
                $slideCount++;
                if ($state === 'eligible') {
                    $eligibleSlideCount++;
                }
            }
        }

        return [
            'id' => (int) $section->id,
            'key' => $key,
            'pageKey' => $pageKey,
            'name' => ($definition['label'][$locale] ?? $section->t('title', $locale)) ?: $key,
            'content' => $content,
            'source' => $source,
            'enabled' => (bool) $section->is_enabled,
            'status' => $status,
            'published' => $sectionPublished,
            'pageVisible' => $pageVisible,
            'order' => (int) $section->display_order,
            'recordCount' => $section->items->count(),
            'visibleCount' => $sectionPublished && $section->is_enabled && $pageVisible ? $counts['eligible'] : 0,
            'eligibleCount' => $counts['eligible'],
            'hiddenCount' => $counts['hidden'],
            'unpublishedCount' => $counts['hidden'],
            'scheduledCount' => $counts['scheduled'],
            'expiredCount' => $counts['expired'],
            'slideCount' => $slideCount,
            'eligibleSlideCount' => $eligibleSlideCount,
            'manageUrl' => $this->manageUrl($key, $locale),
        ];
    }

    /** Point each section at the CMS module that actually owns its records. */
    private function manageUrl(string $key, string $locale): ?string
    {
        $editable = (array) config('cms_structure.homepage_settings', []);

        $specific = match ($key) {
            'vision', 'mission', 'vision_mission' => route('cms.vision-mission.edit', ['locale' => $locale]),
            'news', 'media_news' => route('cms.news.index', ['locale' => $locale]),
            'latest_projects', 'projects_list' => route('cms.projects.index', ['locale' => $locale]),
            'areas', 'program_areas', 'objectives', 'areas_list' => route('cms.pillars.index', ['locale' => $locale]),
            'stories' => route('cms.success-stories.index', ['locale' => $locale]),
            'albums', 'media_albums' => route('cms.editorial.index', ['locale' => $locale, 'section' => 'albums']),
            'partners_list' => route('cms.partner-directory.index', ['locale' => $locale]),
            'programs' => route('cms.programs.index', ['locale' => $locale]),
            'knowledge_center' => route('cms.publications.index', ['locale' => $locale]),
            'about' => route('cms.vision-mission.edit', ['locale' => $locale]),
            'about_intro', 'about_identity' => route('cms.vision-mission.edit', ['locale' => $locale]),
            'contact_form' => route('cms.settings.index', ['locale' => $locale]),
            'footer' => route('cms.settings.index', ['locale' => $locale]),
            default => null,
        };

        if ($specific !== null) {
            return $specific;
        }

        if (array_key_exists($key, $editable)) {
            return route('cms.content.index', ['locale' => $locale, 'section' => $key]);
        }

        return null;
    }
}
