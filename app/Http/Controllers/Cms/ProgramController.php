<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ContentStatus;
use App\Http\Requests\Cms\ProgramRequest;
use App\Models\HomepageSection;
use App\Models\Program;
use App\Models\StrategicPillar;
use App\Services\CmsAccess;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ProgramController extends ContentController
{
    protected string $modelClass = Program::class;

    protected string $resource = 'programs';

    protected string $label = 'Programs';

    protected string $routeBase = 'cms.programs';

    protected string $pageTranslationKey = 'programs';

    protected string $foreignKey = 'program_id';

    /** @var list<string> */
    protected array $translationFields = [
        'title', 'slug', 'summary', 'objectives', 'target_groups',
        'activities', 'expected_results', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $extraFillable = ['strategic_pillar_id', 'cover_media_id', 'is_featured'];

    /** @return class-string<ProgramRequest> */
    protected function validationRequestClass(): ?string
    {
        return ProgramRequest::class;
    }

    protected function usesMediaOptions(): bool
    {
        return true;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function prepareData(array $data, ?Model $record = null): array
    {
        $published = ContentStatus::valueOf($data['status']) === ContentStatus::Published->value;
        $data['published_at'] = $published
            ? ($record?->published_at?->toDateTimeString() ?? now()->toDateTimeString())
            : null;

        foreach (['ar', 'en'] as $locale) {
            $title = trim((string) data_get($data, "translations.$locale.title", ''));
            $slug = trim((string) data_get($data, "translations.$locale.slug", ''));
            if ($slug === '' && $title !== '') {
                data_set($data, "translations.$locale.slug", $this->makeSlug($title, $locale, $record?->getKey()));
            }
        }

        return $data;
    }

    protected function savesStatusOnUpdate(): bool
    {
        return true;
    }

    protected function authorizeUpdateStatus(ContentStatus $target, ?Model $record): void
    {
        if ($record === null) {
            return;
        }

        $current = ContentStatus::from(ContentStatus::valueOf($record->status));
        if ($target === $current) {
            return;
        }

        $this->authorizeCms($target === ContentStatus::Published
            ? $this->resource.'.publish'
            : $this->resource.'.unpublish');
    }

    protected function afterSave(Model $record, array $data): void
    {
        $this->flushProgramCaches();
    }

    public function destroy(string $locale, int $content): RedirectResponse
    {
        $response = parent::destroy($locale, $content);
        $this->flushProgramCaches();

        return $response;
    }

    public function reorder(string $locale, Request $request): RedirectResponse
    {
        $this->authorizeCms($this->resource.'.update');

        $validated = $request->validate([
            'ids' => ['nullable', 'array', 'min:1', 'distinct'],
            'ids.*' => ['integer', Rule::exists('programs', 'id')],
            'order' => ['nullable', 'array', 'min:1'],
            'order.*.id' => ['required_with:order', 'integer', Rule::exists('programs', 'id')],
            'order.*.display_order' => ['required_with:order', 'integer', 'min:0', 'max:100000'],
        ]);

        $ids = $validated['ids'] ?? null;
        $order = $validated['order'] ?? null;

        DB::transaction(function () use ($ids, $order): void {
            if (is_array($ids)) {
                foreach (array_values($ids) as $index => $id) {
                    Program::query()->whereKey($id)->update(['display_order' => $index + 1]);
                }

                return;
            }

            foreach ((array) $order as $item) {
                Program::query()->whereKey($item['id'])->update(['display_order' => (int) $item['display_order']]);
            }
        });

        $this->flushProgramCaches();

        return back()->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function status(string $locale, Request $request, int $content): RedirectResponse
    {
        $response = parent::status($locale, $request, $content);
        $this->flushProgramCaches();

        return $response;
    }

    protected function flushProgramCaches(): void
    {
        app(HomepageService::class)->flush();
        app(PublicContentService::class)->flush();
    }

    public function index(string $locale): Response
    {
        $this->authorizeCms($this->resource.'.view');

        $request = request();
        $search = trim((string) $request->query('search', ''));
        $requestedStatus = (string) $request->query('status', 'all');
        $status = in_array($requestedStatus, ['all', ContentStatus::Draft->value, ContentStatus::Published->value], true)
            ? $requestedStatus
            : 'all';

        $query = Program::query()->with(['translations', 'strategicPillar.translations', 'cover.translations']);

        if ($search !== '') {
            $query->search($search);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $items = $query->orderBy('display_order')->orderBy('id')->paginate(20)->withQueryString();
        $access = app(CmsAccess::class);
        $user = $request->user();

        $section = HomepageSection::query()->where('key', 'programs')->with('translations')->first();

        return Inertia::render('Cms/Programs/Index', [
            'resource' => $this->resource,
            'label' => $this->label,
            'routeBase' => $this->routeBase,
            'pageTitle' => $locale === 'ar' ? 'البرامج' : 'Programs',
            'pageDescription' => $locale === 'ar'
                ? 'إدارة البرامج التنفيذية المعروضة في الموقع والصفحة الرئيسية.'
                : 'Manage executive programs displayed on the website and homepage.',
            'section' => $section ? [
                'key' => $section->key,
                'enabled' => (bool) $section->is_enabled,
                'display_limit' => $section->display_limit ?? 8,
                'translations' => [
                    'ar' => [
                        'eyebrow' => $section->translate('ar')?->eyebrow ?? '',
                        'title' => $section->translate('ar')?->title ?? '',
                    ],
                    'en' => [
                        'eyebrow' => $section->translate('en')?->eyebrow ?? '',
                        'title' => $section->translate('en')?->title ?? '',
                    ],
                ],
            ] : null,
            'items' => $items->through(function (Program $item) use ($locale): array {
                return [
                    'id' => $item->getKey(),
                    'order' => (int) $item->display_order,
                    'title' => $item->t('title', $locale) ?: $item->t('title'),
                    'description' => Str::limit(strip_tags((string) ($item->t('summary', $locale) ?: $item->t('summary'))), 160),
                    'status' => ContentStatus::valueOf($item->status),
                    'locales' => $item->availableLocales(),
                    'isFeatured' => (bool) $item->is_featured,
                    'coverUrl' => $item->cover?->url(),
                    'strategicPillar' => $item->strategicPillar?->t('title', $locale) ?: $item->strategicPillar?->t('title'),
                    'updatedAt' => $item->updated_at?->toDateString(),
                ];
            })->items(),
            'pagination' => [
                'currentPage' => $items->currentPage(),
                'lastPage' => $items->lastPage(),
                'perPage' => $items->perPage(),
                'total' => $items->total(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'can' => [
                'view' => $user !== null && $access->allows($user, 'programs.view'),
                'create' => $user !== null && $access->allows($user, 'programs.create'),
                'update' => $user !== null && $access->allows($user, 'programs.update'),
                'delete' => $user !== null && $access->allows($user, 'programs.delete'),
                'publish' => $user !== null && $access->allows($user, 'programs.publish'),
                'reorder' => $user !== null && $access->allows($user, 'programs.reorder'),
            ],
            'createUrl' => route('cms.programs.create', ['locale' => $locale]),
        ]);
    }

    public function create(string $locale): Response
    {
        $this->authorizeCms($this->resource.'.create');

        return Inertia::render('Cms/Programs/Edit', $this->formPayload($locale, new Program));
    }

    public function edit(string $locale, int|string $content): Response
    {
        $this->authorizeCms($this->resource.'.view');

        $program = Program::query()->with('translations')->findOrFail($content);

        return Inertia::render('Cms/Programs/Edit', $this->formPayload($locale, $program));
    }

    /** @return array<string, mixed> */
    protected function formPayload(string $locale, Program $program): array
    {
        $access = app(CmsAccess::class);
        $user = request()->user();

        return [
            'resource' => $this->resource,
            'label' => $this->label,
            'routeBase' => $this->routeBase,
            'pageTitle' => $locale === 'ar' ? 'برنامج' : 'Program',
            'record' => [
                'id' => $program->exists ? $program->getKey() : null,
                'status' => ContentStatus::valueOf($program->status ?? ContentStatus::Draft),
                'display_order' => (int) ($program->display_order ?? 0),
                'strategic_pillar_id' => $program->strategic_pillar_id,
                'cover_media_id' => $program->cover_media_id,
                'is_featured' => (bool) $program->is_featured,
                'translations' => [
                    'ar' => $this->translationPayload($program, 'ar'),
                    'en' => $this->translationPayload($program, 'en'),
                ],
            ],
            'strategicPillars' => StrategicPillar::query()->with('translations')->orderBy('display_order')->orderBy('id')->get()
                ->map(fn (StrategicPillar $pillar) => [
                    'id' => $pillar->getKey(),
                    'title' => $pillar->t('title', $locale) ?: $pillar->t('title'),
                ])->values()->all(),
            'media' => $this->mediaOptions(),
            'can' => [
                'create' => $user !== null && $access->allows($user, 'programs.create'),
                'update' => $user !== null && $access->allows($user, 'programs.update'),
                'delete' => $user !== null && $access->allows($user, 'programs.delete'),
                'publish' => $user !== null && $access->allows($user, 'programs.publish'),
            ],
        ];
    }

    /** @return array<string, string> */
    private function translationPayload(Program $program, string $locale): array
    {
        $translation = $program->translate($locale);

        $payload = [];
        foreach ($this->translationFields as $field) {
            $payload[$field] = (string) ($translation?->getAttribute($field) ?? '');
        }

        return $payload;
    }

    private function makeSlug(string $title, string $locale, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = $locale === 'ar' ? 'program' : 'program';
        }
        $slug = $base;
        $n = 2;
        while (Program::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale)->where('slug', $slug))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
