<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\DirectoryPartner;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Models\Project;
use App\Models\StrategicPillar;
use App\Models\WebsiteOrganization;
use App\Support\ReadingTime;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Typed content operations for the predefined CMS sections. Every write is
 * scoped to a section declared in config/cms_structure.php; arbitrary
 * sections and arbitrary content structures are impossible here.
 */
final class SectionContentService
{
    public function __construct(private HomepageService $homepage) {}

    /** @return array<string, mixed> */
    public function definition(string $key): array
    {
        $definition = config('cms_structure.sections.'.$key);

        if (! is_array($definition)) {
            throw new InvalidArgumentException('Unknown predefined CMS section.');
        }

        return $definition;
    }

    /** @return array<string, mixed> */
    public function index(string $key, string $locale): array
    {
        $definition = $this->definition($key);
        $section = $this->section($key);
        $content = (string) ($definition['content'] ?? '');

        $sectionPayload = [
            'key' => $key,
            'name' => $definition['label'][$locale] ?? $key,
            'pageKey' => $definition['page'],
            'content' => $definition['content'],
            'source' => $definition['source'] ?? null,
            'enabled' => (bool) $section->is_enabled,
            'status' => $section->status instanceof ContentStatus ? $section->status->value : (string) $section->status,
            'recordLimit' => $definition['content'] === 'slides' ? 24 : 100,
        ];

        if ($content === 'announcements') {
            $sectionPayload['presentation'] = $this->serializePresentation($section);
        }

        return [
            'section' => $sectionPayload,
            'items' => $section->items
                ->sortBy(fn (HomepageSectionItem $item) => [(int) $item->sort_order, (int) $item->id])
                ->map(fn (HomepageSectionItem $item) => $this->serializeItem($item, $locale))
                ->values()
                ->all(),
            'media' => Media::query()->images()->public()->latest()->limit(200)->get()
                ->map(fn (Media $media) => [
                    'id' => (int) $media->id,
                    'name' => $media->t('caption', $locale) ?: $media->original_name,
                    'url' => $media->url(),
                    'alt' => $media->t('alt_text', $locale) ?? '',
                ])
                ->all(),
            'sources' => $this->sourceOptions((string) ($definition['source'] ?? ''), $locale),
            'goals' => $content === 'stories' ? $this->sourceOptions('pillar', $locale) : [],
            'albumStatuses' => array_values((array) config('cms.album_statuses', [])),
            'organization' => $content === 'organization' ? $this->serializeOrganization($locale) : null,
            'can' => [
                'view' => $this->allowed('homepage.view'),
                'update' => $this->allowed('homepage.update'),
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    public function save(string $key, array $data, ?HomepageSectionItem $item = null): HomepageSectionItem
    {
        $section = $this->section($key);
        $content = (string) ($this->definition($key)['content'] ?? '');

        return DB::transaction(function () use ($section, $content, $data, $item): HomepageSectionItem {
            if ($item !== null) {
                abort_unless($item->homepage_section_id === $section->id, 404);
            }

            $previous = $item !== null ? $item->only([
                'media_id', 'item_type', 'item_id', 'parent_item_id', 'item_key',
                'tab', 'is_featured', 'motif_key', 'event_date', 'album_status',
                'strategic_pillar_id', 'is_published', 'display_start_at', 'display_end_at', 'numeric_value',
            ]) : [];

            $attributes = [
                'media_id' => $this->preserved($data, $previous, 'media_id'),
                'item_type' => $data['item_type'] ?? 'inline',
                'item_id' => $this->preserved($data, $previous, 'item_id'),
                'parent_item_id' => in_array($content, ['stories', 'albums'], true)
                    ? $this->preserved($data, $previous, 'parent_item_id')
                    : null,
                'item_key' => $this->resolveItemKey($content, $section, $data, $previous),
                'tab' => $this->preserved($data, $previous, 'tab'),
                'is_featured' => array_key_exists('is_featured', $data)
                    ? (bool) $data['is_featured']
                    : (bool) ($previous['is_featured'] ?? false),
                'motif_key' => $this->preserved($data, $previous, 'motif_key'),
                'event_date' => $content === 'albums'
                    ? $this->preserved($data, $previous, 'event_date')
                    : null,
                'album_status' => $content === 'albums'
                    ? ($data['album_status'] ?? ($previous['album_status'] ?? 'upcoming'))
                    : null,
                'strategic_pillar_id' => $content === 'stories'
                    ? ($data['strategic_pillar_id'] ?? ($previous['strategic_pillar_id'] ?? null))
                    : null,
                'is_published' => array_key_exists('is_published', $data)
                    ? (bool) $data['is_published']
                    : (bool) ($previous['is_published'] ?? true),
                'display_start_at' => $this->preserved($data, $previous, 'display_start_at'),
                'display_end_at' => $this->preserved($data, $previous, 'display_end_at'),
                'numeric_value' => $this->preserved($data, $previous, 'numeric_value'),
                'url' => $this->preserved($data, $previous, 'url'),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            $item ??= new HomepageSectionItem;
            $item->fill($attributes);
            $section->items()->save($item);

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $values = $data['translations'][$locale] ?? [];
                if (! is_array($values)) {
                    continue;
                }

                $translation = $item->translations()->where('locale', $locale)->first();
                $translationValues = [];

                $sharedUrl = array_key_exists('url', $data)
                    ? ($data['url'] ?: null)
                    : ($item->url ?? $translation?->url);

                foreach ([
                    'label', 'title', 'alt_text', 'body', 'summary', 'display_value',
                    'url', 'date_label', 'cta_label', 'caption', 'unit',
                ] as $field) {
                    $value = array_key_exists($field, $values)
                        ? $values[$field]
                        : $translation?->{$field};

                    $translationValues[$field] = match ($field) {
                        'body' => RichText::cleanForStorage(is_string($value) ? $value : ''),
                        'summary' => is_string($value)
                            ? trim(strip_tags(RichText::render($value)))
                            : $value,
                        'url' => $sharedUrl,
                        default => $value,
                    };
                }

                $item->translations()->updateOrCreate(['locale' => $locale], $translationValues);
            }

            $saved = $item->load(['translations', 'media.translations', 'strategicPillar.translations']);
            $this->homepage->flush();

            return $saved;
        });
    }

    public function delete(string $key, HomepageSectionItem $item): void
    {
        $section = $this->section($key);
        abort_unless($item->homepage_section_id === $section->id, 404);

        DB::transaction(function () use ($item): void {
            $children = HomepageSectionItem::query()->where('parent_item_id', $item->id)->get();

            foreach ($children as $child) {
                $child->translations()->delete();
                $child->delete();
            }

            $item->translations()->delete();
            $item->delete();
        });

        $this->homepage->flush();
    }

    public function toggle(string $key, HomepageSectionItem $item, bool $enabled): void
    {
        $this->assertOwnership($key, $item);
        $item->update(['is_published' => $enabled]);
        $this->homepage->flush();
    }

    /**
     * Attach existing Media Library images to an album as ordered child items.
     * The original media records are never copied, moved or deleted.
     *
     * @param  list<int>  $mediaIds
     * @return list<array<string, mixed>>
     */
    public function attachAlbumImages(string $key, HomepageSectionItem $album, array $mediaIds): array
    {
        $definition = $this->definition($key);
        abort_unless(($definition['content'] ?? '') === 'albums', 422, 'Images can only be attached to an album.');
        $this->assertOwnership($key, $album);
        abort_unless($album->parent_item_id === null, 422, 'Images cannot be nested inside another image.');

        $section = $this->section($key);
        $existing = $section->items
            ->where('parent_item_id', $album->id)
            ->pluck('media_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $nextOrder = (int) ($section->items->where('parent_item_id', $album->id)->max('sort_order') ?? 0);

        $created = [];
        foreach (array_values(array_unique(array_map('intval', $mediaIds))) as $mediaId) {
            if ($mediaId <= 0 || in_array($mediaId, $existing, true)) {
                continue;
            }

            $image = new HomepageSectionItem([
                'homepage_section_id' => $section->id,
                'item_type' => 'inline',
                'media_id' => $mediaId,
                'parent_item_id' => $album->id,
                'item_key' => 'image-'.Str::lower(Str::random(10)),
                'is_published' => true,
                'sort_order' => ++$nextOrder,
            ]);

            $section->items()->save($image);
            $created[] = $image->load(['translations', 'media.translations']);
        }

        $this->homepage->flush();

        return array_map(fn (HomepageSectionItem $item): array => $this->serializeItem($item, app()->getLocale()), $created);
    }

    /** @param list<array{id: int, sort_order: int}> $order */
    public function reorder(string $key, array $order): void
    {
        $section = $this->section($key);
        $ids = array_column($order, 'id');

        abort_unless($section->items()->whereIn('id', $ids)->count() === count($ids), 422, 'Invalid item identifiers.');

        DB::transaction(function () use ($section, $order): void {
            foreach ($order as $entry) {
                $section->items()->whereKey($entry['id'])->update([
                    'sort_order' => $entry['sort_order'],
                ]);
            }
        });

        $this->homepage->flush();
    }

    /** @param array<string, mixed> $data */
    public function saveOrganization(string $key, array $data): WebsiteOrganization
    {
        $definition = $this->definition($key);
        abort_unless(($definition['content'] ?? '') === 'organization', 422, 'This section does not manage shared identity.');

        return DB::transaction(function () use ($data): WebsiteOrganization {
            $organization = WebsiteOrganization::query()->firstOrCreate([]);

            if (array_key_exists('logo_media_id', $data)) {
                $organization->update(['logo_media_id' => $data['logo_media_id'] ?: null]);
            }

            if (array_key_exists('destination_url', $data)) {
                $organization->update(['destination_url' => $data['destination_url'] ?: null]);
            }

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $values = $data['translations'][$locale] ?? [];
                if (! is_array($values)) {
                    continue;
                }

                $organization->translations()->updateOrCreate(['locale' => $locale], [
                    'title' => $values['title'] ?? null,
                    'description' => $values['description'] ?? null,
                    'vision_title' => $values['vision_title'] ?? null,
                    'vision' => $values['vision'] ?? null,
                    'mission_title' => $values['mission_title'] ?? null,
                    'mission' => $values['mission'] ?? null,
                ]);
            }

            $this->homepage->flush();

            return $organization->load(['translations', 'logo.translations']);
        });
    }

    /** @param array<string, mixed> $data */
    public function savePresentation(string $key, array $data): HomepageSection
    {
        $definition = $this->definition($key);
        $content = (string) ($definition['content'] ?? '');
        abort_unless(in_array($content, ['announcements', 'programs'], true), 422, 'This section does not manage presentation labels.');

        $section = $this->section($key);

        DB::transaction(function () use ($section, $data, $content): void {
            if (array_key_exists('display_limit', $data) && $section->isFillable('display_limit')) {
                $section->display_limit = $data['display_limit'] !== null ? (int) $data['display_limit'] : null;
                $section->save();
            }

            foreach (config('website.locales', ['ar', 'en']) as $locale) {
                $values = $data['translations'][$locale] ?? [];
                if (! is_array($values)) {
                    continue;
                }

                $payload = [];
                if ($content === 'announcements') {
                    $payload['ticker_label'] = $values['ticker_label'] ?? null;
                }
                if ($content === 'programs') {
                    if (array_key_exists('eyebrow', $values)) {
                        $payload['eyebrow'] = $values['eyebrow'] !== '' ? $values['eyebrow'] : null;
                    }
                    if (array_key_exists('title', $values)) {
                        $payload['title'] = $values['title'] !== '' ? $values['title'] : null;
                    }
                }

                if ($payload !== []) {
                    $section->translations()->updateOrCreate(['locale' => $locale], $payload);
                }
            }

            $this->homepage->flush();
        });

        return $section->load('translations');
    }

    public function section(string $key): HomepageSection
    {
        $definition = $this->definition($key);

        $section = HomepageSection::query()->where('key', $key)->first();
        if (! $section) {
            $section = HomepageSection::query()->create([
                'key' => $key,
                'page_key' => $definition['page'] ?? 'home',
                'type' => $key,
                'status' => 'published',
                'published_at' => now(),
                'is_enabled' => true,
                'display_order' => $definition['order'] ?? 0,
            ]);
        }

        return $section->loadMissing(['items.translations', 'items.media.translations']);
    }

    private function assertOwnership(string $key, HomepageSectionItem $item): void
    {
        $section = $this->section($key);
        abort_unless($item->homepage_section_id === $section->id, 404);
    }

    /**
     * Keep fields owned by other editors intact when a focused editor does not
     * submit them. An explicit empty value still clears the stored value.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $previous
     */
    private function preserved(array $data, array $previous, string $field): mixed
    {
        if (! array_key_exists($field, $data)) {
            return $previous[$field] ?? null;
        }

        return $data[$field] === '' ? null : $data[$field];
    }

    /**
     * Focused editors do not ask editors to invent identifiers. Hero and
     * ticker rows need one so the registry can classify them; albums need one
     * so their public detail route is stable.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $previous
     */
    private function resolveItemKey(
        string $content,
        HomepageSection $section,
        array $data,
        array $previous,
    ): ?string {
        $key = $this->preserved($data, $previous, 'item_key');

        if (is_string($key) && trim($key) !== '') {
            return $key;
        }

        if (! in_array($content, ['slides', 'announcements', 'albums'], true)) {
            return $key;
        }

        $prefix = match ($content) {
            'slides' => 'hero-',
            'announcements' => 'ticker-',
            default => 'album-',
        };

        do {
            $candidate = $prefix.Str::lower(Str::random(10));
        } while ($section->items()->where('item_key', $candidate)->exists());

        return $candidate;
    }

    /** @return array{translations: array<string, array<string, string|null>>} */
    private function serializePresentation(HomepageSection $section): array
    {
        $translations = [];

        foreach ($section->loadMissing('translations')->translations as $translation) {
            $translations[$translation->locale] = [
                'tickerLabel' => $translation->ticker_label,
            ];
        }

        return ['translations' => $translations];
    }

    /** @return array<string, mixed> */
    private function serializeItem(HomepageSectionItem $item, string $locale): array
    {
        $sharedUrl = $item->url;
        if ($sharedUrl === null || $sharedUrl === '') {
            $sharedUrl = $item->translations
                ->first(fn ($translation) => is_string($translation->url) && trim($translation->url) !== '')
                ?->url;
        }

        $translations = [];
        foreach ($item->translations as $translation) {
            $translations[$translation->locale] = [
                'label' => $translation->label,
                'title' => $translation->title,
                'alt_text' => $translation->alt_text,
                'body' => RichText::render($translation->body, $locale),
                'summary' => $translation->summary,
                'display_value' => $translation->display_value,
                'url' => $sharedUrl ?: $translation->url,
                'date_label' => $translation->date_label,
                'cta_label' => $translation->cta_label,
                'caption' => $translation->caption,
                'unit' => $translation->unit,
            ];
        }

        return [
            'id' => (int) $item->id,
            'url' => $sharedUrl,
            'itemKey' => $item->item_key,
            'itemType' => $item->item_type,
            'itemId' => $item->item_id,
            'parentItemId' => $item->parent_item_id,
            'mediaId' => $item->media_id,
            'mediaUrl' => $item->media?->url(),
            'tab' => $item->tab,
            'featured' => (bool) $item->is_featured,
            'motifKey' => $item->motif_key,
            'eventDate' => $item->event_date?->toDateString(),
            'albumStatus' => $item->album_status,
            'strategicPillarId' => $item->strategic_pillar_id,
            'strategicGoal' => $item->strategicPillar === null ? null : [
                'id' => (int) $item->strategicPillar->getKey(),
                'title' => $item->strategicPillar->t('title', $locale),
            ],
            'readingTime' => ReadingTime::minutes(
                $item->t('body', $locale) ?? $item->t('summary', $locale),
                $locale,
            ),
            'shortDescription' => $item->t('summary', $locale),
            'enabled' => (bool) $item->is_published,
            'scheduleState' => $item->scheduleState(),
            'displayStartAt' => $item->display_start_at?->toISOString(),
            'displayEndAt' => $item->display_end_at?->toISOString(),
            'isSlide' => $item->isHeroSlide(),
            'sortOrder' => (int) $item->sort_order,
            'translations' => $translations,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function sourceOptions(string $source, string $locale): array
    {
        $model = match ($source) {
            'article' => Article::class,
            'project' => Project::class,
            'pillar' => StrategicPillar::class,
            'partner' => DirectoryPartner::class,
            default => null,
        };

        if ($model === null) {
            return [];
        }

        /** @var class-string<Model> $model */
        return $model::query()
            ->with('translations')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(function (Model $record) use ($locale): array {
                $publishedAt = $record->getAttribute('published_at');

                return [
                    'id' => (int) $record->getKey(),
                    'title' => $record->t('title', $locale)
                        ?: $record->t('name', $locale)
                        ?: ('#'.$record->getKey()),
                    'status' => (string) ($record->getAttribute('workflow_status') ?? $record->getAttribute('status') ?? ''),
                    'publishedAt' => $publishedAt !== null && method_exists($publishedAt, 'toISOString')
                        ? $publishedAt->toISOString()
                        : null,
                ];
            })
            ->all();
    }

    /** @return array<string, mixed> */
    private function serializeOrganization(string $locale): array
    {
        $organization = WebsiteOrganization::query()->with(['translations', 'logo.translations'])->first();
        $translation = $organization?->translate($locale);

        return [
            'id' => $organization?->id,
            'destinationUrl' => $organization?->destination_url,
            'logoMediaId' => $organization?->logo_media_id,
            'logoUrl' => $organization?->logo?->url(),
            'translations' => [
                'ar' => $this->organizationTranslation($organization, 'ar'),
                'en' => $this->organizationTranslation($organization, 'en'),
            ],
            'activeTranslation' => $translation === null ? null : [
                'locale' => $translation->locale,
                'title' => $translation->title,
                'description' => $translation->description,
                'vision_title' => $translation->vision_title,
                'vision' => $translation->vision,
                'mission_title' => $translation->mission_title,
                'mission' => $translation->mission,
            ],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function organizationTranslation(?WebsiteOrganization $organization, string $locale): array
    {
        $translation = $organization?->translate($locale);

        return [
            'title' => $translation?->title ?? (string) config('website.name.'.$locale, ''),
            'description' => $translation?->description ?? (string) config('website.description.'.$locale, ''),
            'vision_title' => $translation?->vision_title ?? ($locale === 'ar' ? 'رؤيتنا' : 'Our vision'),
            'vision' => $translation?->vision ?? (string) config('website.vision.'.$locale, ''),
            'mission_title' => $translation?->mission_title ?? ($locale === 'ar' ? 'رسالتنا' : 'Our mission'),
            'mission' => $translation?->mission ?? (string) config('website.mission.'.$locale, ''),
        ];
    }

    private function allowed(string $permission): bool
    {
        $user = auth()->user();

        return $user !== null && app(CmsAccess::class)->allows($user, $permission);
    }
}
