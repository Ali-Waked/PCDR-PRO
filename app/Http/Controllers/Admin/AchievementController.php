<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AchievementMetric;
use App\Models\AchievementYear;
use App\Services\AchievementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AchievementController extends Controller
{
    public function __construct(private readonly AchievementService $achievements) {}

    public function index(): Response
    {
        $years = $this->achievements->adminYears();

        return Inertia::render('Admin/Achievements/Index', [
            'years' => $years->map(fn (AchievementYear $year) => $this->yearPayload($year))->values(),
            'summary' => $this->achievements->summary(),
            'reportTypes' => $this->reportTypes(),
            'statuses' => $this->statuses(),
            'can' => $this->capabilities(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Achievements/Form', [
            'year' => null,
            'reportTypes' => $this->reportTypes(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateYear($request);
        $year = $this->achievements->saveYear($data);

        if (($data['is_default'] ?? false) && $year->status === 'published') {
            $this->achievements->setDefault($year, true);
        }

        $destination = $request->boolean('dialog')
            ? route('admin.achievements.index', ['locale' => app()->getLocale()])
            : route('admin.achievements.edit', ['locale' => app()->getLocale(), 'year' => $year->getKey()]);

        return redirect()->to($destination)->with('success', __('ui.saved_successfully'));
    }

    public function edit(string $locale, string $year): Response
    {
        $record = $this->achievements->findYearOrFail((int) $year);

        return Inertia::render('Admin/Achievements/Form', [
            'year' => $this->yearPayload($record, true),
            'reportTypes' => $this->reportTypes(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(string $locale, Request $request, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $data = $this->validateYear($request, $record);
        $record = $this->achievements->saveYear($data, $record);

        if (array_key_exists('is_default', $data)) {
            if ($data['is_default'] && $record->status !== 'published') {
                throw ValidationException::withMessages(['is_default' => __('ui.achievements.default_requires_published')]);
            }
            $this->achievements->setDefault($record, (bool) $data['is_default']);
        }

        $destination = $request->boolean('dialog')
            ? route('admin.achievements.index', ['locale' => app()->getLocale()])
            : route('admin.achievements.edit', ['locale' => app()->getLocale(), 'year' => $record->getKey()]);

        return redirect()->to($destination)->with('success', __('ui.saved_successfully'));
    }

    public function destroy(string $locale, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $this->achievements->deleteYear($record);

        return redirect()->route('admin.achievements.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.deleted_successfully'));
    }

    public function publish(string $locale, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $this->achievements->publishYear($record);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function unpublish(string $locale, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $this->achievements->unpublishYear($record);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function archive(string $locale, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $this->achievements->archiveYear($record);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function makeDefault(string $locale, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $this->achievements->setDefault($record, true);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function storeMetric(string $locale, Request $request, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $data = $this->validateMetric($request, $record);
        $this->achievements->saveMetric($record, $data);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function updateMetric(string $locale, Request $request, string $year, string $metric): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $metricRecord = AchievementMetric::query()->where('achievement_year_id', $record->getKey())->findOrFail((int) $metric);
        $data = $this->validateMetric($request, $record, $metricRecord);
        $this->achievements->saveMetric($record, $data, $metricRecord);

        return back()->with('success', __('ui.saved_successfully'));
    }

    public function destroyMetric(string $locale, string $year, string $metric): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $metricRecord = AchievementMetric::query()->where('achievement_year_id', $record->getKey())->findOrFail((int) $metric);
        $this->achievements->deleteMetric($record, $metricRecord);

        return back()->with('success', __('ui.deleted_successfully'));
    }

    public function reorderMetrics(string $locale, Request $request, string $year): RedirectResponse
    {
        $record = AchievementYear::query()->findOrFail((int) $year);
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        $this->achievements->reorderMetrics($record, array_map('intval', $validated['ids']));

        return back()->with('success', __('ui.saved_successfully'));
    }

    /** @return array<string, bool> */
    private function capabilities(): array
    {
        return [
            'create' => Gate::allows('achievements.create'),
            'update' => Gate::allows('achievements.update'),
            'delete' => Gate::allows('achievements.delete'),
            'publish' => Gate::allows('achievements.publish'),
        ];
    }

    /** @return array<string, mixed> */
    private function validateYear(Request $request, ?AchievementYear $year = null): array
    {
        return $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2100', Rule::unique('achievement_years', 'year')->ignore($year?->getKey())],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'report_type' => ['required', Rule::in(['target', 'achieved'])],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateMetric(Request $request, AchievementYear $year, ?AchievementMetric $metric = null): array
    {
        return $request->validate([
            'key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_\-]+$/i', Rule::unique('achievement_metrics', 'key')->where('achievement_year_id', $year->getKey())->ignore($metric?->getKey())],
            'label_ar' => ['required', 'string', 'max:255'],
            'label_en' => ['required', 'string', 'max:255'],
            'value' => ['required', 'numeric', 'min:0'],
            'unit_ar' => ['nullable', 'string', 'max:64'],
            'unit_en' => ['nullable', 'string', 'max:64'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function yearPayload(AchievementYear $year, bool $withMetrics = false): array
    {
        $payload = [
            'id' => $year->getKey(),
            'year' => $year->year,
            'title_ar' => $year->title_ar,
            'title_en' => $year->title_en,
            'description_ar' => $year->description_ar,
            'description_en' => $year->description_en,
            'report_type' => $year->report_type,
            'status' => $year->status,
            'is_default' => (bool) $year->is_default,
            'published_at' => optional($year->published_at)?->toIso8601String(),
            'metrics_count' => $year->metrics_count ?? $year->metrics()->count(),
        ];

        if ($withMetrics) {
            $year->loadMissing(['metrics' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);
            $payload['metrics'] = $year->metrics->map(fn (AchievementMetric $m) => [
                'id' => $m->getKey(),
                'key' => $m->key,
                'label_ar' => $m->label_ar,
                'label_en' => $m->label_en,
                'value' => $m->value,
                'unit_ar' => $m->unit_ar,
                'unit_en' => $m->unit_en,
                'description_ar' => $m->description_ar,
                'description_en' => $m->description_en,
                'icon' => $m->icon,
                'sort_order' => $m->sort_order,
                'is_visible' => (bool) $m->is_visible,
            ])->values()->all();
        }

        return $payload;
    }

    /** @return list<array{value:string,label:string}> */
    private function reportTypes(): array
    {
        return [
            ['value' => 'target', 'label' => __('ui.achievements.report_type_target')],
            ['value' => 'achieved', 'label' => __('ui.achievements.report_type_achieved')],
        ];
    }

    /** @return list<array{value:string,label:string}> */
    private function statuses(): array
    {
        return [
            ['value' => 'draft', 'label' => __('ui.achievements.status_draft')],
            ['value' => 'published', 'label' => __('ui.achievements.status_published')],
            ['value' => 'archived', 'label' => __('ui.achievements.status_archived')],
        ];
    }
}
