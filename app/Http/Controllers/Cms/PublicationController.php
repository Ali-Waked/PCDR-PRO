<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\PublicationTranslation;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use App\Services\SlugHistoryService;
use App\Services\SlugService;
use App\Support\MediaUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PublicationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeAction('view');

        $locale = app()->getLocale();
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $type = (string) $request->query('type', 'all');
        $allowedStatuses = ContentStatus::values();
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }
        $allowedTypes = collect($this->typeOptions())->pluck('value')->all();
        if (! in_array($type, $allowedTypes, true)) {
            $type = 'all';
        }

        $rawCounts = Publication::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $counts = ['all' => (int) $rawCounts->sum()];
        foreach ($allowedStatuses as $value) {
            $counts[$value] = (int) ($rawCounts[$value] ?? 0);
        }

        $items = Publication::query()
            ->with(['translations', 'file', 'cover'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->when($search !== '', function ($q) use ($search): void {
                $normalized = mb_strtolower($search);
                $q->whereHas('translations', function ($t) use ($search, $normalized): void {
                    $t->where('title', 'like', '%'.$search.'%')
                        ->orWhereRaw('LOWER(title) like ?', ['%'.$normalized.'%']);
                });
            })
            ->orderByDesc('publication_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Publication $p) use ($locale): array {
                $t = $p->translate($locale) ?? $p->translate(config('app.fallback_locale', 'ar'));

                return [
                    'id' => $p->id,
                    'title' => $t?->title ?? '—',
                    'type' => $p->type,
                    'status' => $p->status?->value,
                    'statusLabel' => $p->status?->label($locale) ?? (string) ($p->status?->value ?? ''),
                    'publicationDate' => $p->publication_date?->toDateString(),
                    'isPublic' => (bool) $p->is_public,
                    'hasFile' => $p->file_media_id !== null,
                    'coverUrl' => $p->cover ? MediaUrl::for($p->cover, $locale) : null,
                ];
            });

        $user = auth()->user();
        $access = app(CmsAccess::class);

        return Inertia::render('Cms/Publications/Index', [
            'items' => $items,
            'types' => $this->typeOptions(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
            ],
            'counts' => $counts,
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $case): array => [
                'value' => $case->value,
                'label' => $case->label($locale),
            ])->values()->all(),
            'can' => [
                'create' => $user !== null && $access->allows($user, 'publications.create'),
                'update' => $user !== null && $access->allows($user, 'publications.update'),
                'delete' => $user !== null && $access->allows($user, 'publications.delete'),
                'publish' => $user !== null && $access->allows($user, 'publications.publish'),
                'unpublish' => $user !== null && $access->allows($user, 'publications.unpublish'),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorizeAction('create');

        return Inertia::render('Cms/Publications/Form', [
            'publication' => null,
            'publicPath' => 'reports',
            'types' => $this->typeOptions(),
            'statuses' => $this->statusOptions(),
            'mediaPickerUrl' => route('cms.media.picker', ['locale' => app()->getLocale()]),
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

    public function edit(string $locale, Publication $publication): Response
    {
        $this->authorizeAction('view');
        $publication->load(['translations', 'cover', 'file']);

        $locale = app()->getLocale();

        return Inertia::render('Cms/Publications/Form', [
            'publicPath' => 'reports',
            'publication' => [
                'id' => $publication->id,
                'type' => $publication->type,
                'status' => $publication->status?->value,
                'publicationDate' => $publication->publication_date?->toDateString(),
                'dataSourceDate' => $publication->data_source_date?->toDateString(),
                'sourceName' => $publication->source_name,
                'authorName' => $publication->author_name,
                'geographicScope' => $publication->geographic_scope,
                'isFeatured' => (bool) $publication->is_featured,
                'isPublic' => (bool) $publication->is_public,
                'displayOrder' => $publication->display_order,
                'coverMediaId' => $publication->cover_media_id,
                'fileMediaId' => $publication->file_media_id,
                'safetyReviewNotes' => $publication->safety_review_notes,
                'safetyReviewStatus' => $publication->safety_review_status,
                'lastReviewedAt' => $publication->last_reviewed_at?->toIso8601String(),
                'coverMedia' => $publication->cover ? [
                    'id' => $publication->cover->id,
                    'name' => $publication->cover->original_name,
                    'url' => MediaUrl::for($publication->cover, $locale),
                    'type' => $publication->cover->type?->value,
                ] : null,
                'fileMedia' => $publication->file ? [
                    'id' => $publication->file->id,
                    'name' => $publication->file->original_name,
                    'url' => MediaUrl::for($publication->file, $locale),
                    'type' => $publication->file->type?->value,
                    'mime' => $publication->file->mime_type,
                    'size' => $publication->file->size_bytes,
                ] : null,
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
            'mediaPickerUrl' => route('cms.media.picker', ['locale' => app()->getLocale()]),
        ]);
    }

    public function update(Request $request, string $locale, Publication $publication): RedirectResponse
    {
        $this->authorizeAction('update');
        $data = $this->validated($request, $publication);
        $this->authorizeStatusChange($publication, (string) $data['status']);
        $oldSlugs = $this->slugSnapshot($publication);
        $wasPublic = $this->isPubliclyVisible($publication);
        $this->fill($publication, $data, $request);
        $publication->save();
        $this->syncTranslations($publication, $data);
        $this->rememberSlugChanges($publication, $oldSlugs, $wasPublic);
        $this->flushPublicContent();

        return redirect()->route('cms.publications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Publication updated.');
    }

    public function destroy(string $locale, Publication $publication): RedirectResponse
    {
        $this->authorizeAction('delete');
        $publication->delete();
        $this->flushPublicContent();

        return redirect()->route('cms.publications.index', ['locale' => app()->getLocale()])
            ->with('success', 'Publication deleted.');
    }

    public function status(Request $request, string $locale, Publication $publication): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
        ]);
        $target = (string) $validated['status'];
        $this->authorizeAction($target === ContentStatus::Published->value ? 'publish' : 'unpublish');
        $this->assertPublishSafety($publication, $target, (bool) $publication->is_public, $publication->source_name, $publication->publication_date?->format('Y-m-d') ?? $publication->data_source_date?->format('Y-m-d'));

        $publication->status = $target;
        if ($publication->status === ContentStatus::Published && $publication->published_at === null) {
            $publication->published_at = now();
        }
        if ($publication->status !== ContentStatus::Published) {
            $publication->published_at = null;
            $publication->is_public = false;
        }

        if (in_array($target, [ContentStatus::Approved->value, ContentStatus::Published->value], true)) {
            $publication->reviewed_by = $request->user()?->id;
            $publication->last_reviewed_at = now();
            $publication->safety_review_status = $target === ContentStatus::Published->value ? 'approved_for_publication' : 'approved';
            $publication->safety_reviewed_at = now();
        }

        $publication->updated_by = $request->user()?->id;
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
     * Prevent publishing/public exposure when mandatory review metadata is missing.
     *
     * @param  array<string,mixed>  $data
     */
    private function assertPublishSafetyPayload(array $data): void
    {
        $status = (string) ($data['status'] ?? ContentStatus::Draft->value);
        $isPublic = (bool) ($data['isPublic'] ?? false);
        $willPublish = $status === ContentStatus::Published->value || $isPublic;

        if (! $willPublish) {
            return;
        }

        $errors = [];

        if (trim((string) ($data['sourceName'] ?? '')) === '') {
            $errors['sourceName'] = 'Source is required before public publication.';
        }

        if (blank($data['publicationDate'] ?? null) && blank($data['dataSourceDate'] ?? null)) {
            $errors['publicationDate'] = 'A publication date or source/data date is required before public publication.';
        }

        if (! (bool) ($data['safetyConfirmed'] ?? false)) {
            $errors['safetyConfirmed'] = 'Safety review confirmation is required before public publication.';
        }

        if ($isPublic && $status !== ContentStatus::Published->value) {
            $errors['status'] = 'Public display requires published status.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertPublishSafety(?Publication $publication, string $target, bool $isPublic, ?string $sourceName, ?string $date): void
    {
        $willPublish = $target === ContentStatus::Published->value || $isPublic;
        if (! $willPublish) {
            return;
        }

        $errors = [];
        if (trim((string) $sourceName) === '') {
            $errors['status'] = 'Cannot publish: source is missing. Edit the record and complete review metadata.';
        }
        if (blank($date)) {
            $errors['status'] = $errors['status'] ?? 'Cannot publish: publication/source date is missing.';
        }
        if ($isPublic && $target !== ContentStatus::Published->value) {
            $errors['status'] = 'Public display requires published status.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request, ?Publication $publication = null): array
    {
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(Publication::types())],
            'status' => ['required', Rule::in(ContentStatus::values())],
            'publicationDate' => ['nullable', 'date'],
            'dataSourceDate' => ['nullable', 'date'],
            'sourceName' => ['nullable', 'string', 'max:255'],
            'authorName' => ['nullable', 'string', 'max:255'],
            'geographicScope' => ['nullable', 'string', 'max:255'],
            'isFeatured' => ['nullable', 'boolean'],
            'isPublic' => ['nullable', 'boolean'],
            'displayOrder' => ['nullable', 'integer', 'min:0'],
            'coverMediaId' => ['nullable', 'integer', 'exists:media,id'],
            'fileMediaId' => ['nullable', 'integer', 'exists:media,id'],
            'safetyReviewNotes' => ['nullable', 'string', 'max:2000'],
            'safetyConfirmed' => ['nullable', 'boolean'],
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

        $this->assertPublishSafetyPayload($data);

        $data = $this->assignSlugs($data, $publication);

        return $data;
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function assignSlugs(array $data, ?Publication $publication): array
    {
        $translations = [];
        foreach (['ar', 'en'] as $locale) {
            if (! isset($data[$locale]) || ! is_array($data[$locale])) {
                continue;
            }

            $translations[$locale] = [
                'title' => (string) ($data[$locale]['title'] ?? ''),
                'slug' => (string) ($data[$locale]['slug'] ?? ''),
            ];
        }

        if ($translations === []) {
            return $data;
        }

        $translations = app(SlugService::class)->assignForTranslations(
            $translations,
            PublicationTranslation::class,
            'publication_id',
            $publication?->getKey(),
        );

        foreach ($translations as $locale => $values) {
            $data[$locale]['slug'] = $values['slug'];
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function slugSnapshot(Publication $publication): array
    {
        return $publication->translations()
            ->get(['locale', 'slug'])
            ->mapWithKeys(fn (PublicationTranslation $translation): array => [
                (string) $translation->locale => (string) $translation->slug,
            ])
            ->all();
    }

    /**
     * @param  array<string, string>  $oldSlugs
     */
    private function rememberSlugChanges(Publication $publication, array $oldSlugs, bool $wasPublic): void
    {
        if ($oldSlugs === [] || ! $wasPublic) {
            return;
        }

        $publication->unsetRelation('translations');
        $publication->load('translations');

        if (! $this->isPubliclyVisible($publication)) {
            return;
        }

        $newSlugs = $publication->translations
            ->mapWithKeys(fn (PublicationTranslation $translation): array => [
                (string) $translation->locale => (string) $translation->slug,
            ])
            ->all();

        app(SlugHistoryService::class)->remember(
            'reports',
            (string) $publication->getKey(),
            'reports',
            $oldSlugs,
            $newSlugs,
        );
    }

    private function isPubliclyVisible(Publication $publication): bool
    {
        return $publication->getAttribute('published_at') !== null
            && ContentStatus::valueOf($publication->status) === ContentStatus::Published->value
            && (bool) $publication->is_public;
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function fill(Publication $publication, array $data, Request $request): void
    {
        $isPublic = (bool) ($data['isPublic'] ?? false);
        $status = (string) $data['status'];

        // Fail-safe: never expose a public record that is not published.
        if ($status !== ContentStatus::Published->value) {
            $isPublic = false;
        }

        $publication->fill([
            'type' => $data['type'],
            'status' => $status,
            'publication_date' => $data['publicationDate'] ?? null,
            'data_source_date' => $data['dataSourceDate'] ?? null,
            'source_name' => $data['sourceName'] ?? null,
            'author_name' => $data['authorName'] ?? null,
            'geographic_scope' => $data['geographicScope'] ?? null,
            'is_featured' => (bool) ($data['isFeatured'] ?? false),
            'is_public' => $isPublic,
            'display_order' => (int) ($data['displayOrder'] ?? 0),
            'cover_media_id' => $data['coverMediaId'] ?? null,
            'file_media_id' => $data['fileMediaId'] ?? null,
            'safety_review_notes' => $data['safetyReviewNotes'] ?? null,
        ]);

        if (! $publication->exists) {
            $publication->created_by = $request->user()?->id;
        }
        $publication->updated_by = $request->user()?->id;

        if ($status === ContentStatus::Published->value) {
            $publication->published_at ??= now();
            $publication->reviewed_by = $request->user()?->id;
            $publication->last_reviewed_at = now();
            $publication->safety_review_status = 'approved_for_publication';
            $publication->safety_reviewed_at = now();
        } else {
            $publication->published_at = null;
            if (in_array($status, [ContentStatus::Approved->value, ContentStatus::PendingReview->value], true)) {
                $publication->last_reviewed_at = now();
                $publication->safety_review_status = $status === ContentStatus::Approved->value ? 'approved_pending_publish' : 'pending_review';
            }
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

            $slug = app(SlugService::class)->normalize((string) ($payload['slug'] ?? ''));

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
