<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Requests\Cms\SuccessStoryRequest;
use App\Models\Media;
use App\Models\SuccessStory;
use App\Support\ReadingTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class SuccessStoryController extends ContentController
{
    protected string $modelClass = SuccessStory::class;

    /** Success stories use the existing homepage permissions, not a new namespace. */
    protected string $resource = 'homepage';

    protected string $slugPath = 'success-stories';

    protected string $uiResource = 'success-stories';

    protected string $label = 'Success stories';

    protected string $pageTranslationKey = 'success_stories';

    protected string $routeBase = 'cms.success-stories';

    protected string $foreignKey = 'success_story_id';

    /** @var list<string> */
    protected array $translationFields = [
        'title', 'slug', 'short_description', 'content',
    ];

    /** @var list<string> */
    protected array $editorTranslationFields = [
        'title', 'slug', 'short_description', 'content',
    ];

    /** @var list<string> */
    protected array $extraFillable = [
        'cover_media_id', 'is_featured',
    ];

    /** @return class-string<SuccessStoryRequest> */
    protected function validationRequestClass(): ?string
    {
        return SuccessStoryRequest::class;
    }

    /**
     * Home content has only view/update permissions. Every mutation, including
     * publishing, is therefore gated by `homepage.update`.
     */
    protected function cmsPermission(string $action): string
    {
        return $action === 'view' ? 'homepage.view' : 'homepage.update';
    }

    /** @return list<string> */
    protected function indexRelations(): array
    {
        return ['translations', 'cover'];
    }

    /** @return array<string, mixed> */
    protected function indexItem(Model $item, string $locale): array
    {
        /** @var SuccessStory $item */
        $translation = $item->translations->firstWhere('locale', $locale);
        $status = $item->status?->value ?? '';

        return [
            'id' => $item->getKey(),
            'title' => $translation?->getAttribute('title') ?? '',
            'summary' => $translation?->getAttribute('short_description') ?? '',
            'status' => $status,
            'publishedAt' => $item->published_at?->toDateString(),
            'updatedAt' => $item->updated_at?->toDateString(),
            'locales' => $item->availableLocales(),
            'isFeatured' => (bool) $item->is_featured,
            'readingTime' => ReadingTime::minutes($translation?->getAttribute('content'), $locale),
            'cover' => $item->cover instanceof Media ? [
                'url' => $item->cover->url(),
                'alt' => $item->cover->t('alt_text', $locale) ?? '',
            ] : null,
        ];
    }

    protected function applyIndexFilters(Builder $query, Request $request): void
    {
        $featured = $request->string('featured')->toString();
        if ($featured === '1' || $featured === '0') {
            $query->where('is_featured', $featured === '1');
        }
    }

    /** @return list<array{key: string, label: string, options: list<array{value: string|int, label: string}>}> */
    protected function filterOptions(string $locale): array
    {
        return [[
            'key' => 'featured',
            'label' => (string) __('website.ui.cms_content_page.filters.featured', [], $locale),
            'options' => [
                ['value' => '1', 'label' => (string) __('website.ui.cms_content_page.filters.featured_yes', [], $locale)],
                ['value' => '0', 'label' => (string) __('website.ui.cms_content_page.filters.featured_no', [], $locale)],
            ],
        ]];
    }

    /** @return array<string, string> */
    protected function previewUrls(string $locale, ?Model $record): array
    {
        if (! $record instanceof SuccessStory) {
            return [];
        }

        $urls = [];
        foreach (config('website.locales', ['ar', 'en']) as $code) {
            $code = (string) $code;
            $slug = $record->translations->firstWhere('locale', $code)?->slug;

            if (is_string($slug) && $slug !== '') {
                $urls[$code] = route('public.success-stories.show', ['locale' => $code, 'story' => $slug], false);
            }
        }

        return $urls;
    }
}
