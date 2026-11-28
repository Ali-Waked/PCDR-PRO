<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Services\HomepageService;
use Inertia\Inertia;
use Inertia\Response;

final class AlbumController extends PublicController
{
    public function __construct(private readonly HomepageService $homepage) {}

    public function __invoke(string $locale, HomepageSectionItem $album): Response
    {
        $this->assertPageVisible('media_albums');

        $section = $this->homepage->visibleSection('albums', $locale);
        $record = collect(is_array($section['items'] ?? null) ? $section['items'] : [])
            ->first(static fn (array $item): bool => (string) ($item['key'] ?? '') === (string) $album->item_key);

        abort_unless(is_array($record), 404);

        $coverId = is_array($record['media'] ?? null) ? ($record['media']['id'] ?? null) : null;
        $cover = $coverId === null ? null : Media::query()->find($coverId);

        return Inertia::render('Public/Album', [
            'album' => $record,
            'relatedAlbums' => collect(is_array($section['items'] ?? null) ? $section['items'] : [])
                ->reject(static fn (array $item): bool => ($item['key'] ?? null) === ($record['key'] ?? null))
                ->take(6)
                ->values()
                ->all(),
            'meta' => $this->pageSeo(
                $locale,
                'media_albums',
                (string) ($record['title'] ?? $record['caption'] ?? ''),
                is_string($record['body'] ?? null) ? $record['body'] : null,
                path: "{$locale}/media/albums/{$album->item_key}",
                image: $cover,
            ),
        ]);
    }
}
