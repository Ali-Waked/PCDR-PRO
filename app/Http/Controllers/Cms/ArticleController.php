<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Requests\Cms\ArticleRequest;
use App\Models\Article;
use App\Models\StrategicPillar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class ArticleController extends ContentController
{
    protected string $modelClass = Article::class;

    protected string $resource = 'news';

    protected string $slugPath = 'news';

    protected string $label = 'News and activities';

    protected string $routeBase = 'cms.news';

    protected string $foreignKey = 'article_id';

    /**
     * Legacy storage columns remain authoritative in the database. The editor
     * only sees the canonical bilingual contract and its shared cover image.
     *
     * @var list<string>
     */
    protected array $translationFields = [
        'title', 'slug', 'excerpt', 'body',
    ];

    /** @var list<string> */
    protected array $editorTranslationFields = [
        'title', 'slug', 'short_description', 'content',
    ];

    /** @var array<string, string> */
    protected array $translationColumnMap = [
        'short_description' => 'excerpt',
        'content' => 'body',
    ];

    /** @var array<string, string> */
    protected array $attributeColumnMap = [
        'publication_date' => 'event_date',
        'strategic_goal_id' => 'strategic_pillar_id',
    ];

    /** @var list<string> */
    protected array $extraFillable = [
        'strategic_pillar_id', 'cover_media_id', 'event_date', 'is_featured',
    ];

    /** @return class-string<ArticleRequest> */
    protected function validationRequestClass(): ?string
    {
        return ArticleRequest::class;
    }

    /** @return array<string, string> */
    protected function previewUrls(string $locale, ?Model $record): array
    {
        if (! $record instanceof Article) {
            return [];
        }

        $urls = [];
        foreach (config('website.locales', ['ar', 'en']) as $code) {
            $code = (string) $code;
            $slug = $record->translations->firstWhere('locale', $code)?->slug;

            if (is_string($slug) && $slug !== '') {
                $urls[$code] = route('public.news.show', ['locale' => $code, 'news' => $slug], false);
            }
        }

        return $urls;
    }

    /** @return list<string> */
    protected function indexRelations(): array
    {
        return ['translations', 'pillar', 'cover'];
    }

    protected function applyIndexFilters(Builder $query, Request $request): void
    {
        $pillarId = $request->integer('pillar');
        if ($pillarId > 0) {
            $query->where('strategic_pillar_id', $pillarId);
        }

        $featured = $request->string('featured')->toString();
        if ($featured === '1' || $featured === '0') {
            $query->where('is_featured', $featured === '1');
        }
    }

    /** @return array<string, mixed> */
    protected function indexItem(Model $item, string $locale): array
    {
        /** @var Article $item */
        $pillarTitle = $item->pillar?->t('title', $locale) ?: $item->pillar?->t('title');

        return array_merge(parent::indexItem($item, $locale), [
            'strategicGoal' => (string) ($pillarTitle ?? ''),
            'isFeatured' => (bool) $item->is_featured,
            'publicationDate' => $item->event_date?->toDateString(),
            'cover' => $item->cover ? [
                'url' => $item->cover->url(),
                'alt' => $item->cover->t('alt_text', $locale) ?: $item->cover->t('alt_text'),
            ] : null,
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
                'key' => 'featured',
                'label' => (string) __('website.ui.cms_content_page.filters.featured', [], $locale),
                'options' => [
                    ['value' => '1', 'label' => (string) __('website.ui.cms_content_page.filters.featured_yes', [], $locale)],
                    ['value' => '0', 'label' => (string) __('website.ui.cms_content_page.filters.featured_no', [], $locale)],
                ],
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
        ];
    }
}
