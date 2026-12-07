<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PublicationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeAction('view');

        $locale = app()->getLocale();
        $items = Publication::query()
            ->with(['translations', 'file', 'cover'])
            ->orderByDesc('publication_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(function (Publication $p) use ($locale): array {
                $t = $p->translate($locale) ?? $p->translate(config('app.fallback_locale', 'ar'));

                return [
                    'id' => $p->id,
                    'title' => $t?->title ?? '—',
                    'type' => $p->type,
                    'status' => $p->status?->value,
                    'publicationDate' => $p->publication_date?->toDateString(),
                    'isPublic' => (bool) $p->is_public,
                    'hasFile' => $p->file_media_id !== null,
                ];
            });

        return Inertia::render('Cms/Publications/Index', [
            'items' => $items,
            'types' => $this->typeOptions(),
            'filters' => [],
        ]);
    }

    public function create(): Response
    {
        $this->authorizeAction('create');

        return Inertia::render('Cms/Publications/Form', [
            'publication' => null,
            'types' => $this->typeOptions(),
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAction('create');
        $data = $this->validated($request);
        $this->authorizeStatusChange(null, (string) $data['status']);
        $publication = new Publication;
        $this->fill($publication, $data, $request);
        $publication->save();
        $this->syncTranslations($publication, $data);
        $this->flushPublicContent();

        return redirect()->route('cms.publications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Publication saved.');
    }

    public function edit(Publication $publication): Response
    {
        $this->authorizeAction('view');
        $publication->load('translations');

        return Inertia::render('Cms/Publications/Form', [
            'publication' => [
                'id' => $publication->id,
                'type' => $publication->type,
                'status' => $publication->status?->value,
                'publicationDate' => $publication->publication_date?->toDateString(),
                'sourceName' => $publication->source_name,
                'authorName' => $publication->author_name,
                'geographicScope' => $publication->geographic_scope,
                'isFeatured' => (bool) $publication->is_featured,
                'isPublic' => (bool) $publication->is_public,
                'displayOrder' => $publication->display_order,
                'coverMediaId' => $publication->cover_media_id,
                'fileMediaId' => $publication->file_media_id,
                'translations' => $publication->translations->mapWithKeys(fn ($t) => [$t->locale => [
                    'title' => $t->title,
                    'slug' => $t->slug,
                    'summary' => $t->summary,
                    'body' => $t->body,
                    'externalUrl' => $t->external_url,
                    'fileLabel' => $t->file_label,
                    'metaTitle' => $t->meta_title,
                    'metaDescription' => $t->meta_description,
                ]])->all(),
            ],
            'types' => $this->typeOptions(),
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function update(Request $request, Publication $publication): RedirectResponse
    {
        $this->authorizeAction('update');
        $data = $this->validated($request);
        $this->authorizeStatusChange($publication, (string) $data['status']);
        $this->fill($publication, $data, $request);
        $publication->save();
        $this->syncTranslations($publication, $data);
        $this->flushPublicContent();

        return redirect()->route('cms.publications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Publication updated.');
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        $this->authorizeAction('delete');
        $publication->delete();
        $this->flushPublicContent();

        return redirect()->route('cms.publications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Publication deleted.');
    }

    public function status(Request $request, Publication $publication): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
        ]);

        $current = ContentStatus::valueOf($publication->status);
        $target = (string) $validated['status'];

        if ($target !== $current) {
            $this->authorizeAction($target === ContentStatus::Published->value ? 'publish' : 'unpublish');
        }

        $publication->status = $target;
        if ($publication->status === ContentStatus::Published && $publication->published_at === null) {
            $publication->published_at = now();
        }
        if ($publication->status !== ContentStatus::Published) {
            $publication->published_at = null;
        }
        $publication->save();
        $this->flushPublicContent();

        return back()->with('success', 'Status updated.');
    }

    private function authorizeAction(string $action): void
    {
        abort_unless(
            auth()->check() && app(CmsAccess::class)->allows(auth()->user(), 'publications.'.$action),
            403,
        );
    }

    private function flushPublicContent(): void
    {
        app(HomepageService::class)->flush();
        app(PublicContentService::class)->flush();
    }

    private function authorizeStatusChange(?Publication $publication, string $target): void
    {
        $current = $publication === null ? ContentStatus::Draft->value : ContentStatus::valueOf($publication->status);

        if ($target === $current) {
            return;
        }

        $this->authorizeAction($target === ContentStatus::Published->value ? 'publish' : 'unpublish');
    }

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'string', Rule::in(Publication::types())],
            'status' => ['required', Rule::in(ContentStatus::values())],
            'publicationDate' => ['nullable', 'date'],
            'sourceName' => ['nullable', 'string', 'max:255'],
            'authorName' => ['nullable', 'string', 'max:255'],
            'geographicScope' => ['nullable', 'string', 'max:255'],
            'isFeatured' => ['nullable', 'boolean'],
            'isPublic' => ['nullable', 'boolean'],
            'displayOrder' => ['nullable', 'integer', 'min:0'],
            'coverMediaId' => ['nullable', 'integer', 'exists:media,id'],
            'fileMediaId' => ['nullable', 'integer', 'exists:media,id'],
            'ar' => ['required', 'array'],
            'ar.title' => ['required', 'string', 'max:255'],
            'ar.slug' => ['nullable', 'string', 'max:255'],
            'ar.summary' => ['nullable', 'string'],
            'ar.body' => ['nullable', 'string'],
            'ar.externalUrl' => ['nullable', 'string', 'max:2048'],
            'ar.fileLabel' => ['nullable', 'string', 'max:255'],
            'ar.metaTitle' => ['nullable', 'string', 'max:255'],
            'ar.metaDescription' => ['nullable', 'string'],
            'en' => ['nullable', 'array'],
            'en.title' => ['nullable', 'string', 'max:255'],
            'en.slug' => ['nullable', 'string', 'max:255'],
            'en.summary' => ['nullable', 'string'],
            'en.body' => ['nullable', 'string'],
            'en.externalUrl' => ['nullable', 'string', 'max:2048'],
            'en.fileLabel' => ['nullable', 'string', 'max:255'],
            'en.metaTitle' => ['nullable', 'string', 'max:255'],
            'en.metaDescription' => ['nullable', 'string'],
        ]);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function fill(Publication $publication, array $data, Request $request): void
    {
        $publication->fill([
            'type' => $data['type'],
            'status' => $data['status'],
            'publication_date' => $data['publicationDate'] ?? null,
            'source_name' => $data['sourceName'] ?? null,
            'author_name' => $data['authorName'] ?? null,
            'geographic_scope' => $data['geographicScope'] ?? null,
            'is_featured' => (bool) ($data['isFeatured'] ?? false),
            'is_public' => (bool) ($data['isPublic'] ?? true),
            'display_order' => (int) ($data['displayOrder'] ?? 0),
            'cover_media_id' => $data['coverMediaId'] ?? null,
            'file_media_id' => $data['fileMediaId'] ?? null,
        ]);

        if (! $publication->exists) {
            $publication->created_by = $request->user()?->id;
        }
        $publication->updated_by = $request->user()?->id;

        if ($publication->status === ContentStatus::Published && $publication->published_at === null) {
            $publication->published_at = now();
        }
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function syncTranslations(Publication $publication, array $data): void
    {
        foreach (['ar', 'en'] as $locale) {
            $payload = $data[$locale] ?? null;
            if (! is_array($payload)) {
                continue;
            }
            $title = trim((string) ($payload['title'] ?? ''));
            if ($title === '') {
                if ($locale !== 'ar') {
                    continue;
                }
            }

            $slug = trim((string) ($payload['slug'] ?? ''));
            if ($slug === '' && $title !== '') {
                $slug = Str::slug($title);
            }

            $publication->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'title' => $title,
                    'slug' => $slug !== '' ? $slug : null,
                    'summary' => $payload['summary'] ?? null,
                    'body' => $payload['body'] ?? null,
                    'external_url' => $payload['externalUrl'] ?? null,
                    'file_label' => $payload['fileLabel'] ?? null,
                    'meta_title' => $payload['metaTitle'] ?? null,
                    'meta_description' => $payload['metaDescription'] ?? null,
                ],
            );
        }
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    private function typeOptions(): array
    {
        return [
            ['value' => Publication::TYPE_HUMANITARIAN_NEED, 'label' => 'Humanitarian Needs Report / تقرير احتياجات إنسانية'],
            ['value' => Publication::TYPE_NEEDS_ASSESSMENT, 'label' => 'Needs Assessment / تقييم احتياجات'],
            ['value' => Publication::TYPE_RESEARCH, 'label' => 'Research Study / دراسة'],
            ['value' => Publication::TYPE_POLICY_PAPER, 'label' => 'Policy Paper / ورقة سياسات'],
            ['value' => Publication::TYPE_PERIODIC_REPORT, 'label' => 'Periodic Report / تقرير دوري'],
            ['value' => Publication::TYPE_ANNUAL_REPORT, 'label' => 'Annual Report / تقرير سنوي'],
            ['value' => Publication::TYPE_EARLY_RECOVERY, 'label' => 'Early Recovery / تعافي مبكر'],
            ['value' => Publication::TYPE_RECONSTRUCTION, 'label' => 'Reconstruction / إعادة إعمار'],
            ['value' => Publication::TYPE_GENERAL, 'label' => 'General / عام'],
        ];
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    private function statusOptions(): array
    {
        return collect(ContentStatus::cases())
            ->map(fn (ContentStatus $s) => ['value' => $s->value, 'label' => $s->name])
            ->values()
            ->all();
    }
}
