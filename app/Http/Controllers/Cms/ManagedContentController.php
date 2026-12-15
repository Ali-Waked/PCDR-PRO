<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ContentStatus;
use App\Http\Controllers\Cms\Concerns\AuthorizesCmsResource;
use App\Http\Controllers\Controller;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use App\Services\SlugHistoryService;
use App\Services\SlugService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Metadata-driven CMS controller for the smaller translated content modules.
 *
 * Each concrete controller declares its fields once. Validation, persistence,
 * translation syncing, status transitions, authorization, and cache flushing
 * are handled here so behaviour stays consistent across modules.
 */
abstract class ManagedContentController extends Controller
{
    use AuthorizesCmsResource;

    /** @var class-string<Model> */
    protected string $modelClass;

    /** Permission namespace, for example `indicators`. */
    protected string $permissionPrefix;

    /** Full route name prefix, for example `cms.indicators`. */
    protected string $routeName;

    /** Localized CMS path, for example `cms/indicators`. */
    protected string $path;

    /** Inertia page directory, for example `Cms/Indicators`. */
    protected string $viewDirectory;

    /** @var array{ar:string,en:string} */
    protected array $title = ['ar' => '', 'en' => ''];

    /** @var list<string> */
    protected array $locales = ['ar', 'en'];

    protected string $defaultLocale = 'ar';

    /**
     * Public route prefix for URL history. Empty when the module is not public.
     */
    protected string $publicSlugPath = '';

    /**
     * Main (non-translated) fields.
     *
     * @return list<array<string,mixed>>
     */
    abstract protected function fields(): array;

    /**
     * Translated fields stored on the translation table.
     *
     * @return list<array<string,mixed>>
     */
    abstract protected function translationFields(): array;

    /**
     * Extra data passed to the form page (media, related options, ...).
     *
     * @return array<string,mixed>
     */
    protected function formOptions(): array
    {
        return [];
    }

    /**
     * Hook for module-specific validation or normalisation after the generic
     * rules have passed.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    protected function afterValidation(Request $request, array $data, ?Model $record): array
    {
        return $data;
    }

    /**
     * Additional validation rules merged into the generic payload rules.
     *
     * @return array<string,mixed>
     */
    protected function extraRules(Request $request, ?Model $record): array
    {
        return [];
    }

    /**
     * Hook executed after the record and its translations were persisted.
     *
     * @param  array<string,mixed>  $data
     */
    protected function afterSave(Model $record, array $data, Request $request): void
    {
        // Default: nothing to persist beyond the declared fields.
    }

    /**
     * Hook to add module-specific constraints to the listing query.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function applyIndexFilters(Builder $query, Request $request): Builder
    {
        return $query;
    }

    /**
     * Extra listing filters returned to the page (merged with search/status).
     *
     * @return array<string,mixed>
     */
    protected function indexFilters(Request $request): array
    {
        return [];
    }

    /**
     * Extra props passed to the listing page.
     *
     * @return array<string,mixed>
     */
    protected function indexProps(Request $request): array
    {
        return [];
    }

    /**
     * Prevent public publication when required review metadata is missing.
     *
     * @param  array<string,mixed>  $data
     */
    protected function assertPublishSafetyPayload(array $data): void
    {
        $status = (string) ($data['status'] ?? ContentStatus::Draft->value);
        $isPublic = (bool) ($data['is_public'] ?? false);

        if ($status !== ContentStatus::Published->value || ! $isPublic) {
            return;
        }

        if (array_key_exists('source_name', $data) && trim((string) ($data['source_name'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'source_name' => 'Source is required before public publication.',
            ]);
        }

        if (array_key_exists('geojson', $data) && trim((string) ($data['geojson'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'geojson' => 'GeoJSON is required before a public map layer can be published.',
            ]);
        }
    }

    public function index(Request $request): Response
    {
        $this->authorizeCms($this->permissionPrefix.'.view');

        $locale = app()->getLocale();

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $allowedStatuses = ContentStatus::values();
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $rawCounts = $modelClass::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $counts = ['all' => (int) $rawCounts->sum()];
        foreach ($allowedStatuses as $value) {
            $counts[$value] = (int) ($rawCounts[$value] ?? 0);
        }

        $query = $modelClass::query()
            ->with('translations')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $normalized = mb_strtolower($search);
                $q->where(function ($inner) use ($search, $normalized): void {
                    $inner->whereHas('translations', function ($t) use ($search, $normalized): void {
                        $t->where('title', 'like', '%'.$search.'%')
                            ->orWhereRaw('LOWER(title) like ?', ['%'.$normalized.'%']);
                    });
                    if (Schema::hasColumn($inner->getModel()->getTable(), 'source_name')) {
                        $inner->orWhere('source_name', 'like', '%'.$search.'%');
                    }
                    if (Schema::hasColumn($inner->getModel()->getTable(), 'category')) {
                        $inner->orWhere('category', 'like', '%'.$search.'%');
                    }
                });
            })
            ->orderBy('display_order')
            ->orderByDesc('id');

        $query = $this->applyIndexFilters($query, $request);

        $items = $query
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Model $record): array => $this->listRow($record, $locale));

        return Inertia::render($this->viewDirectory.'/Index', [
            'title' => $this->title,
            'path' => $this->path,
            'columns' => $this->columns(),
            'items' => $items,
            'filters' => array_merge([
                'search' => $search,
                'status' => $status,
            ], $this->indexFilters($request)),
            'counts' => $counts,
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $case): array => [
                'value' => $case->value,
                'label' => $case->label($locale),
            ])->values()->all(),
            'can' => $this->abilities(),
            ...$this->indexProps($request),
        ]);
    }

    public function create(): Response
    {
        $this->authorizeCms($this->permissionPrefix.'.create');

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;
        $record = new $modelClass;

        return Inertia::render($this->viewDirectory.'/Form', [
            'title' => $this->title,
            'path' => $this->path,
            'record' => $this->recordPayload($record, app()->getLocale()),
            'fields' => $this->fields(),
            'translationFields' => $this->translationFields(),
            'locales' => $this->locales,
            'publicSlugPath' => $this->publicSlugPath,
            'options' => $this->formOptions(),
            'can' => $this->abilities(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeCms($this->permissionPrefix.'.create');

        $data = $this->validatePayload($request, null);

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;
        $record = new $modelClass;

        $this->persistRecord($request, $record, $data);
        $this->flushPublicContent();

        return redirect()->route($this->routeName.'.index', ['locale' => app()->getLocale()])
            ->with('success', 'Saved.');
    }

    public function edit(string $locale, string $record): Response
    {
        $this->authorizeCms($this->permissionPrefix.'.view');

        $model = $this->resolveRecord($record);

        return Inertia::render($this->viewDirectory.'/Form', [
            'title' => $this->title,
            'path' => $this->path,
            'record' => $this->recordPayload($model, app()->getLocale()),
            'fields' => $this->fields(),
            'translationFields' => $this->translationFields(),
            'locales' => $this->locales,
            'publicSlugPath' => $this->publicSlugPath,
            'options' => $this->formOptions(),
            'can' => $this->abilities(),
        ]);
    }

    public function update(Request $request, string $locale, string $record): RedirectResponse
    {
        $this->authorizeCms($this->permissionPrefix.'.update');

        $model = $this->resolveRecord($record);
        $data = $this->validatePayload($request, $model);
        $oldSlugs = $this->slugSnapshot($model);
        $wasPublished = $this->isPubliclyVisible($model);

        $this->persistRecord($request, $model, $data);
        $this->rememberSlugChanges($model, $oldSlugs, $wasPublished);
        $this->flushPublicContent();

        return redirect()->route($this->routeName.'.index', ['locale' => app()->getLocale()])
            ->with('success', 'Updated.');
    }

    public function destroy(string $locale, string $record): RedirectResponse
    {
        $this->authorizeCms($this->permissionPrefix.'.delete');

        $this->resolveRecord($record)->delete();
        $this->flushPublicContent();

        return redirect()->route($this->routeName.'.index', ['locale' => app()->getLocale()])
            ->with('success', 'Deleted.');
    }

    public function status(Request $request, string $locale, string $record): RedirectResponse
    {
        $model = $this->resolveRecord($record);

        $validated = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
        ]);

        $target = (string) $validated['status'];
        $current = ContentStatus::valueOf($model->getAttribute('status'));

        if ($target !== $current) {
            $this->authorizeCms(
                $target === ContentStatus::Published->value
                    ? $this->permissionPrefix.'.publish'
                    : $this->permissionPrefix.'.unpublish',
            );
        }

        $this->assertCanPublish($model, $target);

        $model->setAttribute('status', $target);

        if ($target === ContentStatus::Published->value && $model->getAttribute('published_at') === null) {
            $model->setAttribute('published_at', now());
        }

        if ($target !== ContentStatus::Published->value) {
            $model->setAttribute('published_at', null);
            // Fail-safe: unpublishing also removes public exposure.
            if (array_key_exists('is_public', $model->getAttributes())) {
                $model->setAttribute('is_public', false);
            }
        }

        $model->save();
        $this->flushPublicContent();

        return back()->with('success', 'Status updated.');
    }

    /**
     * Modules can enforce publication safety/metadata requirements here.
     */
    protected function assertCanPublish(Model $record, string $target): void
    {
        if ($target !== ContentStatus::Published->value) {
            return;
        }

        if (! (bool) $record->getAttribute('is_public')) {
            return;
        }

        if (array_key_exists('source_name', $record->getAttributes())) {
            $source = trim((string) ($record->getAttribute('source_name') ?? ''));
            if ($source === '') {
                throw ValidationException::withMessages([
                    'status' => 'Cannot publish publicly without a source name. Edit the record and complete review metadata.',
                ]);
            }
        }

        if (array_key_exists('geojson', $record->getAttributes())) {
            $geojson = trim((string) ($record->getAttribute('geojson') ?? ''));
            if ($geojson === '') {
                throw ValidationException::withMessages([
                    'status' => 'Cannot publish a public map layer without GeoJSON.',
                ]);
            }
        }
    }

    protected function resolveRecord(string $key): Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;

        return $modelClass::query()->findOrFail($key);
    }

    /**
     * Build and apply the validation rules from the declared field metadata.
     *
     * @return array<string,mixed>
     */
    protected function validatePayload(Request $request, ?Model $record): array
    {
        $rules = ['translations' => ['required', 'array']];

        foreach ($this->locales as $locale) {
            $rules["translations.{$locale}"] = [$locale === $this->defaultLocale ? 'required' : 'nullable', 'array'];
        }

        foreach ($this->fields() as $field) {
            $rules[$field['key']] = $this->rulesForField($field);
        }

        foreach ($this->locales as $locale) {
            foreach ($this->translationFields() as $field) {
                $required = in_array($locale, (array) ($field['required'] ?? []), true);
                $rules["translations.{$locale}.{$field['key']}"] = $this->rulesForField($field, $required);
            }
        }

        $rules = array_merge($rules, $this->extraRules($request, $record));

        $data = $request->validate($rules);
        $data = $this->afterValidation($request, $data, $record);
        $data = $this->assignSlugs($data, $record);
        $this->assertPublishSafetyPayload($data);

        return $data;
    }

    /**
     * @param  array<string,mixed>  $field
     * @return list<mixed>
     */
    private function rulesForField(array $field, ?bool $requiredOverride = null): array
    {
        $type = (string) ($field['type'] ?? 'text');
        $required = $requiredOverride ?? (bool) ($field['required'] ?? false);

        $base = [$required ? 'required' : 'nullable'];

        return match ($type) {
            'number' => [...$base, 'integer', 'min:0', 'max:'.(int) ($field['max'] ?? 1000000)],
            'date' => [...$base, 'date'],
            'checkbox' => ['nullable', 'boolean'],
            'select' => [...$base, Rule::in(array_map(
                fn (array $option): string => (string) $option['value'],
                (array) ($field['options'] ?? []),
            ))],
            'email' => [...$base, 'string', 'email', 'max:'.(int) ($field['max'] ?? 190)],
            'url' => [...$base, 'string', 'max:'.(int) ($field['max'] ?? 2048)],
            'textarea' => [...$base, 'string', 'max:'.(int) ($field['max'] ?? 20000)],
            'json' => [...$base, 'string', 'max:'.(int) ($field['max'] ?? 2000000)],
            default => [...$base, 'string', 'max:'.(int) ($field['max'] ?? 255)],
        };
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function persistRecord(Request $request, Model $record, array $data): void
    {
        try {
            DB::transaction(function () use ($request, $record, $data): void {
                $this->fillMain($record, $data, $request);
                $record->save();
                $this->syncTranslations($record, $data);
                $this->afterSave($record, $data, $request);
            });
        } catch (QueryException $exception) {
            if ($this->isSlugUniqueViolation($exception)) {
                throw ValidationException::withMessages(
                    $this->slugConflictErrors($data),
                );
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string, string>
     */
    private function slugConflictErrors(array $data): array
    {
        $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $errors = [];

        foreach ($this->locales as $locale) {
            $slug = trim((string) data_get($translations, "{$locale}.slug", ''));

            if ($slug !== '') {
                $errors["translations.{$locale}.slug"] = __('website.cms.slug_taken');
            }
        }

        if ($errors === []) {
            $errors['translations.'.$this->defaultLocale.'.slug'] = __('website.cms.slug_taken');
        }

        return $errors;
    }

    private function isSlugUniqueViolation(QueryException $exception): bool
    {
        if (! in_array('slug', array_column($this->translationFields(), 'key'), true)) {
            return false;
        }

        $message = mb_strtolower($exception->getMessage());

        return str_contains($message, 'slug')
            && (str_contains($message, 'unique')
                || str_contains($message, 'duplicate'));
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function fillMain(Model $record, array $data, Request $request): void
    {
        foreach ($this->fields() as $field) {
            $key = (string) $field['key'];

            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (($field['type'] ?? 'text') === 'checkbox') {
                $value = (bool) $value;
            } elseif ($value === '') {
                $value = null;
            }

            $record->setAttribute($key, $value);
        }

        $fillable = $record->getFillable();
        $userId = $request->user()?->getKey();

        if (in_array('created_by', $fillable, true) && ! $record->exists) {
            $record->setAttribute('created_by', $userId);
        }

        if (in_array('updated_by', $fillable, true)) {
            $record->setAttribute('updated_by', $userId);
        }

        if (in_array('status', $fillable, true)) {
            $status = ContentStatus::valueOf($record->getAttribute('status'));

            if ($status === ContentStatus::Published->value && $record->getAttribute('published_at') === null) {
                $record->setAttribute('published_at', now());
            }

            if ($status !== ContentStatus::Published->value) {
                $record->setAttribute('published_at', null);
            }
        }
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function syncTranslations(Model $record, array $data): void
    {
        $translationFields = $this->translationFields();
        $sluggable = in_array('slug', array_column($translationFields, 'key'), true);

        foreach ($this->locales as $locale) {
            $payload = $data['translations'][$locale] ?? null;

            if (! is_array($payload)) {
                continue;
            }

            $title = trim((string) ($payload['title'] ?? ''));

            if ($title === '') {
                if ($locale !== $this->defaultLocale) {
                    $record->translations()->where('locale', $locale)->delete();
                }

                continue;
            }

            $attributes = [];

            foreach ($translationFields as $field) {
                $key = (string) $field['key'];
                $value = $payload[$key] ?? null;

                if (($field['type'] ?? 'text') === 'checkbox') {
                    $attributes[$key] = (bool) $value;

                    continue;
                }

                $value = is_string($value) ? trim($value) : $value;
                $attributes[$key] = $value === '' ? null : $value;
            }

            $attributes['title'] = $title;

            if ($sluggable) {
                $slug = app(SlugService::class)->normalize((string) ($attributes['slug'] ?? ''));
                $attributes['slug'] = $slug !== '' ? $slug : null;
            }

            $record->translations()->updateOrCreate(['locale' => $locale], $attributes);
        }
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function assignSlugs(array $data, ?Model $record): array
    {
        $sluggable = in_array('slug', array_column($this->translationFields(), 'key'), true);
        $translations = $data['translations'] ?? null;

        if (! $sluggable || ! is_array($translations) || $translations === []) {
            return $data;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->modelClass;
        $probe = new $modelClass;

        $data['translations'] = app(SlugService::class)->assignForTranslations(
            $translations,
            $probe->translationModel(),
            $probe->translationForeignKey(),
            $record?->getKey(),
            $this->locales,
        );

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function slugSnapshot(Model $record): array
    {
        if ($this->publicSlugPath === '' || ! in_array('slug', array_column($this->translationFields(), 'key'), true)) {
            return [];
        }

        return $record->translations()
            ->get(['locale', 'slug'])
            ->mapWithKeys(fn (Model $translation): array => [
                (string) $translation->getAttribute('locale') => (string) $translation->getAttribute('slug'),
            ])
            ->all();
    }

    /**
     * @param  array<string, string>  $oldSlugs
     */
    private function rememberSlugChanges(Model $record, array $oldSlugs, bool $wasPublished): void
    {
        if ($this->publicSlugPath === '' || $oldSlugs === [] || ! $wasPublished) {
            return;
        }

        $record->unsetRelation('translations');
        $record->load('translations');

        if (! $this->isPubliclyVisible($record)) {
            return;
        }

        $newSlugs = $record->translations
            ->mapWithKeys(fn (Model $translation): array => [
                (string) $translation->getAttribute('locale') => (string) $translation->getAttribute('slug'),
            ])
            ->all();

        app(SlugHistoryService::class)->remember(
            $this->publicSlugPath,
            (string) $record->getKey(),
            $this->publicSlugPath,
            $oldSlugs,
            $newSlugs,
        );
    }

    private function isPubliclyVisible(Model $record): bool
    {
        if ($record->getAttribute('published_at') === null) {
            return false;
        }

        if (ContentStatus::valueOf($record->getAttribute('status')) !== ContentStatus::Published->value) {
            return false;
        }

        return ! array_key_exists('is_public', $record->getAttributes())
            || (bool) $record->getAttribute('is_public');
    }

    /**
     * @return array<string,mixed>
     */
    protected function recordPayload(Model $record, string $locale): array
    {
        $payload = ['id' => $record->getKey()];

        foreach ($this->fields() as $field) {
            $key = (string) $field['key'];
            $value = $record->getAttribute($key);

            if ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d');
            }

            if ($value === null && array_key_exists('default', $field)) {
                $value = $field['default'];
            }

            $payload[$key] = $value;
        }

        $payload['translations'] = [];
        $loaded = $record->relationLoaded('translations')
            ? $record->getRelation('translations')
            : $record->translations()->get();

        foreach ($this->locales as $code) {
            $translation = $loaded->firstWhere('locale', $code);
            $payload['translations'][$code] = [];

            foreach ($this->translationFields() as $field) {
                $key = (string) $field['key'];
                $payload['translations'][$code][$key] = $translation?->getAttribute($key) ?? '';
            }
        }

        return $payload;
    }

    /**
     * @return array<string,mixed>
     */
    protected function listRow(Model $record, string $locale): array
    {
        $translation = $record->translate($locale);
        $status = ContentStatus::valueOf($record->getAttribute('status'));

        return [
            'id' => $record->getKey(),
            'title' => $translation?->getAttribute('title') ?: '—',
            'status' => $status,
            'statusLabel' => ContentStatus::from($status)->label($locale),
            'visibility' => $record->getAttribute('is_public') ? 'public' : 'private',
            'order' => (int) $record->getAttribute('display_order'),
            'updatedAt' => $record->getAttribute('updated_at')?->toDateString(),
        ];
    }

    /**
     * @return list<array{key:string,label:array{ar:string,en:string}}>
     */
    protected function columns(): array
    {
        return [
            ['key' => 'title', 'label' => ['ar' => 'العنوان', 'en' => 'Title']],
            ['key' => 'statusLabel', 'label' => ['ar' => 'الحالة', 'en' => 'Status']],
            ['key' => 'visibility', 'label' => ['ar' => 'الظهور', 'en' => 'Visibility']],
            ['key' => 'order', 'label' => ['ar' => 'الترتيب', 'en' => 'Order']],
            ['key' => 'updatedAt', 'label' => ['ar' => 'آخر تحديث', 'en' => 'Updated']],
        ];
    }

    /**
     * @return array<string,bool>
     */
    protected function abilities(): array
    {
        $user = auth()->user();

        return [
            'create' => $user !== null && app(CmsAccess::class)->allows($user, $this->permissionPrefix.'.create'),
            'update' => $user !== null && app(CmsAccess::class)->allows($user, $this->permissionPrefix.'.update'),
            'delete' => $user !== null && app(CmsAccess::class)->allows($user, $this->permissionPrefix.'.delete'),
            'publish' => $user !== null && app(CmsAccess::class)->allows($user, $this->permissionPrefix.'.publish'),
            'unpublish' => $user !== null && app(CmsAccess::class)->allows($user, $this->permissionPrefix.'.unpublish'),
        ];
    }

    /**
     * @return list<array{value:string,label:array{ar:string,en:string}}>
     */
    protected function statusOptions(): array
    {
        return collect(ContentStatus::cases())
            ->map(fn (ContentStatus $status): array => [
                'value' => $status->value,
                'label' => [
                    'ar' => $status->label('ar'),
                    'en' => $status->label('en'),
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string,mixed>
     */
    protected function statusField(): array
    {
        return [
            'key' => 'status',
            'type' => 'select',
            'required' => true,
            'label' => ['ar' => 'الحالة', 'en' => 'Status'],
            'options' => $this->statusOptions(),
            'default' => ContentStatus::Draft->value,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function displayOrderField(): array
    {
        return [
            'key' => 'display_order',
            'type' => 'number',
            'label' => ['ar' => 'ترتيب العرض', 'en' => 'Display order'],
            'default' => 0,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function publicField(string $labelAr = 'متاح للنشر العام', string $labelEn = 'Publicly visible'): array
    {
        return [
            'key' => 'is_public',
            'type' => 'checkbox',
            'label' => ['ar' => $labelAr, 'en' => $labelEn],
            'default' => false,
            'help' => [
                'ar' => 'لن يظهر للعامة إلا إذا كان السجل منشوراً ومحدداً كعام.',
                'en' => 'Only visible publicly when the record is published and marked public.',
            ],
        ];
    }

    protected function flushPublicContent(): void
    {
        app(HomepageService::class)->flush();
        app(PublicContentService::class)->flush();
    }
}
