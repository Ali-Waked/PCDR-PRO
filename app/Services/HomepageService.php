<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\DirectoryPartner;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Models\Page;
use App\Models\Program;
use App\Models\Project;
use App\Models\StrategicPillar;
use App\Models\SuccessStory;
use App\Models\WebsiteOrganization;
use App\Models\WebsitePage;
use App\Support\MediaUrl;
use App\Support\ReadingTime;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

final class HomepageService
{
    private const CACHE_SECONDS = 300;

    /** Editorial modules never fall back to another language on public pages. */
    private const EXACT_LOCALE_TYPES = ['article', 'project', 'success_story'];

    /** Public homepage display caps; CMS totals are never affected. */
    private const HOMEPAGE_LIMITS = [
        'news' => ['news' => 5, 'projects' => 5],
        'stories' => 3,
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function sections(string $locale, bool $onlyEnabled = true, bool $includeUnpublished = false): array
    {
        $key = $this->cacheKey($locale, $onlyEnabled, $includeUnpublished);

        return Cache::remember($key, self::CACHE_SECONDS, fn (): array => $this->loadSections(
            $locale,
            $onlyEnabled,
            $includeUnpublished,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function section(string $key, string $locale, bool $includeUnpublished = false): ?array
    {
        $query = HomepageSection::query()
            ->where('key', $key)
            ->with($this->relations());

        if (! $includeUnpublished) {
            $query->published()->where('is_enabled', true);
            $this->applyVisiblePages($query);
        }

        $section = $query->first();

        if ($section === null) {
            return null;
        }

        $sections = new EloquentCollection([$section]);
        $this->preloadResolutions($sections, $locale);

        return $this->serializeSection($section, $locale, $includeUnpublished);
    }

    /**
     * A single section for internal public pages. It honours section and item
     * visibility but does not inherit the homepage page-level flag.
     *
     * @return array<string, mixed>|null
     */
    public function visibleSection(string $key, string $locale): ?array
    {
        $section = HomepageSection::query()
            ->where('key', $key)
            ->published()
            ->where('is_enabled', true)
            ->with($this->relations())
            ->first();

        if ($section === null) {
            return null;
        }

        $this->preloadResolutions(new EloquentCollection([$section]), $locale);

        return $this->serializeSection($section, $locale, false);
    }

    public function flush(): void
    {
        foreach (config('website.locales', ['ar', 'en']) as $locale) {
            foreach ([true, false] as $onlyEnabled) {
                foreach ([true, false] as $includeUnpublished) {
                    Cache::forget($this->cacheKey((string) $locale, $onlyEnabled, $includeUnpublished));
                }
            }
            Cache::forget('public.principles.'.(string) $locale);
        }
    }

    /**
     * @return list<string>
     */
    private function relations(): array
    {
        return [
            'translations',
            'items.translations',
            'items.media.translations',
            'items.strategicPillar.translations',
            'items.children.translations',
            'items.children.media.translations',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadSections(string $locale, bool $onlyEnabled, bool $includeUnpublished): array
    {
        $query = HomepageSection::query()->with($this->relations());

        if ($onlyEnabled) {
            $query->where('is_enabled', true);
        }

        if (! $includeUnpublished) {
            $query->published();
            $this->applyVisiblePages($query);
        }

        /** @var EloquentCollection<int, HomepageSection> $sections */
        $sections = $query
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $this->preloadResolutions($sections, $locale);

        $payload = $sections
            ->map(fn (HomepageSection $section) => $this->serializeSection(
                $section,
                $locale,
                $includeUnpublished,
                true,
            ))
            ->all();

        return $this->applyOrganizationOverrides(
            $this->applyHomepageLimits($this->mergePresentationSections($payload, $locale)),
            $locale,
        );
    }

    /**
     * Restrict public sections to visible predefined pages. Installations
     * without the page registry keep their existing public pages.
     *
     * @param  Builder<HomepageSection>  $query
     */
    private function applyVisiblePages(Builder $query): void
    {
        $allKeys = WebsitePage::query()->pluck('key')->all();

        if ($allKeys === []) {
            return;
        }

        $visibleKeys = WebsitePage::query()->visible()->pluck('key')->all();

        $query->where(static function (Builder $query) use ($allKeys, $visibleKeys): void {
            $query->whereIn('page_key', $visibleKeys)
                ->orWhereNotIn('page_key', $allKeys)
                ->orWhereNull('page_key');
        });
    }

    private function cacheKey(string $locale, bool $onlyEnabled, bool $includeUnpublished): string
    {
        return sprintf(
            'homepage.sections.%s.%s.%s',
            $locale,
            $onlyEnabled ? 'enabled' : 'all',
            $includeUnpublished ? 'all-status' : 'published',
        );
    }

    /** @param EloquentCollection<int, HomepageSection> $sections */
    private function preloadResolutions(EloquentCollection $sections, ?string $locale = null): void
    {
        $items = $sections->pluck('items')->flatten()->filter(
            static fn (HomepageSectionItem $item): bool => ! $item->isInline() && $item->item_id !== null,
        );

        foreach ($items->groupBy('item_type') as $type => $group) {
            $type = (string) $type;
            $modelClass = match ($type) {
                'article' => Article::class,
                'project' => Project::class,
                'success_story' => SuccessStory::class,
                'pillar' => StrategicPillar::class,
                'partner' => DirectoryPartner::class,
                'page' => Page::class,
                default => null,
            };

            if ($modelClass === null) {
                continue;
            }

            $baseRelations = match ($type) {
                'article' => ['cover', 'pillar'],
                'project' => ['featuredImage', 'pillar'],
                'success_story' => ['cover'],
                'partner' => ['logo'],
                default => [],
            };

            $exactLocale = $locale !== null && in_array($type, self::EXACT_LOCALE_TYPES, true);
            $relations = ['translations'];

            if ($exactLocale) {
                $withFilter = static fn (Builder|HasMany $query): Builder|HasMany => $query
                    ->where('locale', $locale);
                $relations = [];

                foreach ($baseRelations as $relation) {
                    $relations[] = $relation;
                    if (in_array($relation, ['cover', 'featuredImage', 'pillar', 'logo'], true)) {
                        $relations[$relation.'.translations'] = $withFilter;
                    }
                }

                $relations['translations'] = $withFilter;
            } else {
                foreach ($baseRelations as $relation) {
                    $relations[] = $relation;
                }
            }

            /** @var class-string<Model> $modelClass */
            $query = $modelClass::query()
                ->published()
                ->whereIn('id', $group->pluck('item_id')->all());

            if ($exactLocale) {
                $query->whereHas(
                    'translations',
                    static fn (Builder $translationQuery): Builder => $translationQuery->where('locale', $locale),
                );
            }

            $records = $query
                ->with($relations)
                ->get()
                ->keyBy('id');

            foreach ($group as $item) {
                $item->useResolved($records->get((int) $item->item_id));
            }
        }
    }

    /**
     * The public prototype renders several required sections inside one
     * component. Merge canonical child sections into those presentation
     * containers in the backend so independent visibility stays server-side.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function mergePresentationSections(array $sections, string $locale): array
    {
        $merges = (array) config('cms_structure.presentation_merges', []);

        if ($merges === []) {
            return $sections;
        }

        $result = $sections;
        $indexes = [];

        foreach ($result as $index => $section) {
            $indexes[(string) ($section['key'] ?? '')] = $index;
        }

        foreach ($merges as $targetKey => $sourceKeys) {
            $sourceSections = [];
            $mergedSourceKeys = [];

            foreach ((array) $sourceKeys as $sourceKey) {
                $sourceIndex = $indexes[(string) $sourceKey] ?? null;
                if ($sourceIndex !== null) {
                    $sourceSections[] = $result[$sourceIndex];
                    $mergedSourceKeys[] = (string) $sourceKey;
                }
            }

            if ($sourceSections === []) {
                continue;
            }

            $targetIndex = $indexes[(string) $targetKey] ?? null;

            if ($targetIndex === null) {
                $target = $this->syntheticSection((string) $targetKey, $sourceSections[0], $locale);
                $result[] = $target;
                $indexes[(string) $targetKey] = array_key_last($result);
                $targetIndex = $indexes[(string) $targetKey];
            }

            /** @var array<string, mixed> $target */
            $target = $result[$targetIndex];
            $tabLabels = is_array($target['tabLabels'] ?? null) ? $target['tabLabels'] : [];

            foreach ($sourceSections as $source) {
                foreach (is_array($source['tabLabels'] ?? null) ? $source['tabLabels'] : [] as $key => $label) {
                    if (! array_key_exists($key, $tabLabels)) {
                        $tabLabels[$key] = $label;
                    }
                }
            }

            foreach ($this->defaultTabLabels((string) $targetKey, $locale) as $key => $label) {
                if (! array_key_exists($key, $tabLabels)
                    && $this->shouldAddDefaultTabLabel((string) $targetKey, (string) $key, $mergedSourceKeys, array_map("strval", (array) $sourceKeys))) {
                    $tabLabels[$key] = $label;
                }
            }

            $items = array_merge(
                is_array($target['items'] ?? null) ? $target['items'] : [],
                ...array_map(static fn (array $source): array => is_array($source['items'] ?? null) ? $source['items'] : [], $sourceSections),
            );

            usort($items, static function (array $first, array $second): int {
                return [(int) ($first['sortOrder'] ?? 0), (int) ($first['id'] ?? 0)]
                    <=> [(int) ($second['sortOrder'] ?? 0), (int) ($second['id'] ?? 0)];
            });

            $target['items'] = $items;
            $target['tabLabels'] = $tabLabels;
            $result[$targetIndex] = $target;
        }

        return $result;
    }

    /**
     * Enforce the public display caps after curated links and authoritative
     * records have been merged. The CMS keeps every published record; only the
     * homepage projection is reduced, so detail pages remain reachable.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function applyHomepageLimits(array $sections): array
    {
        foreach ($sections as &$section) {
            $key = (string) ($section['key'] ?? '');
            $items = is_array($section['items'] ?? null) ? $section['items'] : [];

            if ($key === 'news') {
                foreach (self::HOMEPAGE_LIMITS['news'] as $tab => $limit) {
                    $kept = [];
                    $seen = 0;

                    foreach ($items as $item) {
                        if (($item['tab'] ?? null) !== $tab) {
                            $kept[] = $item;

                            continue;
                        }

                        if ($seen >= $limit) {
                            continue;
                        }

                        $seen++;
                        $kept[] = $item;
                    }

                    $items = $kept;
                }
            } elseif ($key === 'stories') {
                $items = array_slice($items, 0, self::HOMEPAGE_LIMITS['stories']);
            }

            $section['items'] = array_values($items);
        }
        unset($section);

        return $sections;
    }

    /**
     * Vision and mission have one authoritative source: WebsiteOrganization.
     * Inline records remain as layout labels, but their body always follows the
     * shared identity record so the homepage cannot diverge from /about. An
     * empty authoritative field clears the body instead of exposing seeded
     * inline copy as a hidden fallback.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function applyOrganizationOverrides(array $sections, string $locale): array
    {
        $organization = WebsiteOrganization::query()->with('translations')->first();
        $translation = $organization?->translate($locale);
        $bodies = [
            'vision' => filled($translation?->vision) ? (string) $translation->vision : null,
            'mission' => filled($translation?->mission) ? (string) $translation->mission : null,
        ];

        foreach ($sections as &$section) {
            if (! in_array((string) ($section['key'] ?? ''), ['about', 'vision_mission', 'about_identity'], true)) {
                continue;
            }

            foreach ($section['items'] as &$item) {
                $key = (string) ($item['key'] ?? '');
                $field = str_starts_with($key, 'vision') ? 'vision' : (str_starts_with($key, 'mission') ? 'mission' : null);
                if ($field === null) {
                    continue;
                }

                $item['body'] = $bodies[$field];
                if ($bodies[$field] !== null && filled($translation?->{$field.'_title'})) {
                    $item['title'] = (string) $translation->{$field.'_title'};
                }
            }
            unset($item);
        }
        unset($section);

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function syntheticSection(string $key, array $source, string $locale): array
    {
        $registry = (array) config('cms_structure.sections.'.$key, []);

        return [
            'id' => -abs(crc32($key)),
            'key' => $key,
            'type' => $key,
            'status' => 'published',
            'publishedAt' => null,
            'enabled' => true,
            'order' => (int) ($source['order'] ?? 0),
            'eyebrow' => $source['eyebrow'] ?? null,
            'title' => $source['title'] ?? ($registry['label'][$locale] ?? $key),
            'body' => $source['body'] ?? null,
            'ctaLabel' => null,
            'ctaLink' => null,
            'tickerLabel' => null,
            'tabLabels' => $this->defaultTabLabels($key, $locale),
            'videoUrl' => null,
            'videoCaption' => null,
            'items' => [],
        ];
    }

    /** @return array<string, string> */
    private function defaultTabLabels(string $key, string $locale): array
    {
        $arabic = $locale === 'ar';

        return match ($key) {
            'about' => [
                'mission' => $arabic ? 'الرسالة' : 'Mission',
                'objectives' => $arabic ? 'الأهداف' : 'Objectives',
                'vision' => $arabic ? 'الرؤية' : 'Vision',
            ],
            'news' => [
                'news' => $arabic ? 'الأخبار' : 'News',
                'projects' => $arabic ? 'المشاريع' : 'Projects',
            ],
            default => [],
        };
    }

    /**
     * Only add default tab labels when the tab's source section is available.
     * Disabled sections are excluded from the public payload, so a missing source
     * means the tab must not be shown.
     *
     * @param  list<string>  $mergedSourceKeys
     * @param  list<string>  $configuredSourceKeys
     */
    private function shouldAddDefaultTabLabel(string $targetKey, string $tabKey, array $mergedSourceKeys, array $configuredSourceKeys = []): bool
    {
        return match ($targetKey) {
            'news' => $tabKey === 'news' || ($tabKey === 'projects' && in_array('latest_projects', $mergedSourceKeys, true)),
            'about' => match ($tabKey) {
                'vision' => $this->aboutTabAvailable('vision', $mergedSourceKeys, $configuredSourceKeys),
                'objectives' => in_array('objectives', $mergedSourceKeys, true),
                'mission' => $this->aboutTabAvailable('mission', $mergedSourceKeys, $configuredSourceKeys),
                default => true,
            },
            default => true,
        };
    }

    /**
     * @param  list<string>  $mergedSourceKeys
     * @param  list<string>  $configuredSourceKeys
     */
    private function aboutTabAvailable(string $tabKey, array $mergedSourceKeys, array $configuredSourceKeys): bool
    {
        $hasDedicated = in_array($tabKey, $configuredSourceKeys, true);
        if ($hasDedicated && in_array($tabKey, $mergedSourceKeys, true)) {
            return true;
        }

        if ($hasDedicated && HomepageSection::query()->where('key', $tabKey)->exists()) {
            return false; // dedicated section exists but is disabled/missing from payload
        }

        return in_array('vision_mission', $mergedSourceKeys, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSection(
        HomepageSection $section,
        string $locale,
        bool $includeUnpublished,
        bool $homepage = false,
    ): array {
        $status = $section->status instanceof ContentStatus
            ? $section->status->value
            : ContentStatus::valueOf($section->status);

        return [
            'id' => (int) $section->id,
            'key' => $section->key,
            'type' => $section->type,
            'status' => $status,
            'publishedAt' => $section->published_at?->toISOString(),
            'enabled' => (bool) $section->is_enabled,
            'order' => (int) $section->display_order,
            'eyebrow' => $this->translated($section, 'eyebrow', $locale),
            'title' => $this->translated($section, 'title', $locale),
            'body' => $this->translated($section, 'body', $locale),
            'ctaLabel' => $this->translated($section, 'cta_label', $locale),
            'ctaLink' => $this->safeLink($this->translated($section, 'cta_link', $locale), $locale),
            'tickerLabel' => $this->translated($section, 'ticker_label', $locale),
            'tabLabels' => $this->translated($section, 'tab_labels', $locale),
            'videoUrl' => $this->safeLink($this->translated($section, 'video_url', $locale), $locale),
            'videoCaption' => $this->translated($section, 'video_caption', $locale),
            'items' => $this->serializeSectionItems($section, $locale, $includeUnpublished, $homepage),
        ];
    }

    /**
     * Serialize stored curation records, then hydrate authoritative published
     * records that the section owns. No placeholder record is synthesized: if
     * the authoritative module is empty, the public section is empty too.
     *
     * @return list<array<string, mixed>>
     */
    private function serializeSectionItems(
        HomepageSection $section,
        string $locale,
        bool $includeUnpublished,
        bool $homepage,
    ): array {
        $eligible = $section->items
            ->filter(fn (HomepageSectionItem $item): bool => $includeUnpublished || $item->isEligibleNow());

        $editorialType = $this->editorialSectionType($section->key);
        if ($editorialType !== null && ! $includeUnpublished) {
            $eligible = $eligible->filter(
                static fn (HomepageSectionItem $item): bool => ! $item->isInline()
                    && $item->item_type === $editorialType,
            );
        }

        if ($homepage && $section->key === 'stories') {
            $eligible = $eligible->filter(
                static fn (HomepageSectionItem $item): bool => (bool) $item->is_featured,
            );
        }

        $items = $eligible
            ->sortBy(fn (HomepageSectionItem $item): array => [(int) $item->sort_order, (int) $item->id])
            ->map(fn (HomepageSectionItem $item): ?array => $this->serializeItem($item, $locale, $section->key))
            ->filter()
            ->values()
            ->all();

        if ($includeUnpublished) {
            return $items;
        }

        $linked = $section->items
            ->filter(static fn (HomepageSectionItem $item): bool => ! $item->isInline() && $item->item_id !== null);

        if ($editorialType !== null) {
            $linked = $linked->filter(
                static fn (HomepageSectionItem $item): bool => $item->item_type === $editorialType,
            );
        }

        $linked = $linked
            ->map(static fn (HomepageSectionItem $item): string => $item->item_type.':'.$item->item_id)
            ->unique()
            ->values()
            ->all();

        $items = array_values(array_merge(
            $items,
            $this->authoritativeItems($section, $locale, $linked, $homepage),
        ));

        if ($section->key === 'albums') {
            $keys = collect($items)->pluck('key')->filter()->values()->all();
            $galleryItems = collect(app(PhotoGalleryService::class)->homepageItems($locale))
                ->reject(static fn (array $item): bool => in_array((string) ($item['key'] ?? ''), $keys, true))
                ->values()
                ->all();

            $items = collect(array_merge($items, $galleryItems))
                ->map(static fn (array $item, int $index): array => [
                    ...$item,
                    'sortOrder' => $index + 1,
                ])
                ->values()
                ->all();
        }

        return $items;
    }

    private function editorialSectionType(string $sectionKey): ?string
    {
        $source = (string) config('cms_structure.authoritative_sections.'.$sectionKey.'.source', '');

        return in_array($source, self::EXACT_LOCALE_TYPES, true) ? $source : null;
    }

    /**
     * Published records from the CMS module that owns this section. Explicit
     * homepage links may curate ordering, but never create or replace content.
     *
     * @param  list<string>  $linked
     * @return list<array<string, mixed>>
     */
    private function authoritativeItems(HomepageSection $section, string $locale, array $linked, bool $homepage): array
    {
        $sectionKey = (string) $section->key;
        $definition = (array) config('cms_structure.authoritative_sections.'.$sectionKey, []);
        $source = (string) ($definition['source'] ?? '');
        $limit = max(1, (int) ($definition['limit'] ?? 24));

        if ($section->display_limit !== null && (int) $section->display_limit > 0) {
            $limit = (int) $section->display_limit;
        }

        if ($homepage) {
            $limit = $this->homepageAuthoritativeLimit($sectionKey, $limit);
        }

        [$modelClass, $baseRelations, $type] = match ($source) {
            'article' => [Article::class, ['cover', 'pillar'], 'article'],
            'project' => [Project::class, ['featuredImage', 'pillar'], 'project'],
            'success_story' => [SuccessStory::class, ['cover'], 'success_story'],
            'pillar' => [StrategicPillar::class, [], 'pillar'],
            'partner' => [DirectoryPartner::class, ['logo'], 'partner'],
            'program' => [Program::class, [], 'program'],
            default => ['', [], ''],
        };

        if ($modelClass === '') {
            return [];
        }

        $translations = ['translations'];
        foreach ($baseRelations as $relation) {
            $translations[] = $relation.'.translations';
        }

        $query = $modelClass::query()->published();

        $eagerLoad = $translations;

        if (in_array($type, self::EXACT_LOCALE_TYPES, true)) {
            $withFilter = static fn (Builder|HasMany $translationQuery): Builder|HasMany => $translationQuery
                ->where('locale', $locale);
            $whereHasFilter = static fn (Builder $translationQuery): Builder => $translationQuery
                ->where('locale', $locale);

            $eagerLoad = [];
            foreach ($baseRelations as $relation) {
                $eagerLoad[] = $relation;
                $eagerLoad[$relation.'.translations'] = $withFilter;
            }

            $eagerLoad['translations'] = $withFilter;
            $query->whereHas('translations', $whereHasFilter);
        } else {
            $eagerLoad = array_merge($eagerLoad, $baseRelations);
        }

        /** @var class-string<Model> $modelClass */
        $records = $query
            ->with($eagerLoad)
            ->orderBy('display_order')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $items = [];
        $order = 1000;

        foreach ($records as $record) {
            $identity = $type.':'.$record->getKey();
            if (in_array($identity, $linked, true)) {
                continue;
            }

            $items[] = $this->serializeAuthoritativeRecord($record, $type, $locale, $order++);
        }

        return $items;
    }

    private function homepageAuthoritativeLimit(string $sectionKey, int $fallback): int
    {
        return match ($sectionKey) {
            'news', 'latest_projects' => 5,
            'stories' => self::HOMEPAGE_LIMITS['stories'],
            'programs' => $fallback,
            default => $fallback,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAuthoritativeRecord(Model $record, string $type, string $locale, int $order): array
    {
        $title = $this->exactTranslated($record, 'title', $locale)
            ?? $this->exactTranslated($record, 'name', $locale);
        $shortDescription = $type === 'success_story'
            ? $this->exactTranslated($record, 'short_description', $locale)
            : ($this->exactTranslated($record, 'summary', $locale)
                ?? $this->exactTranslated($record, 'excerpt', $locale)
                ?? $this->exactTranslated($record, 'description', $locale));
        $richBody = $type === 'success_story'
            ? $this->exactTranslated($record, 'content', $locale)
            : ($this->exactTranslated($record, 'body', $locale)
                ?? $this->exactTranslated($record, 'description', $locale));
        $shortDescription = is_string($shortDescription) && trim($shortDescription) !== ''
            ? $shortDescription
            : null;
        $excerpt = $shortDescription ?? $this->excerpt($richBody, $locale);
        $media = $record->cover ?? $record->featuredImage ?? $record->logo ?? null;
        $pillar = $record->pillar ?? $record->strategicPillar ?? null;
        $status = $record->getAttribute('workflow_status') ?? $record->getAttribute('status');

        if ($type === 'program') {
            $summary = is_string($shortDescription) ? trim(strip_tags($shortDescription)) : '';
            $summary = preg_replace('/\s+/u', ' ', $summary) ?? $summary;
            if (mb_strlen($summary) > 120) {
                $cut = mb_substr($summary, 0, 120);
                $space = mb_strrpos($cut, ' ');
                $summary = trim($space !== false ? mb_substr($cut, 0, $space) : $cut);
            }

            return [
                'id' => (int) $record->getKey(),
                'key' => $type.'-'.$record->getKey(),
                'type' => $type,
                'sortOrder' => $order,
                'title' => $title,
                'summary' => $summary !== '' ? $summary : null,
                'url' => null,
            ];
        }

        return [
            'id' => (int) $record->getKey(),
            'key' => $type.'-'.$record->getKey(),
            'type' => $type,
            'sortOrder' => $order,
            'slide' => false,
            'title' => $title,
            'label' => $title,
            // Only the detail page renders the full story; the homepage receives
            // a concise excerpt derived from the same CMS content.
            'body' => $type === 'success_story' ? null : RichText::render($richBody, $locale),
            'shortDescription' => $excerpt,
            'excerpt' => $excerpt,
            'display' => null,
            'url' => $this->publicRecordUrl($type, $locale, $record),
            'value' => null,
            'tab' => $this->editorialTab($type) ?? $record->getAttribute('tab'),
            'featured' => (bool) ($record->getAttribute('is_featured') ?? false),
            'motifKey' => null,
            'dateLabel' => $record->event_date?->translatedFormat('j F Y'),
            'ctaLabel' => null,
            'caption' => null,
            'unit' => null,
            'media' => $this->serializeMedia($media instanceof Media ? $media : null, $locale),
            'readingTime' => ReadingTime::minutes($richBody, $locale),
            'publishedAt' => $record->published_at?->toISOString(),
            'status' => $status instanceof ContentStatus ? $status->value : (is_string($status) ? $status : null),
            'strategicGoal' => $pillar === null ? null : [
                'id' => (int) $pillar->getKey(),
                'title' => $this->exactTranslated($pillar, 'title', $locale),
            ],
            'eventDate' => $record->event_date?->toDateString(),
            'published' => true,
        ];
    }

    private function editorialTab(string $type): ?string
    {
        return match ($type) {
            'article' => 'news',
            'project' => 'projects',
            default => null,
        };
    }

    private function excerpt(mixed $html, string $locale, int $words = 28): ?string
    {
        $text = trim(RichText::plainText(is_string($html) ? $html : null, $locale));
        if ($text === '') {
            return null;
        }

        $parts = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($parts) || count($parts) <= $words) {
            return $text;
        }

        return rtrim(implode(' ', array_slice($parts, 0, $words)), '.,;:').'…';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializeItem(HomepageSectionItem $item, string $locale, string $sectionKey): ?array
    {
        $media = $this->serializeMedia($item->media, $locale);
        $isSlide = $sectionKey === 'hero' && $item->isHeroSlide();

        if ($item->isInline()) {
            return [
                'id' => (int) $item->id,
                'key' => $item->item_key ?: 'item-'.$item->id,
                'type' => 'inline',
                'sortOrder' => (int) $item->sort_order,
                'slide' => $isSlide,
                'title' => $this->translated($item, 'title', $locale),
                'label' => $this->translated($item, 'label', $locale),
                'body' => RichText::render($this->translated($item, 'body', $locale), $locale),
                'display' => $this->translated($item, 'display_value', $locale),
                'value' => $item->numeric_value === null ? null : (float) $item->numeric_value,
                'tab' => $item->tab,
                'featured' => (bool) $item->is_featured,
                'motifKey' => $item->motif_key,
                'dateLabel' => $this->translated($item, 'date_label', $locale),
                'ctaLabel' => $this->translated($item, 'cta_label', $locale),
                'caption' => $this->translated($item, 'caption', $locale),
                'unit' => $this->translated($item, 'unit', $locale),
                'media' => $media,
                'readingTime' => ReadingTime::minutes(
                    $this->translated($item, 'body', $locale) ?? $this->translated($item, 'summary', $locale),
                    $locale,
                ),
                'shortDescription' => $this->translated($item, 'summary', $locale),
                'status' => $item->is_published ? 'published' : 'draft',
                'eventDate' => $item->event_date?->toDateString(),
                'albumStatus' => $sectionKey === 'albums' ? $item->album_status : null,
                'strategicGoal' => $item->strategicPillar === null ? null : [
                    'id' => (int) $item->strategicPillar->getKey(),
                    'title' => $this->translated($item->strategicPillar, 'title', $locale),
                ],
                'images' => $sectionKey === 'albums' ? $this->serializeAlbumImages($item, $locale) : [],
                'url' => $sectionKey === 'albums'
                    ? $this->albumUrl($item, $locale)
                    : $this->safeLink($this->translated($item, 'url', $locale), $locale),
                'published' => true,
            ];
        }

        $model = $item->resolve();

        if (! $model) {
            return null;
        }

        $modelValue = fn (string $field): mixed => in_array((string) $item->item_type, self::EXACT_LOCALE_TYPES, true)
            ? $this->exactTranslated($model, $field, $locale)
            : $this->translated($model, $field, $locale);
        $fallbackMedia = $model->cover ?? $model->featuredImage ?? $model->logo ?? null;

        return [
            'id' => (int) $model->id,
            'key' => $item->item_key ?: $item->item_type.'-'.$model->id,
            'type' => $item->item_type,
            'sortOrder' => (int) $item->sort_order,
            'slide' => $isSlide,
            'title' => $modelValue('title') ?? $modelValue('name'),
            'label' => $modelValue('title') ?? $modelValue('name'),
            'body' => RichText::render(
                $modelValue('short_description')
                    ?? $modelValue('summary')
                    ?? $modelValue('description')
                    ?? $modelValue('excerpt'),
                $locale,
            ),
            'display' => null,
            'url' => $this->publicRecordUrl((string) $item->item_type, $locale, $model),
            'value' => null,
            'tab' => $item->tab ?: $this->editorialTab((string) $item->item_type),
            'featured' => (bool) $item->is_featured,
            'motifKey' => $item->motif_key,
            'dateLabel' => $this->translated($item, 'date_label', $locale),
            'ctaLabel' => $this->translated($item, 'cta_label', $locale),
            'caption' => $this->translated($item, 'caption', $locale),
            'unit' => $this->translated($item, 'unit', $locale),
            'media' => $media ?? $this->serializeMedia($fallbackMedia, $locale),
            'readingTime' => ReadingTime::minutes(
                $modelValue('content') ?? $modelValue('body') ?? $modelValue('description'),
                $locale,
            ),
            'shortDescription' => $modelValue('short_description')
                ?? $modelValue('summary')
                ?? $modelValue('excerpt'),
            'excerpt' => $this->excerpt(
                $modelValue('content') ?? $modelValue('body') ?? $modelValue('description'),
                $locale,
            ),
            'publishedAt' => $model->published_at?->toISOString(),
            'status' => $model->workflow_status?->value
                ?? ($model->status instanceof ContentStatus ? $model->status->value : null),
            'strategicGoal' => isset($model->pillar) ? [
                'id' => (int) $model->pillar->getKey(),
                'title' => $this->exactTranslated($model->pillar, 'title', $locale)
                    ?? $this->translated($model->pillar, 'title', $locale),
            ] : null,
            'eventDate' => $model->event_date?->toDateString(),
            'published' => true,
        ];
    }

    private function albumUrl(HomepageSectionItem $item, string $locale): ?string
    {
        $key = (string) $item->item_key;
        if ($key === '') {
            return null;
        }

        return route('public.album.show', ['locale' => $locale, 'album' => $key], false);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function serializeAlbumImages(HomepageSectionItem $album, string $locale): array
    {
        return $album->children
            ->filter(static fn (HomepageSectionItem $child): bool => $child->isEligibleNow())
            ->sortBy(static fn (HomepageSectionItem $child): array => [(int) $child->sort_order, (int) $child->id])
            ->map(fn (HomepageSectionItem $child): array => [
                'id' => (int) $child->id,
                'key' => (string) $child->item_key,
                'title' => $this->translated($child, 'title', $locale) ?? $this->translated($child, 'caption', $locale),
                'caption' => $this->translated($child, 'caption', $locale),
                'sortOrder' => (int) $child->sort_order,
                'media' => $this->serializeMedia($child->media, $locale),
            ])
            ->filter(static fn (array $image): bool => $image['media'] !== null)
            ->values()
            ->all();
    }

    private function publicRecordUrl(string $type, string $locale, ?Model $record = null): ?string
    {
        $detailRoutes = [
            'article' => ['public.news.show', 'news'],
            'project' => ['public.projects.show', 'project'],
            'success_story' => ['public.success-stories.show', 'story'],
        ];

        if (isset($detailRoutes[$type])) {
            if ($record === null) {
                return null;
            }

            $slug = $this->exactTranslated($record, 'slug', $locale);

            return is_string($slug) && $slug !== ''
                ? route($detailRoutes[$type][0], [
                    'locale' => $locale,
                    $detailRoutes[$type][1] => $slug,
                ], false)
                : null;
        }

        $path = match ($type) {
            'pillar' => 'projects',
            'partner' => 'partners',
            default => null,
        };

        return $path === null ? null : $this->safeLink('/'.$locale.'/'.$path, $locale);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializeMedia(?Media $media, string $locale): ?array
    {
        if ($media === null || $media->is_restricted) {
            return null;
        }

        return [
            'id' => (int) $media->id,
            'url' => $this->mediaUrl($media, $locale),
            'alt' => $media->t('alt_text', $locale) ?? '',
            'caption' => $media->t('caption', $locale),
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    private function mediaUrl(Media $media, string $locale): string
    {
        return MediaUrl::for($media, $locale);
    }

    private function translated(Model $model, string $field, string $locale): mixed
    {
        return $model->t($field, $locale);
    }

    private function exactTranslated(Model $model, string $field, string $locale): mixed
    {
        if (! $model->relationLoaded('translations')) {
            return null;
        }

        return $model->getRelation('translations')->firstWhere('locale', $locale)?->getAttribute($field);
    }

    /**
     * Mirror the CMS link rules at serialization time so the public payload
     * never emits a value a browser could normalize into another scheme.
     */
    private function safeLink(mixed $value, string $locale): ?string
    {
        if (! is_string($value) || $value === '' || $value !== trim($value)) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F\s]/', $value) === 1) {
            return null;
        }

        if (str_contains($value, '\\') || stripos($value, '%5c') !== false) {
            return null;
        }

        // Stored CMS links created before the child pages existed used hash
        // fragments. Resolve only the approved set to the new localized routes.
        $legacyFragments = [
            '#about' => 'public.about.vision',
            '#vision' => 'public.about.vision',
            '#objectives' => 'public.about.objectives',
            '#achievements' => 'public.about.achievements',
            '#board' => 'public.about.board',
            '#news' => 'public.media.news',
            '#albums' => 'public.media.albums',
            '#stories' => 'public.media.stories',
            '#contact' => 'public.contact',
        ];

        if (isset($legacyFragments[$value])) {
            return route($legacyFragments[$value], ['locale' => $locale], false);
        }

        // Other fragments are genuine in-page anchors, not primary navigation.
        if (preg_match('/^#[A-Za-z0-9_:-]+$/', $value) === 1) {
            return $value;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return $this->isRemovedPublicPath($value) ? null : $value;
        }

        return preg_match('/^https:\/\/[^\s]+$/i', $value) === 1 ? $value : null;
    }

    private function isRemovedPublicPath(string $value): bool
    {
        $path = (string) (parse_url($value, PHP_URL_PATH) ?: '');
        $path = '/'.ltrim($path, '/');

        if (preg_match('#^/(ar|en)/?$#', $path) === 1) {
            return false;
        }

        $path = preg_replace('#^/(ar|en)(?=/)#', '', $path) ?: '/';

        foreach (['strategic-areas', 'publications', 'transparency', 'partnerships',
            'get-involved', 'pages'] as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
