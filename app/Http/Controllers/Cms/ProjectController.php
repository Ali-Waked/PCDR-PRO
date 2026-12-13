<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Enums\ProjectStatus;
use App\Http\Requests\Cms\ProjectRequest;
use App\Models\Project;
use App\Models\StrategicPillar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class ProjectController extends ContentController
{
    protected string $modelClass = Project::class;

    protected string $resource = 'projects';

    protected string $slugPath = 'projects';

    protected string $uiResource = 'projects';

    protected string $label = 'Projects';

    protected string $pageTranslationKey = 'projects';

    protected string $routeBase = 'cms.projects';

    protected string $foreignKey = 'project_id';

    protected string $statusColumn = 'workflow_status';

    /**
     * @var list<string>
     */
    protected array $translationFields = [
        'title', 'slug', 'summary', 'description', 'objectives',
        'target_groups', 'geographic_coverage', 'seo_title', 'seo_description',
    ];

    /** @var list<string> */
    protected array $editorTranslationFields = [
        'title', 'slug', 'short_description', 'content',
    ];

    /** @var array<string, string> */
    protected array $translationColumnMap = [
        'short_description' => 'summary',
        'content' => 'description',
    ];

    /** @var array<string, string> */
    protected array $attributeColumnMap = [
        'strategic_goal_id' => 'strategic_pillar_id',
        'cover_media_id' => 'featured_image_id',
    ];

    /** @var list<string> */
    protected array $extraFillable = [
        // `lifecycle_status` is mapped to the lifecycle `status` column in
        // attributes(); the publication workflow uses `workflow_status`.
        'strategic_pillar_id', 'start_date', 'end_date', 'featured_image_id',
    ];

    /** @return class-string<ProjectRequest> */
    protected function validationRequestClass(): ?string
    {
        return ProjectRequest::class;
    }

    /** @return array<string, string> */
    protected function previewUrls(string $locale, ?Model $record): array
    {
        if (! $record instanceof Project) {
            return [];
        }

        $urls = [];
        foreach (config('website.locales', ['ar', 'en']) as $code) {
            $code = (string) $code;
            $slug = $record->translations->firstWhere('locale', $code)?->slug;

            if (is_string($slug) && $slug !== '') {
                $urls[$code] = route('public.projects.show', ['locale' => $code, 'project' => $slug], false);
            }
        }

        return $urls;
    }

    /** @param array<string, mixed> $data */
    protected function attributes(array $data): array
    {
        $attributes = parent::attributes($data);
        $attributes['status'] = ProjectStatus::from($data['lifecycle_status']);
        $attributes['workflow_status'] = $data['status'];

        return $attributes;
    }

    /** @return list<string> */
    protected function indexRelations(): array
    {
        return ['translations', 'pillar', 'featuredImage'];
    }

    protected function applyIndexFilters(Builder $query, Request $request): void
    {
        $pillarId = $request->integer('pillar');
        if ($pillarId > 0) {
            $query->where('strategic_pillar_id', $pillarId);
        }

        $projectStatus = $request->string('project_status')->toString();
        if (in_array($projectStatus, ProjectStatus::values(), true)) {
            $query->where('status', $projectStatus);
        }
    }

    /** @return array<string, mixed> */
    protected function indexItem(Model $item, string $locale): array
    {
        /** @var Project $item */
        $pillarTitle = $item->pillar?->t('title', $locale) ?: $item->pillar?->t('title');
        $lifecycle = $item->status instanceof ProjectStatus ? $item->status : ProjectStatus::Planned;

        return array_merge(parent::indexItem($item, $locale), [
            'strategicGoal' => (string) ($pillarTitle ?? ''),
            'projectStatus' => $lifecycle->value,
            'projectStatusLabel' => $lifecycle->label($locale),
            'lifecycleStatus' => $lifecycle->value,
            'startDate' => $item->start_date?->toDateString(),
            'endDate' => $item->end_date?->toDateString(),
            'cover' => $item->featuredImage ? [
                'url' => $item->featuredImage->url(),
                'alt' => $item->featuredImage->t('alt_text', $locale) ?: $item->featuredImage->t('alt_text'),
            ] : null,
        ]);
    }

    /**
     * Return the lifecycle stage to the form so editing a project does not
     * silently reset it to the default stage.
     *
     * @return array<string, mixed>
     */
    protected function recordAttributes(Model $record): array
    {
        /** @var Project $record */
        $lifecycle = $record->status instanceof ProjectStatus ? $record->status : ProjectStatus::Planned;

        return array_merge(parent::recordAttributes($record), [
            'lifecycle_status' => $lifecycle->value,
            'project_status' => $lifecycle->value,
        ]);
    }

    /** @return list<array{key: string, label: string, options: list<array{value: string|int, label: string}>}> */
    protected function filterOptions(string $locale): array
    {
        return [
            [
                'key' => 'pillar',
                'label' => (string) __('website.ui.cms_content_page.filters.pillar', [], $locale),
                'options' => StrategicPillar::query()->with('translations')->orderBy('display_order')->orderBy('id')->get()
                    ->map(fn (StrategicPillar $pillar): array => [
                        'value' => $pillar->id,
                        'label' => (string) ($pillar->t('title', $locale) ?: $pillar->t('title')),
                    ])->all(),
            ],
            [
                'key' => 'project_status',
                'label' => (string) __('website.ui.cms_content_page.filters.project_status', [], $locale),
                'options' => collect(ProjectStatus::cases())
                    ->map(fn (ProjectStatus $status): array => [
                        'value' => $status->value,
                        'label' => $status->label($locale),
                    ])->all(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    protected function options(string $locale): array
    {
        return [
            'pillars' => StrategicPillar::query()->with('translations')->orderBy('display_order')->orderBy('id')->get()
                ->map(fn (StrategicPillar $pillar): array => [
                    'id' => $pillar->id,
                    'label' => (string) ($pillar->t('title', $locale) ?: $pillar->t('title')),
                ])->all(),
            'projectStatuses' => collect(ProjectStatus::cases())->map(fn (ProjectStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label($locale),
            ])->all(),
        ];
    }
}
