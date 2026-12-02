<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ContentStatus;
use App\Http\Requests\Cms\PillarRequest;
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

final class PillarController extends ContentController
{
    protected string $modelClass = StrategicPillar::class;

    protected string $resource = 'pillars';

    protected string $label = 'Strategic goals';

    protected string $routeBase = 'cms.pillars';

    protected string $pageTranslationKey = 'pillars';

    protected string $foreignKey = 'strategic_pillar_id';

    /** @var list<string> */
    protected array $translationFields = ['title', 'description'];

    /** @return class-string<PillarRequest> */
    protected function validationRequestClass(): ?string
    {
        return PillarRequest::class;
    }

    protected function usesMediaOptions(): bool
    {
        return false;
    }

    /** @return array<string, string> */
    protected function previewUrls(string $locale, ?Model $record): array
    {
        if ($record === null) {
            return [];
        }

        $urls = [];
        foreach (config('website.locales', ['ar', 'en']) as $code) {
            $urls[(string) $code] = route('public.about.objectives', ['locale' => $code])
                .'#goal-'.$record->getKey();
        }

        return $urls;
    }

    /**
     * Strategic goals expose a single visibility toggle, so published_at is
     * derived from status instead of being accepted from the form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepareData(array $data, ?Model $record = null): array
    {
        $published = ContentStatus::valueOf($data['status']) === ContentStatus::Published->value;
        $data['published_at'] = $published
            ? ($record?->published_at?->toDateTimeString() ?? now()->toDateTimeString())
            : null;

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
        $this->flushStrategicGoalCaches();
    }

    /**
     * Dedicated, backend-filtered index for the strategic goals page.
     */
    public function index(string $locale): Response
    {
        $this->authorizeCms($this->resource.'.view');

        $request = request();
        $search = trim((string) $request->query('search', ''));
        $requestedStatus = (string) $request->query('status', 'all');
        $status = in_array($requestedStatus, ['all', ContentStatus::Draft->value, ContentStatus::Published->value], true)
            ? $requestedStatus
            : 'all';

        $query = StrategicPillar::query()->with('translations');

        if ($search !== '') {
            $query->search($search);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $items = $query->orderBy('display_order')->orderBy('id')->paginate(12)->withQueryString();

        $access = app(CmsAccess::class);
        $user = $request->user();

        return Inertia::render('Cms/Pillars/Index', [
            'resource' => $this->resource,
            'label' => $this->label,
            'routeBase' => $this->routeBase,
            'pageTitle' => __("website.ui.cms_{$this->pageTranslationKey}_page.title", [], $locale),
            'pageDescription' => __("website.ui.cms_{$this->pageTranslationKey}_page.description", [], $locale),
            'items' => $items->through(function (StrategicPillar $item) use ($locale): array {
                return [
                    'id' => $item->getKey(),
                    'order' => (int) $item->display_order,
                    'title' => $item->t('title', $locale) ?: $item->t('title'),
                    'description' => Str::limit(strip_tags((string) ($item->t('description', $locale) ?: $item->t('description'))), 160),
                    'status' => ContentStatus::valueOf($item->status),
                    'locales' => $item->availableLocales(),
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
                'links' => $items->linkCollection()
                    ->map(fn (array $link): array => [
                        'url' => $link['url'],
                        'label' => strip_tags((string) $link['label']),
                        'active' => (bool) $link['active'],
                    ])->all(),
            ],
            'counts' => $this->statusCounts(),
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => $this->statusOptions($locale),
            'can' => [
                'view' => true,
                'create' => $user !== null && $access->allows($user, $this->resource.'.create'),
                'update' => $user !== null && $access->allows($user, $this->resource.'.update'),
                'delete' => $user !== null && $access->allows($user, $this->resource.'.delete'),
                'publish' => $user !== null && $access->allows($user, $this->resource.'.publish'),
                'unpublish' => $user !== null && $access->allows($user, $this->resource.'.unpublish'),
            ],
        ]);
    }

    /**
     * Direct published/hidden switch for goals. It deliberately bypasses the
     * editorial workflow graph used by other CMS content types.
     */
    public function status(string $locale, Request $request, int $content): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([ContentStatus::Draft->value, ContentStatus::Published->value])],
        ]);

        /** @var StrategicPillar $record */
        $record = StrategicPillar::query()->findOrFail($content);
        $target = ContentStatus::from($validated['status']);
        $current = ContentStatus::from(ContentStatus::valueOf($record->status));

        if ($target === $current) {
            return back()->with('flash', ['success' => __('website.cms.status_updated')]);
        }

        $this->authorizeCms($target === ContentStatus::Published
            ? $this->resource.'.publish'
            : $this->resource.'.unpublish');

        $before = ['status' => $current->value];
        $record->forceFill([
            'status' => $target,
            'published_at' => $target === ContentStatus::Published
                ? ($record->published_at ?? now())
                : null,
        ])->save();

        $this->revision($record, $request, 'status_changed');
        $this->recordAudit('status_changed', $record, $before, ['status' => $target->value]);
        $this->flushStrategicGoalCaches();

        return back()->with('flash', ['success' => __('website.cms.status_updated')]);
    }

    public function reorder(string $locale, Request $request): RedirectResponse
    {
        $this->authorizeCms($this->resource.'.update');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'distinct'],
            'ids.*' => ['required', 'integer', Rule::exists('strategic_pillars', 'id')],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach (array_values($validated['ids']) as $index => $id) {
                StrategicPillar::query()->whereKey($id)->update(['display_order' => $index + 1]);
            }
        });

        $this->flushStrategicGoalCaches();

        return back()->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function destroy(string $locale, int $content): RedirectResponse
    {
        $response = parent::destroy($locale, $content);
        $this->flushStrategicGoalCaches();

        return $response;
    }

    private function flushStrategicGoalCaches(): void
    {
        PublicContentService::forgetGoalsCache();
        app(HomepageService::class)->flush();
    }

    /** @return array<string, int> */
    private function statusCounts(): array
    {
        return [
            'all' => StrategicPillar::query()->count(),
            ContentStatus::Draft->value => StrategicPillar::query()
                ->where('status', ContentStatus::Draft->value)
                ->count(),
            ContentStatus::Published->value => StrategicPillar::query()
                ->where('status', ContentStatus::Published->value)
                ->count(),
        ];
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    private function statusOptions(string $locale): array
    {
        return [
            [
                'value' => ContentStatus::Draft->value,
                'label' => ContentStatus::Draft->label($locale),
                'description' => (string) __('website.ui.cms_goals_page.status_descriptions.draft', [], $locale),
            ],
            [
                'value' => ContentStatus::Published->value,
                'label' => ContentStatus::Published->label($locale),
                'description' => (string) __('website.ui.cms_goals_page.status_descriptions.published', [], $locale),
            ],
        ];
    }
}
