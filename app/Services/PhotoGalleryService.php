<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumImage;
use App\Models\Media;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Business logic for the dedicated Photo Gallery module. Albums only link
 * assets from the shared Media Library; no files or media records are copied.
 */
final class PhotoGalleryService
{
    private const STATUSES = ['draft', 'published'];

    /** @param array{search?: string, perPage?: int} $options */
    public function index(string $locale, array $options = []): array
    {
        $search = trim((string) ($options['search'] ?? ''));
        $perPage = max(1, min(50, (int) ($options['perPage'] ?? 12)));

        $query = GalleryAlbum::query()
            ->with(['translations', 'cover', 'images.media.translations'])
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where('slug', 'like', '%'.$search.'%')
                    ->orWhereHas('translations', static function (Builder $translations) use ($search): void {
                        $translations->where('title', 'like', '%'.$search.'%')
                            ->orWhere('short_description', 'like', '%'.$search.'%');
                    });
            })
            ->orderByDesc('event_date')
            ->orderByDesc('id');

        /** @var LengthAwarePaginator<GalleryAlbum> $albums */
        $albums = $query->paginate($perPage)->withQueryString();

        return [
            'albums' => $albums->getCollection()->map(fn (GalleryAlbum $album): array => $this->serializeAdmin($album, $locale, true))->all(),
            'pagination' => $this->pagination($albums),
            'filters' => ['search' => $search],
            'statuses' => self::STATUSES,
            'locales' => array_values((array) config('website.locales', ['ar', 'en'])),
        ];
    }

    /** @return array<string, mixed> */
    public function forEdit(GalleryAlbum $album, string $locale): array
    {
        $album->loadMissing(['translations', 'cover', 'images.media.translations']);

        return $this->serializeAdmin($album, $locale, true);
    }

    /**
     * @param  array{
     *     translations: array<string, array{title: string, short_description: string}>,
     *     event_date: string,
     *     status: string,
     *     images: list<int>,
     *     cover_media_id: int
     * }  $data
     */
    public function save(array $data, ?GalleryAlbum $album = null): GalleryAlbum
    {
        $mediaIds = array_values(array_unique(array_map('intval', $data['images'])));
        $coverMediaId = (int) $data['cover_media_id'];

        $this->assertMediaSelection($mediaIds, $coverMediaId);
        abort_unless(in_array($data['status'], self::STATUSES, true), 422, 'Unsupported publication status.');

        $album ??= new GalleryAlbum;

        DB::transaction(function () use ($album, $data, $mediaIds, $coverMediaId): void {
            $slug = $album->exists
                ? (string) $album->slug
                : $this->uniqueSlug((string) $data['translations']['en']['title']);

            $album->fill([
                'slug' => $slug,
                'event_date' => $data['event_date'],
                'cover_media_id' => $coverMediaId,
                'status' => $data['status'],
            ])->save();

            foreach (['ar', 'en'] as $locale) {
                $album->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => trim((string) $data['translations'][$locale]['title']),
                        'short_description' => trim((string) $data['translations'][$locale]['short_description']),
                    ],
                );
            }

            $current = $album->images()->pluck('media_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            foreach (array_diff($current, $mediaIds) as $removedMediaId) {
                $album->images()->where('media_id', $removedMediaId)->delete();
            }

            foreach ($mediaIds as $position => $mediaId) {
                GalleryAlbumImage::query()->updateOrCreate(
                    ['album_id' => $album->id, 'media_id' => $mediaId],
                    ['position' => $position + 1],
                );
            }
        });

        app(HomepageService::class)->flush();

        return $album->loadMissing(['translations', 'cover', 'images.media.translations']);
    }

    public function updateStatus(GalleryAlbum $album, string $status): GalleryAlbum
    {
        abort_unless(in_array($status, self::STATUSES, true), 422, 'Unsupported publication status.');

        $album->update(['status' => $status]);
        app(HomepageService::class)->flush();

        return $album;
    }

    public function delete(GalleryAlbum $album): void
    {
        DB::transaction(function () use ($album): void {
            $album->images()->delete();
            $album->translations()->delete();
            $album->delete();
        });

        app(HomepageService::class)->flush();
    }

    /** @return array{albums: list<array<string, mixed>>, pagination: array<string, mixed>, filters: array<string, mixed>} */
    public function publicIndex(string $locale, int $perPage = 12): array
    {
        /** @var LengthAwarePaginator<GalleryAlbum> $albums */
        $albums = $this->publicQuery($locale)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(max(1, min(24, $perPage)))
            ->withQueryString();

        return [
            'albums' => $albums->getCollection()
                ->map(fn (GalleryAlbum $album): array => $this->serializeCard($album, $locale))
                ->values()
                ->all(),
            'pagination' => $this->pagination($albums),
            'filters' => [],
        ];
    }

    /** @return array<string, mixed>|null */
    public function findPublished(string $slug, string $locale): ?array
    {
        $album = $this->publicQuery($locale)->where('slug', $slug)->first();

        if ($album === null) {
            return null;
        }

        return $this->serializeDetail($album, $locale);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function homepageItems(string $locale, int $limit = 8): array
    {
        return $this->publicQuery($locale)
            ->limit($limit)
            ->get()
            ->map(fn (GalleryAlbum $album): array => $this->serializeHomepageItem($album, $locale))
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $mediaIds
     */
    private function assertMediaSelection(array $mediaIds, int $coverMediaId): void
    {
        abort_unless($mediaIds !== [], 422, 'Select at least one image.');
        abort_unless(in_array($coverMediaId, $mediaIds, true), 422, 'The cover must be one of the album images.');

        $valid = Media::query()->images()->public()
            ->whereIn('id', $mediaIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        abort_unless(count($valid) === count($mediaIds), 422, 'Select valid public images from the media library.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'photo-album';
        $slug = $base;
        $suffix = 2;

        while (GalleryAlbum::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return Builder<GalleryAlbum> */
    private function publicQuery(string $locale): Builder
    {
        return GalleryAlbum::query()
            ->published()
            ->whereHas('translations', static fn (Builder $translations): Builder => $translations
                ->where('locale', $locale)
                ->whereNotNull('title')
                ->whereNotNull('short_description'))
            ->whereHas('cover', static fn (Builder $media): Builder => $media
                ->where('disk', 'public')
                ->where('type', 'image')
                ->where('is_restricted', 0))
            ->with([
                'translations',
                'cover.translations',
                'images.media.translations',
            ]);
    }

    /** @return array<string, mixed> */
    private function serializeAdmin(GalleryAlbum $album, string $locale, bool $includeImages = false): array
    {
        $translations = $album->relationLoaded('translations')
            ? $album->translations
            : $album->translations()->get();

        $arabic = $translations->firstWhere('locale', 'ar');
        $english = $translations->firstWhere('locale', 'en');
        $cover = $album->cover;

        $payload = [
            'id' => (int) $album->id,
            'slug' => (string) $album->slug,
            'eventDate' => $album->event_date?->toDateString(),
            'status' => (string) $album->status,
            'coverMediaId' => (int) $album->cover_media_id,
            'coverUrl' => $cover instanceof Media ? MediaUrl::for($cover, $locale) : null,
            'imageCount' => (int) ($album->images_count ?? $album->images()->count()),
            'translations' => [
                'ar' => [
                    'title' => (string) ($arabic?->title ?? ''),
                    'short_description' => (string) ($arabic?->short_description ?? ''),
                    'shortDescription' => (string) ($arabic?->short_description ?? ''),
                ],
                'en' => [
                    'title' => (string) ($english?->title ?? ''),
                    'short_description' => (string) ($english?->short_description ?? ''),
                    'shortDescription' => (string) ($english?->short_description ?? ''),
                ],
            ],
            'url' => route('public.album.show', ['locale' => $locale, 'album' => $album->slug], false),
        ];

        if ($includeImages) {
            $payload['images'] = $album->images
                ->map(fn (GalleryAlbumImage $image): array => [
                    'id' => (int) $image->id,
                    'mediaId' => (int) $image->media_id,
                    'position' => (int) $image->position,
                    'name' => (string) ($image->media?->original_name ?? ('#'.$image->media_id)),
                    'url' => $image->media instanceof Media ? MediaUrl::for($image->media, $locale) : null,
                ])
                ->values()
                ->all();
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    private function serializeCard(GalleryAlbum $album, string $locale): array
    {
        $translation = $album->translations->firstWhere('locale', $locale);

        return [
            'id' => (int) $album->id,
            'key' => (string) $album->slug,
            'slug' => (string) $album->slug,
            'title' => (string) ($translation?->title ?? ''),
            'description' => (string) ($translation?->short_description ?? ''),
            'eventDate' => $album->event_date?->toDateString(),
            'imageCount' => $album->images->count(),
            'cover' => $this->mediaPayload($album->cover, $locale),
            'url' => route('public.album.show', ['locale' => $locale, 'album' => $album->slug], false),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeDetail(GalleryAlbum $album, string $locale): array
    {
        return [
            ...$this->serializeCard($album, $locale),
            'coverMediaId' => (int) $album->cover_media_id,
            'images' => $album->images
                ->map(fn (GalleryAlbumImage $image): array => [
                    'id' => (int) $image->id,
                    'mediaId' => (int) $image->media_id,
                    'sortOrder' => (int) $image->position,
                    'media' => $this->mediaPayload($image->media, $locale),
                ])
                ->values()
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeHomepageItem(GalleryAlbum $album, string $locale): array
    {
        return [
            'id' => (int) $album->id,
            'key' => (string) $album->slug,
            'type' => 'gallery-album',
            'sortOrder' => (int) $album->id,
            'title' => (string) ($album->translations->firstWhere('locale', $locale)?->title ?? ''),
            'caption' => (string) ($album->translations->firstWhere('locale', $locale)?->title ?? ''),
            'shortDescription' => (string) ($album->translations->firstWhere('locale', $locale)?->short_description ?? ''),
            'status' => 'published',
            'eventDate' => $album->event_date?->toDateString(),
            'dateLabel' => $album->event_date?->translatedFormat('j F Y'),
            'media' => $this->mediaPayload($album->cover, $locale),
            'images' => $album->images
                ->map(fn (GalleryAlbumImage $image): array => [
                    'id' => (int) $image->id,
                    'media' => $this->mediaPayload($image->media, $locale),
                ])
                ->values()
                ->all(),
            'url' => route('public.album.show', ['locale' => $locale, 'album' => $album->slug], false),
            'published' => true,
        ];
    }

    /** @return array<string, mixed>|null */
    private function mediaPayload(?Media $media, string $locale): ?array
    {
        if (! $media instanceof Media) {
            return null;
        }

        return [
            'id' => (int) $media->id,
            'url' => MediaUrl::for($media, $locale),
            'alt' => (string) ($media->translations->firstWhere('locale', $locale)?->alt_text ?? ''),
            'caption' => $media->translations->firstWhere('locale', $locale)?->caption,
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    /**
     * @param  LengthAwarePaginator<GalleryAlbum>  $albums
     * @return array<string, mixed>
     */
    private function pagination(LengthAwarePaginator $albums): array
    {
        return [
            'currentPage' => $albums->currentPage(),
            'lastPage' => $albums->lastPage(),
            'perPage' => $albums->perPage(),
            'total' => $albums->total(),
        ];
    }
}
