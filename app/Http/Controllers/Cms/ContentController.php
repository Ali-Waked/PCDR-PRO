<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Actions\TransitionContentStatus;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Services\AuditService;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use App\Services\SlugHistoryService;
use App\Services\SlugService;
use App\Services\TranslationSaver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

abstract class ContentController extends Controller
{
    protected function frontendResource(): string
    {
        return $this->uiResource !== '' ? $this->uiResource : $this->resource;
    }

    /**
     * Resolve an action to the permission namespace that actually owns the
     * module. Success stories share the homepage namespace and expose only the
     * permissions that already exist there.
     */
    protected function cmsPermission(string $action): string
    {
        return $this->resource.'.'.$action;
    }

    /**
     * Modules with a dedicated allowed-fields validation contract return their
     * form request here. The shared controller keeps its permissive inline
     * rules for every other content type.
     *
     * @return class-string<FormRequest>|null
     */
    protected function validationRequestClass(): ?string
    {
        return null;
    }

    /** @return list<string> */
    protected function editorTranslationFields(): array
    {
        return $this->editorTranslationFields !== [] ? $this->editorTranslationFields : $this->translationFields;
    }

    protected function translationColumn(string $field): string
    {
        return $this->translationColumnMap[$field] ?? $field;
    }

    /**
     * Convert canonical editor translations into the storage columns expected
     * by TranslationSaver. Unknown fields are discarded rather than written.
     *
     * @param  array<string, mixed>  $translations
     * @return array<string, array<string, mixed>>
     */
    protected function storageTranslations(array $translations): array
    {
        $storage = [];

        foreach ($translations as $locale => $values) {
            if (! is_array($values)) {
                continue;
            }

            $row = [];
            foreach ($this->editorTranslationFields() as $field) {
                if (! array_key_exists($field, $values)) {
                    continue;
                }

                $row[$this->translationColumn($field)] = $values[$field];
            }

            // Older integrations may still send storage-column names. They are
            // accepted only when explicitly declared by the module, and never
            // override a canonical value submitted by the rebuilt editor.
            foreach ($this->translationFields as $field) {
                if (array_key_exists($field, $values) && ! array_key_exists($field, $row)) {
                    $row[$field] = $values[$field];
                }
            }

            $storage[(string) $locale] = $row;
        }

        return $storage;
    }

    /** Modules without media fields can suppress the media option query. */
    protected function usesMediaOptions(): bool
    {
        return true;
    }

    /**
     * Public preview URLs keyed by locale. Modules that do not have a public
     * detail anchor return an empty map.
     *
     * @return array<string, string>
     */
    protected function previewUrls(string $locale, ?Model $record): array
    {
        return [];
    }

    /** @var class-string<Model> */
    protected string $modelClass;

    protected string $resource;

    protected string $label;

    protected string $routeBase;

    /** Translation group for the page heading. */
    protected string $pageTranslationKey = '';

    /**
     * Frontend resource key. A module may override this without changing its
     * authorization namespace.
     */
    protected string $uiResource = '';

    /** Non-empty for modules that require a dedicated audit trail. */
    protected string $auditPrefix = '';

    protected string $foreignKey;

    /**
     * Column that stores the publication workflow state. Projects keep their
     * lifecycle in `status` and therefore override this to `workflow_status`.
     */
    protected string $statusColumn = 'status';

    /**
     * Public route prefix used to build URL history, for example `news`.
     * Empty when the module has no public detail URL.
     */
    protected string $slugPath = '';

    /** Storage columns accepted by the shared translation saver. */
    /** @var list<string> */
    protected array $translationFields = [
        'title', 'slug', 'summary', 'body', 'seo_title', 'seo_description',
    ];

    /**
     * Canonical editor fields. Rebuilt editorial modules expose the same
     * bilingual contract even when their storage columns are legacy names.
     *
     * @var list<string>
     */
    protected array $editorTranslationFields = [];

    /** @var array<string, string> */
    protected array $translationColumnMap = [];

    /** @var array<string, string> */
    protected array $attributeColumnMap = [];

    /** @var array<string, mixed> */
    protected array $extraRules = [];

    /** @var list<string> */
    protected array $extraFillable = [];

    public function index(string $locale): Response
    {
        $this->authorizeCms($this->cmsPermission('view'));

        $request = request();
        $search = Str::limit(trim($request->string('search')->toString()), 120, '');
        $requestedStatus = $request->string('status')->toString();
        $status = in_array($requestedStatus, ContentStatus::values(), true) ? $requestedStatus : 'all';
        $sort = $request->string('sort')->toString();
        $sortColumns = $this->sortColumns();
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'updated_desc';

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $query = $class::query()->with($this->indexRelations());

        if ($search !== '') {
            $like = '%'.$search.'%';
            $fields = array_values(array_intersect(
                $this->translationFields,
                ['title', 'slug', 'short_title', 'summary', 'excerpt', 'description', 'body', 'objectives'],
            ));

            $query->whereHas('translations', function (Builder $translationQuery) use ($fields, $like): void {
                $translationQuery->where(function (Builder $fieldQuery) use ($fields, $like): void {
                    foreach ($fields as $index => $field) {
                        $fieldQuery->{$index === 0 ? 'where' : 'orWhere'}($field, 'like', $like);
                    }
                });
            });
        }

        if ($status !== 'all') {
            $query->where($this->statusColumn, $status);
        }

        $this->applyIndexFilters($query, $request);

        $this->applySort($query, $sort, $locale);
        $items = $query->paginate(20)->withQueryString();

        $filterOptions = $this->filterOptions($locale);
        $filters = [
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
        ];

        foreach ($filterOptions as $group) {
            $key = $group['key'];
            $value = $request->query($key);
            if (is_scalar($value) && trim((string) $value) !== '') {
                $filters[$key] = Str::limit(trim((string) $value), 120, '');
            }
        }

        $user = $request->user();
        $access = app(CmsAccess::class);

        $pageKey = $this->pageTranslationKey !== '' ? $this->pageTranslationKey : $this->resource;

        return Inertia::render('Cms/Content/Index', [
            'resource' => $this->frontendResource(),
            'label' => $this->label,
            'routeBase' => $this->routeBase,
            'pageTitle' => __("website.ui.cms_{$pageKey}_page.title", [], $locale),
            'pageDescription' => __("website.ui.cms_{$pageKey}_page.description", [], $locale),
            'items' => $items->through(fn (Model $item) => $this->indexItem($item, $locale))->items(),
            'pagination' => [
                'currentPage' => $items->currentPage(),
                'lastPage' => $items->lastPage(),
                'perPage' => $items->perPage(),
                'total' => $items->total(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
            ],
            'counts' => $this->statusCounts($class),
            'filters' => $filters,
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $case) => [
                'value' => $case->value,
                'label' => $case->label($locale),
                'description' => (string) __("website.ui.cms_content_page.transition_descriptions.{$case->value}", [], $locale),
            ])->all(),
            'sortOptions' => collect($sortColumns)->map(fn (array $definition, string $key) => [
                'value' => $key,
                'label' => __("website.ui.cms_content_page.sorts.{$key}", [], $locale),
            ])->values()->all(),
            'filterOptions' => $filterOptions,
            'transitions' => $this->indexTransitions($locale),
            'can' => [
                'view' => true,
                'create' => $user !== null && $access->allows($user, $this->cmsPermission('create')),
                'update' => $user !== null && $access->allows($user, $this->cmsPermission('update')),
                'delete' => $user !== null && $access->allows($user, $this->cmsPermission('delete')),
                'publish' => $user !== null && $access->allows($user, $this->cmsPermission('publish')),
                'unpublish' => $user !== null && $access->allows($user, $this->cmsPermission('unpublish')),
            ],
        ]);
    }

    public function create(string $locale): Response
    {
        $this->authorizeCms($this->cmsPermission('create'));

        return $this->editResponse($locale, null);
    }

    public function store(string $locale, Request $request): RedirectResponse
    {
        $this->authorizeCms($this->cmsPermission('create'));
        $data = $this->validateContent($request);
        $this->authorizeSaveStatus(ContentStatus::from($data['status']));
        $data = $this->prepareData($data, null);
        $data['translations'] = $this->assignSlugs($data['translations'] ?? []);

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $record = new $class;
        $record->fill($this->attributes($data));
        $record->save();

        app(TranslationSaver::class)->sync($record, $data['translations'], $this->translationFields, $this->foreignKey);
        $this->afterSave($record, $data);
        $this->revision($record, $request, 'created');
        $this->recordAudit('created', $record, null, ['status' => $data['status']]);
        $this->flushPublicContent();

        return to_route($this->routeBase.'.edit', ['locale' => $locale, 'content' => $record->getKey()])
            ->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function edit(string $locale, int $content): Response
    {
        $this->authorizeCms($this->cmsPermission('view'));

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $record = $class::query()->with('translations')->findOrFail($content);

        return $this->editResponse($locale, $record);
    }

    public function update(string $locale, Request $request, int $content): RedirectResponse
    {
        $this->authorizeCms($this->cmsPermission('update'));
        $data = $this->validateContent($request);

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $record = $class::query()->findOrFail($content);
        $this->authorizeUpdateStatus(ContentStatus::from($data['status']), $record);
        $before = $this->auditSnapshot($record);
        $oldSlugs = $this->slugSnapshot($record);
        $wasPublished = $record->getAttribute('published_at') !== null;
        $data = $this->prepareData($data, $record);
        $data['translations'] = $this->assignSlugs($data['translations'] ?? [], $record);
        $attributes = $this->attributes($data);
        if (! $this->savesStatusOnUpdate()) {
            unset($attributes[$this->statusColumn]);
        }
        $record->fill($attributes);
        $record->save();

        app(TranslationSaver::class)->sync($record, $data['translations'], $this->translationFields, $this->foreignKey);
        $this->rememberSlugChanges($record, $oldSlugs, $wasPublished);
        $this->afterSave($record, $data);
        $this->revision($record, $request, 'updated');
        $this->recordAudit('updated', $record, $before, $this->auditSnapshot($record));
        $this->flushPublicContent();

        return back()->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function destroy(string $locale, int $content): RedirectResponse
    {
        $this->authorizeCms($this->cmsPermission('delete'));

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $record = $class::query()->findOrFail($content);

        abort_if((bool) ($record->is_system ?? false), 403, __('website.cms.system_page_protected'));

        $before = $this->auditSnapshot($record);
        $record->delete();
        $this->recordAudit('deleted', $record, $before);
        $this->flushPublicContent();

        return to_route($this->routeBase.'.index', ['locale' => $locale])
            ->with('flash', ['success' => __('website.cms.archived')]);
    }

    public function status(string $locale, Request $request, int $content): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', ContentStatus::values())],
        ]);

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $record = $class::query()->findOrFail($content);
        $target = ContentStatus::from($validated['status']);
        $current = ContentStatus::from(ContentStatus::valueOf($record->workflow_status ?? $record->status));
        $before = ['status' => $current->value];

        $this->authorizeCms($this->transitionPermission($current, $target));

        app(TransitionContentStatus::class)->handle(
            $record,
            $target,
            $request->user(),
        );

        $this->recordAudit('status_changed', $record, $before, ['status' => $target->value]);
        $this->flushPublicContent();

        return back()->with('flash', ['success' => __('website.cms.status_updated')]);
    }

    protected function transitionPermission(ContentStatus $current, ContentStatus $target): string
    {
        return match (true) {
            $target === ContentStatus::Published => $this->cmsPermission('publish'),
            $current === ContentStatus::Published
                && in_array($target, [ContentStatus::Draft, ContentStatus::Archived], true) => $this->cmsPermission('unpublish'),
            default => $this->cmsPermission('update'),
        };
    }

    /**
     * Creating a record is not a workflow transition, but it must not be a
     * shortcut around publish permissions.
     */
    protected function authorizeSaveStatus(ContentStatus $target): void
    {
        if ($target === ContentStatus::Draft) {
            return;
        }

        $this->authorizeCms($this->transitionPermission(ContentStatus::Draft, $target));
    }

    /**
     * Authoritative CMS records feed public homepage sections, so every write
     * must invalidate both the homepage snapshot and the derived goals cache.
     */
    protected function flushPublicContent(): void
    {
        app(HomepageService::class)->flush();
        PublicContentService::forgetGoalsCache();
    }

    /** @param mixed $before @param mixed $after */
    protected function recordAudit(string $action, Model $record, $before = null, $after = null): void
    {
        if ($this->auditPrefix === '') {
            return;
        }

        app(AuditService::class)->record(
            $this->auditPrefix.'.'.$action,
            $this->resource,
            (string) $record->getKey(),
            $before,
            $after,
        );
    }

    /** @return array<string, mixed> */
    protected function auditSnapshot(Model $record): array
    {
        return [
            'title' => $record->t('title'),
            'status' => ContentStatus::valueOf($record->getAttribute($this->statusColumn)),
        ];
    }

    /**
     * Sort keys exposed to the content list. Title sorting is resolved against
     * the current translation by applyTranslationTitleSort().
     *
     * @return array<string, array{0: string, 1: string}>
     */
    protected function sortColumns(): array
    {
        return [
            'updated_desc' => ['updated_at', 'desc'],
            'updated_asc' => ['updated_at', 'asc'],
            'created_desc' => ['created_at', 'desc'],
            'published_desc' => ['published_at', 'desc'],
            'title_asc' => ['title', 'asc'],
            'title_desc' => ['title', 'desc'],
        ];
    }

    /** @return list<string> */
    protected function indexRelations(): array
    {
        return ['translations'];
    }

    protected function applyIndexFilters(Builder $query, Request $request): void
    {
        //
    }

    protected function applySort(Builder $query, string $sort, string $locale): void
    {
        if ($sort === 'title_asc' || $sort === 'title_desc') {
            $this->applyTranslationTitleSort($query, $sort, $locale);

            return;
        }

        $columns = $this->sortColumns();
        [$column, $direction] = $columns[$sort] ?? $columns['updated_desc'];
        $keyName = $query->getModel()->getKeyName();

        $query->orderBy($column, $direction)->orderByDesc($keyName);
    }

    private function applyTranslationTitleSort(Builder $query, string $sort, string $locale): void
    {
        $model = $query->getModel();
        $related = $model->translations()->getRelated();
        $table = $related->getTable();
        $keyName = $model->getKeyName();
        $direction = $sort === 'title_asc' ? 'asc' : 'desc';

        $subQuery = $related->newQuery()
            ->select($table.'.title')
            ->whereColumn($table.'.'.$this->foreignKey, $model->getTable().'.'.$keyName)
            ->where(function (Builder $localeQuery) use ($table, $locale): void {
                $localeQuery->where($table.'.locale', $locale)
                    ->orWhere($table.'.locale', config('website.fallback_locale', 'en'));
            })
            ->orderByRaw('case when '.$table.'.locale = ? then 0 else 1 end', [$locale])
            ->limit(1);

        $query->orderByRaw('('.$subQuery->toSql().') '.$direction, $subQuery->getBindings());
    }

    /** @return array<string, mixed> */
    protected function indexItem(Model $item, string $locale): array
    {
        $summary = $item->t('summary', $locale) ?: $item->t('summary');
        if (trim((string) $summary) === '') {
            $summary = $item->t('excerpt', $locale) ?: $item->t('excerpt');
        }

        $status = ContentStatus::valueOf($item->getAttribute($this->statusColumn));

        return [
            'id' => $item->getKey(),
            'title' => $item->t('title', $locale) ?: $item->t('title'),
            'summary' => Str::limit(strip_tags((string) $summary), 160),
            'status' => $status,
            'publishedAt' => $item->published_at?->toDateString(),
            'updatedAt' => $item->updated_at?->toDateString(),
            'locales' => $item->availableLocales(),
        ];
    }

    /** @return list<array{key: string, label: string, options: list<array{value: string|int, label: string}>}> */
    protected function filterOptions(string $locale): array
    {
        return [];
    }

    /**
     * Permission-aware transitions from the graph actually used by
     * TransitionContentStatus. This keeps list and form controls from offering
     * states the server would reject.
     *
     * @return array<string, list<array{value: string, label: string, description: string, permission: string, allowed: bool, confirmation: string|null}>>
     */
    protected function indexTransitions(string $locale): array
    {
        $graph = config('cms.transitions', []);
        $user = auth()->user();
        $access = app(CmsAccess::class);
        $actions = [];

        foreach (ContentStatus::cases() as $current) {
            $actions[$current->value] = [];

            foreach ($graph[$current->value] ?? [] as $targetValue) {
                $target = ContentStatus::tryFrom($targetValue);
                if ($target === null) {
                    continue;
                }

                $permission = $this->transitionPermission($current, $target);
                if ($user === null || ! $access->allows($user, $permission)) {
                    continue;
                }

                $actions[$current->value][] = [
                    'value' => $target->value,
                    'label' => $target->label($locale),
                    'description' => (string) __("website.ui.cms_content_page.transition_descriptions.{$target->value}", [], $locale),
                    'permission' => $permission,
                    'allowed' => true,
                    'confirmation' => match (true) {
                        $target === ContentStatus::Published => 'publish',
                        $target === ContentStatus::Archived => 'archive',
                        $current === ContentStatus::Published => 'reverse',
                        default => null,
                    },
                ];
            }
        }

        return $actions;
    }

    /** @return array<string, mixed> */
    protected function recordAttributes(Model $record): array
    {
        $attributes = $record->only($this->extraFillable);

        foreach ($this->attributeColumnMap as $canonical => $column) {
            if (array_key_exists($column, $attributes)) {
                $attributes[$canonical] = $attributes[$column];
            }
        }

        return $attributes;
    }

    /**
     * Last chance to normalize validated input before model attributes are
     * built. Modules with no published_at field use this to derive it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepareData(array $data, ?Model $record = null): array
    {
        if (isset($data['translations']) && is_array($data['translations'])) {
            $data['translations'] = $this->storageTranslations($data['translations']);
        }

        return $data;
    }

    /**
     * Modules with a single direct visibility switch persist status from the
     * edit form. Other content types keep status changes in the transition
     * endpoint so the workflow graph cannot be bypassed.
     */
    protected function savesStatusOnUpdate(): bool
    {
        return false;
    }

    protected function authorizeUpdateStatus(ContentStatus $target, ?Model $record): void
    {
        //
    }

    /** @return array<string, mixed> */
    protected function validateContent(Request $request): array
    {
        $formRequestClass = $this->validationRequestClass();

        if ($formRequestClass !== null) {
            /** @var FormRequest $formRequest */
            $formRequest = FormRequest::createFrom($request, app($formRequestClass));
            $formRequest->validateResolved();

            return $formRequest->validated();
        }

        return $request->validate(array_merge([
            'status' => ['required', 'in:'.implode(',', ContentStatus::values())],
            'published_at' => ['nullable', 'date'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.title' => ['required', 'string', 'max:255'],
            'translations.*.slug' => ['nullable', 'string', 'max:180'],
            'translations.*.summary' => ['nullable', 'string', 'max:1000'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:1000'],
            'translations.*.body' => ['nullable', 'string', 'max:100000'],
            'translations.*.description' => ['nullable', 'string', 'max:100000'],
            'translations.*.objectives' => ['nullable', 'string', 'max:20000'],
            'translations.*.target_groups' => ['nullable', 'string', 'max:20000'],
            'translations.*.geographic_coverage' => ['nullable', 'string', 'max:255'],
            'translations.*.seo_title' => ['nullable', 'string', 'max:255'],
            'translations.*.seo_description' => ['nullable', 'string', 'max:500'],
            'translations.*.short_title' => ['nullable', 'string', 'max:120'],
        ], $this->extraRules));
    }

    /** @param class-string<Model> $class @return array<string, int> */
    private function statusCounts(string $class): array
    {
        $counts = ['all' => $class::query()->count()];

        foreach (ContentStatus::cases() as $status) {
            $counts[$status->value] = $class::query()
                ->where($this->statusColumn, $status->value)
                ->count();
        }

        return $counts;
    }

    /** @param array<string, mixed> $data */
    protected function attributes(array $data): array
    {
        $attributes = [
            $this->statusColumn => $data['status'],
            'published_at' => $data['published_at'] ?? null,
            'display_order' => $data['display_order'] ?? 0,
        ];

        foreach ($this->extraFillable as $field) {
            $source = array_search($field, $this->attributeColumnMap, true);
            $source = $source === false ? $field : (string) $source;

            if (array_key_exists($source, $data)) {
                $attributes[$field] = $data[$source];
            } elseif (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        return $attributes;
    }

    /** @param array<string, mixed> $data */
    protected function afterSave(Model $record, array $data): void
    {
        //
    }

    protected function revision(Model $record, Request $request, string $note): void
    {
        $payload = [];
        foreach ($record->translations()->get() as $translation) {
            $payload[$translation->locale] = ['title' => $translation->getAttribute('title')];
        }

        ContentRevision::create([
            'revisionable_type' => $record->getMorphClass(),
            'revisionable_id' => $record->getKey(),
            'locale' => app()->getLocale(),
            'title' => $record->t('title'),
            'status' => ContentStatus::valueOf($record->workflow_status ?? $record->status, ''),
            'payload' => $payload,
            'actor_id' => $request->user()?->id,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    protected function authorizeCms(string $permission): void
    {
        abort_unless(
            auth()->check() && app(CmsAccess::class)->allows(auth()->user(), $permission),
            403,
        );
    }

    /**
     * Normalize submitted slugs and generate automatic values through the
     * centralized service. The translation saver repeats this defensively.
     *
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function assignSlugs(array $translations, ?Model $record = null): array
    {
        if (! in_array('slug', $this->translationFields, true) || $translations === []) {
            return $translations;
        }

        /** @var class-string<Model> $class */
        $class = $this->modelClass;
        $related = (new $class)->translations()->getRelated();

        return app(SlugService::class)->assignForTranslations(
            $translations,
            $related::class,
            $this->foreignKey,
            $record?->getKey(),
            config('website.locales', ['ar', 'en']),
        );
    }

    /**
     * Current per-locale slugs, captured before an update for URL history.
     *
     * @return array<string, string>
     */
    private function slugSnapshot(Model $record): array
    {
        if ($this->slugPath === '' || ! in_array('slug', $this->translationFields, true)) {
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
        if ($this->slugPath === '' || $oldSlugs === [] || ! $wasPublished) {
            return;
        }

        $record->unsetRelation('translations');
        $record->load('translations');

        if ($record->getAttribute('published_at') === null) {
            return;
        }

        $newSlugs = $record->translations
            ->mapWithKeys(fn (Model $translation): array => [
                (string) $translation->getAttribute('locale') => (string) $translation->getAttribute('slug'),
            ])
            ->all();

        app(SlugHistoryService::class)->remember(
            $this->slugPath,
            (string) $record->getKey(),
            $this->slugPath,
            $oldSlugs,
            $newSlugs,
        );
    }

    private function editResponse(string $locale, ?Model $record): Response
    {
        $locales = config('website.locales', ['ar', 'en']);
        $translations = [];
        foreach ($locales as $code) {
            $translation = $record?->translations->firstWhere('locale', $code);
            foreach ($this->editorTranslationFields() as $field) {
                $translations[$code][$field] = $translation?->getAttribute($this->translationColumn($field)) ?? '';
            }
        }

        $revisions = [];
        if ($record !== null) {
            $revisions = ContentRevision::query()
                ->with('actor:id,name')
                ->where('revisionable_type', $record->getMorphClass())
                ->where('revisionable_id', $record->getKey())
                ->latest('created_at')
                ->limit(10)
                ->get(['id', 'locale', 'status', 'note', 'created_at', 'actor_id'])
                ->map(fn (ContentRevision $revision): array => [
                    'id' => $revision->getKey(),
                    'locale' => $revision->locale,
                    'status' => ContentStatus::valueOf($revision->status),
                    'note' => $revision->note,
                    'created_at' => $revision->created_at?->toIso8601String(),
                    'actor' => $revision->actor?->name
                        ?: (string) __('website.ui.cms_unknown_actor', [], $locale),
                ])
                ->all();
        }

        $user = auth()->user();
        $access = app(CmsAccess::class);

        $pageKey = $this->pageTranslationKey !== '' ? $this->pageTranslationKey : $this->resource;

        return Inertia::render('Cms/Content/Edit', [
            'resource' => $this->frontendResource(),
            'label' => $this->label,
            'routeBase' => $this->routeBase,
            'pageTitle' => __("website.ui.cms_{$pageKey}_page.title", [], $locale),
            'pageDescription' => __("website.ui.cms_{$pageKey}_page.description", [], $locale),
            'record' => $record ? [
                'id' => $record->getKey(),
                'title' => $record->t('title', $locale) ?: $record->t('title'),
                'status' => ContentStatus::valueOf($record->getAttribute($this->statusColumn)),
                'publishedAt' => $record->published_at?->toDateString(),
                'displayOrder' => $record->display_order,
                'attributes' => $this->recordAttributes($record),
            ] : null,
            'translations' => $translations,
            'publicPath' => $this->slugPath,
            'locales' => array_values($locales),
            'activeLocale' => in_array($locale, $locales, true) ? $locale : ($locales[0] ?? 'ar'),
            'statuses' => collect(ContentStatus::cases())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label($locale),
            ])->all(),
            'revisions' => $revisions,
            'previewUrls' => $this->previewUrls($locale, $record),
            'options' => array_merge([
                'media' => $this->usesMediaOptions() ? $this->mediaOptions() : [],
            ], $this->options($locale)),
            'transitions' => $this->indexTransitions($locale),
            'can' => [
                'view' => true,
                'create' => $user !== null && $access->allows($user, $this->cmsPermission('create')),
                'update' => $user !== null && $access->allows($user, $this->cmsPermission('update')),
                'delete' => $user !== null && $access->allows($user, $this->cmsPermission('delete')),
                'publish' => $user !== null && $access->allows($user, $this->cmsPermission('publish')),
                'unpublish' => $user !== null && $access->allows($user, $this->cmsPermission('unpublish')),
            ],
        ]);
    }

    /** @return list<array{id: int, name: string, url: string, alt: string, type: string, restricted: bool, size: string}> */
    protected function mediaOptions(): array
    {
        if (! auth()->check() || ! app(CmsAccess::class)->allows(auth()->user(), 'media.view')) {
            return [];
        }

        return Media::query()
            ->with('translations')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Media $media) => [
                'id' => $media->id,
                'name' => $media->original_name,
                'url' => $media->is_restricted
                    ? URL::temporarySignedRoute(
                        'public.media.download',
                        now()->addMinutes(30),
                        ['locale' => app()->getLocale(), 'uuid' => $media->uuid],
                    )
                    : $media->url(),
                'alt' => $media->t('alt_text', app()->getLocale()),
                'type' => $media->type->value,
                'kind' => $media->kind()->value,
                'extension' => strtolower((string) $media->extension) ?: ($media->kind()->extensions()[0] ?? ''),
                'restricted' => $media->is_restricted,
                'size' => $media->humanSize(),
            ])
            ->all();
    }

    /** @return array<string, mixed> */
    protected function options(string $locale): array
    {
        return [];
    }
}
