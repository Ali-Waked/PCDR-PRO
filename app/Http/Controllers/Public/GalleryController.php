<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Services\HomepageService;
use App\Services\PhotoGalleryService;
use App\Services\PublicContentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class GalleryController extends PublicController
{
    public function __construct(
        private readonly PhotoGalleryService $gallery,
        private readonly HomepageService $homepage,
    ) {}

    public function index(string $locale, Request $request, PublicContentService $content): Response
    {
        $this->assertPageVisible('media_albums');

        return Inertia::render('Public/Media/Albums', [
            ...$this->gallery->publicIndex($locale, (int) $request->input('per_page', 12), [
                'search' => (string) $request->input('q', ''),
                'category' => (string) $request->input('category', ''),
                'format' => (string) $request->input('format', ''),
            ]),
            'content' => $content->mediaAlbums($locale),
            'meta' => $this->pageSeo(
                $locale,
                'media_albums',
                (string) __('ui.gallery_page_title', [], $locale),
                (string) __('ui.gallery_page_description', [], $locale),
                "{$locale}/media/albums",
            ),
        ]);
    }

    public function show(string $locale, string $album): Response
    {
        $this->assertPageVisible('media_albums');

        $record = $this->gallery->findPublished($album, $locale);
        $relatedAlbums = $this->gallery->homepageItems($locale, 7);

        if ($record === null) {
            $legacySection = $this->homepage->visibleSection('albums', $locale);
            $record = $this->legacyAlbum($album, $locale);
            $relatedAlbums = collect(is_array($legacySection['items'] ?? null) ? $legacySection['items'] : [])
                ->values()
                ->all();
        }

        abort_unless(is_array($record), 404);

        $relatedAlbums = collect($relatedAlbums)
            ->reject(static fn (array $item): bool => (string) ($item['key'] ?? '') === (string) ($record['key'] ?? ''))
            ->take(6)
            ->values()
            ->all();

        $coverId = is_array($record['cover'] ?? null) ? ($record['cover']['id'] ?? null) : ($record['media']['id'] ?? null);
        $cover = $coverId === null ? null : Media::query()->find($coverId);
        $title = (string) ($record['title'] ?? $record['caption'] ?? '');

        return Inertia::render('Public/Album', [
            'album' => $record,
            'relatedAlbums' => $relatedAlbums,
            'meta' => $this->pageSeo(
                $locale,
                'media_albums',
                $title,
                is_string($record['description'] ?? null) ? $record['description'] : null,
                "{$locale}/media/albums/{$album}",
                $cover instanceof Media ? $cover : null,
            ),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function legacyAlbum(string $key, string $locale): ?array
    {
        $legacy = HomepageSectionItem::query()
            ->where('item_key', $key)
            ->whereNull('parent_item_id')
            ->where('is_published', true)
            ->first();

        if ($legacy === null) {
            return null;
        }

        $section = $this->homepage->visibleSection('albums', $locale);
        $record = collect(is_array($section['items'] ?? null) ? $section['items'] : [])
            ->first(static fn (array $item): bool => (string) ($item['key'] ?? '') === $key);

        return is_array($record) ? $record : null;
    }
}
