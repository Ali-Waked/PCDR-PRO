<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\MediaPickerRequest;
use App\Models\GalleryAlbum;
use App\Models\HomepageSectionItem;
use App\Models\Media;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Server-side search endpoint for the single shared CMS media picker.
 *
 * The browser never receives the full library: every request is filtered,
 * sorted and paginated here, and restricted records are excluded.
 */
final class MediaPickerController extends Controller
{
    public function __invoke(MediaPickerRequest $request): JsonResponse
    {
        $locale = (string) ($request->user()?->locale ?: config('app.locale', 'ar'));
        $search = trim((string) $request->input('q', ''));
        $type = (string) $request->input('type', '');
        $sort = (string) $request->input('sort', 'newest');
        $perPage = (int) $request->input('per_page', 12);
        $albumId = (int) $request->input('album_id', 0);
        $albumFilter = (string) $request->input('album_filter', 'all');
        $galleryAlbumId = (int) $request->input('gallery_album_id', 0);

        $query = Media::query()->public()->with('translations');

        if ($galleryAlbumId > 0) {
            $type = 'image';
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($albumId > 0) {
            $album = HomepageSectionItem::query()->findOrFail($albumId);
            abort_unless($album->parent_item_id === null, 422);
            abort_unless(
                $album->section()->where('key', 'albums')->exists(),
                422,
            );

            $attached = HomepageSectionItem::query()
                ->where('parent_item_id', $album->id)
                ->whereNotNull('media_id')
                ->pluck('media_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            match ($albumFilter) {
                'attached' => $query->whereIn('id', $attached),
                'available' => $query->whereNotIn('id', $attached),
                default => null,
            };
        }

        if ($galleryAlbumId > 0) {
            $galleryAlbum = GalleryAlbum::query()->findOrFail($galleryAlbumId);
            $attached = $galleryAlbum->images()
                ->pluck('media_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            match ($albumFilter) {
                'attached' => $query->whereIn('id', $attached),
                'available' => $query->whereNotIn('id', $attached),
                default => null,
            };
        }

        if ($search !== '') {
            $query->where(static function (Builder $query) use ($search): void {
                $query->where('original_name', 'like', '%'.$search.'%')
                    ->orWhere('path', 'like', '%'.$search.'%')
                    ->orWhereHas('translations', static function (Builder $translationQuery) use ($search): void {
                        $translationQuery->where('caption', 'like', '%'.$search.'%')
                            ->orWhere('alt_text', 'like', '%'.$search.'%');
                    });
            });
        }

        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'name' => $query->orderBy('original_name')->orderBy('id'),
            default => $query->orderByDesc('id'),
        };

        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $paginator->getCollection()->map(static fn (Media $media): array => [
                'id' => (int) $media->id,
                'name' => $media->t('caption', $locale) ?: $media->original_name,
                'fileName' => $media->original_name,
                'url' => MediaUrl::for($media, $locale),
                'previewUrl' => $media->canPreview() ? MediaUrl::for($media, $locale) : null,
                'type' => $media->type->value,
                'kind' => $media->kind()->value,
                'width' => $media->width,
                'height' => $media->height,
                'alt' => $media->t('alt_text', $locale) ?? '',
                'caption' => $media->t('caption', $locale),
            ])->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'query' => $search,
                'type' => $type,
                'sort' => $sort,
                'albumId' => $albumId,
                'albumFilter' => $albumFilter,
                'galleryAlbumId' => $galleryAlbumId,
            ],
        ]);
    }
}
