<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\SaveGalleryAlbumRequest;
use App\Http\Requests\Cms\UpdateGalleryStatusRequest;
use App\Models\GalleryAlbum;
use App\Models\User;
use App\Services\CmsAccess;
use App\Services\PhotoGalleryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class GalleryController extends Controller
{
    public function __construct(private readonly PhotoGalleryService $gallery) {}

    public function index(string $locale, Request $request): Response
    {
        $this->authorizeGallery('homepage.view');
        $access = app(CmsAccess::class);
        $user = auth()->user();

        return Inertia::render('Cms/Gallery/Index', [
            'locale' => $locale,
            ...$this->gallery->index($locale, [
                'search' => (string) $request->input('q', ''),
                'perPage' => (int) $request->input('per_page', 12),
            ]),
            'can' => [
                'view' => true,
                'create' => $user instanceof User
                    && $access->allows($user, 'homepage.update')
                    && $access->allows($user, 'media.view'),
                'update' => $user instanceof User
                    && $access->allows($user, 'homepage.update')
                    && $access->allows($user, 'media.view'),
                'delete' => $user instanceof User && $access->allows($user, 'homepage.update'),
                'publish' => $user instanceof User && $access->allows($user, 'homepage.update'),
            ],
        ]);
    }

    public function store(string $locale, SaveGalleryAlbumRequest $request): RedirectResponse
    {
        $this->gallery->save($request->validated());

        return $this->saved($locale, __('ui.gallery_created', [], $locale));
    }

    public function update(
        string $locale,
        GalleryAlbum $album,
        SaveGalleryAlbumRequest $request,
    ): RedirectResponse {
        $this->gallery->save($request->validated(), $album);

        return $this->saved($locale, __('ui.gallery_updated', [], $locale));
    }

    public function destroy(string $locale, GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeGallery('homepage.update');
        $this->gallery->delete($album);

        return $this->saved($locale, __('ui.gallery_deleted', [], $locale));
    }

    public function status(
        string $locale,
        GalleryAlbum $album,
        UpdateGalleryStatusRequest $request,
    ): RedirectResponse {
        $this->gallery->updateStatus($album, (string) $request->validated('status'));

        return $this->saved($locale, __('ui.gallery_status_updated', [], $locale));
    }

    private function authorizeGallery(string $permission): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User && app(CmsAccess::class)->allows($user, $permission), 403);
    }

    private function saved(string $locale, string $message): RedirectResponse
    {
        return back()->with('flash', ['success' => $message]);
    }
}
