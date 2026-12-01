<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Article;
use App\Models\Media;
use App\Models\Project;
use App\Models\SuccessStory;
use App\Support\MediaUrl;
use App\Support\ReadingTime;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Read-only boundary for the localized editorial public pages.
 *
 * Records come only from the authoritative CMS tables. Translations are loaded
 * for the requested locale alone: a missing translation never falls back to a
 * different language and never synthesizes placeholder content.
 */
final class EditorialContentService
{
    /** @var array<string, array{model: class-string<Model>, page: string, cover: string, goal: ?string, shortDescription: string, content: string, featured: bool, index: string, show: string, parameter: string}> */
    private const SECTIONS = [
        'news' => [
            'model' => Article::class,
            'page' => 'media_news',
            'cover' => 'cover',
            'goal' => 'pillar',
            'shortDescription' => 'excerpt',
            'content' => 'body',
            'featured' => true,
            'index' => 'public.news.index',
            'show' => 'public.news.show',
            'parameter' => 'news',
        ],
        'projects' => [
            'model' => Project::class,
            'page' => 'projects',
            'cover' => 'featuredImage',
            'goal' => 'pillar',
            'shortDescription' => 'summary',
            'content' => 'description',
            'featured' => false,
            'index' => 'public.projects.index',
            'show' => 'public.projects.show',
            'parameter' => 'project',
        ],
        'success-stories' => [
            'model' => SuccessStory::class,
            'page' => 'media_stories',
            'cover' => 'cover',
            'goal' => null,
            'shortDescription' => 'short_description',
            'content' => 'content',
            'featured' => true,
            'index' => 'public.success-stories.index',
            'show' => 'public.success-stories.show',
            'parameter' => 'story',
        ],
    ];

    /** @return list<string> */
    public static function types(): array
    {
        return array_keys(self::SECTIONS);
    }

    public function pageKey(string $type): ?string
    {
        return self::SECTIONS[$type]['page'] ?? null;
    }

    /**
     * @return array{title: string, summary: string, items: list<array<string, mixed>>}
     */
    public function index(string $type, string $locale): array
    {
        if (! isset(self::SECTIONS[$type])) {
            return ['title' => '', 'summary' => '', 'items' => []];
        }

        $copy = $this->copy($type, $locale);

        return [
            'title' => $copy['title'],
            'summary' => $copy['summary'],
            'items' => $this->query($type, $locale)
                ->get()
                ->map(fn (Model $record): array => $this->serialize($record, $type, $locale, false))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(string $type, string $locale, string $slug): ?array
    {
        $definition = self::SECTIONS[$type] ?? null;
        if ($definition === null || trim($slug) === '') {
            return null;
        }

        $record = $this->query($type, $locale)
            ->whereHas(
                'translations',
                static fn (Builder $query): Builder => $query->where('locale', $locale)->where('slug', $slug),
            )
            ->first();

        if (! $record instanceof Model) {
            return null;
        }

        $item = $this->serialize($record, $type, $locale, true);
        $copy = $this->copy($type, $locale);

        return [
            ...$item,
            'eyebrow' => $copy['title'],
            'backLabel' => $copy['back'],
            'backUrl' => route($definition['index'], ['locale' => $locale], false),
            'related' => $this->related($record, $type, $locale),
        ];
    }

    /** @return array{title: string, summary: string, back: string} */
    private function copy(string $type, string $locale): array
    {
        $copy = [
            'news' => [
                'ar' => ['title' => 'الأخبار والأنشطة', 'summary' => 'الأخبار والأنشطة المنشورة.', 'back' => 'العودة إلى الأخبار'],
                'en' => ['title' => 'News and activities', 'summary' => 'Published news and activities.', 'back' => 'Back to news'],
            ],
            'projects' => [
                'ar' => ['title' => 'المشاريع', 'summary' => 'المشاريع المنشورة ضمن مجالات العمل.', 'back' => 'العودة إلى المشاريع'],
                'en' => ['title' => 'Projects', 'summary' => 'Published projects across our areas of work.', 'back' => 'Back to projects'],
            ],
            'success-stories' => [
                'ar' => ['title' => 'قصص نجاح', 'summary' => 'قصص النجاح المنشورة.', 'back' => 'العودة إلى قصص النجاح'],
                'en' => ['title' => 'Success stories', 'summary' => 'Published success stories.', 'back' => 'Back to success stories'],
            ],
        ];

        return $copy[$type][$locale] ?? ['title' => '', 'summary' => '', 'back' => ''];
    }

    /** @return Builder<Model> */
    private function query(string $type, string $locale): Builder
    {
        /** @var array{model: class-string<Model>, cover: string, goal: ?string, featured: bool} $definition */
        $definition = self::SECTIONS[$type];

        /** @var class-string<Model> $modelClass */
        $modelClass = $definition['model'];

        $localeFilter = static fn (Builder|HasMany $query): Builder|HasMany => $query->where('locale', $locale);

        $relations = [
            'translations' => $localeFilter,
            $definition['cover'].'.translations' => $localeFilter,
        ];

        if ($definition['goal'] !== null) {
            $relations[$definition['goal'].'.translations'] = $localeFilter;
        }

        /** @var Builder<Model> $query */
        $query = $modelClass::query()
            ->published()
            ->whereHas(
                'translations',
                static fn (Builder $translationQuery): Builder => $translationQuery->where('locale', $locale),
            )
            ->with($relations);

        if ($definition['featured']) {
            $query->orderByDesc('is_featured');
        }

        return $query
            ->orderBy('display_order')
            ->orderByDesc('published_at')
            ->orderBy('id');
    }

    /** @return array<string, mixed> */
    private function serialize(Model $record, string $type, string $locale, bool $withContent): array
    {
        /** @var array{cover: string, goal: ?string, shortDescription: string, content: string, show: string, parameter: string} $definition */
        $definition = self::SECTIONS[$type];
        $translation = $record->relationLoaded('translations')
            ? $record->getRelation('translations')->firstWhere('locale', $locale)
            : null;

        $title = trim((string) ($translation?->getAttribute('title') ?? ''));
        $slug = (string) ($translation?->getAttribute('slug') ?? '');
        $shortDescription = trim(strip_tags((string) (
            $translation?->getAttribute($definition['shortDescription']) ?? ''
        )));
        $rawContent = (string) ($translation?->getAttribute($definition['content']) ?? '');

        if ($shortDescription === '') {
            $shortDescription = $this->excerpt($rawContent, $locale);
        }

        $content = RichText::render($rawContent, $locale);

        $cover = $record->relationLoaded($definition['cover']) ? $record->getRelation($definition['cover']) : null;
        $goal = $definition['goal'] !== null && $record->relationLoaded($definition['goal'])
            ? $record->getRelation($definition['goal'])
            : null;
        $goalTitle = $goal !== null ? $this->exactTranslation($goal, 'title', $locale) : null;

        $payload = [
            'id' => (int) $record->getKey(),
            'type' => $type,
            'slug' => $slug,
            'title' => $title,
            'shortDescription' => $shortDescription,
            'readingTime' => ReadingTime::minutes($rawContent, $locale),
            'publishedAt' => $record->getAttribute('published_at')?->toDateString(),
            'publicationDate' => $type === 'news'
                ? $record->getAttribute('event_date')?->toDateString()
                : $record->getAttribute('published_at')?->toDateString(),
            'url' => $slug !== ''
                ? route($definition['show'], [
                    'locale' => $locale,
                    $definition['parameter'] => $slug,
                ], false)
                : null,
            'image' => $cover instanceof Media ? $this->media($cover, $locale) : null,
            'strategicGoal' => $goalTitle !== null && $goal !== null ? [
                'id' => (int) $goal->getKey(),
                'title' => $goalTitle,
            ] : null,
            'isFeatured' => (bool) ($record->getAttribute('is_featured') ?? false),
            'startDate' => $record->getAttribute('start_date')?->toDateString(),
            'endDate' => $record->getAttribute('end_date')?->toDateString(),
            'lifecycleStatus' => $type === 'projects' ? ($record->getAttribute('status')?->value ?? null) : null,
            'lifecycleLabel' => $type === 'projects' ? ($record->getAttribute('status')?->label($locale) ?? null) : null,
        ];

        if ($withContent) {
            $payload['content'] = $content;
        }

        return $payload;
    }

    /** @return list<array<string, mixed>> */
    private function related(Model $record, string $type, string $locale): array
    {
        return $this->query($type, $locale)
            ->whereKeyNot($record->getKey())
            ->limit(3)
            ->get()
            ->map(fn (Model $item): array => $this->serialize($item, $type, $locale, false))
            ->all();
    }

    /** @return array<string, mixed>|null */
    private function media(Media $media, string $locale): ?array
    {
        if ($media->is_restricted) {
            return null;
        }

        return [
            'id' => (int) $media->getKey(),
            'url' => MediaUrl::for($media, $locale),
            'alt' => $this->exactTranslation($media, 'alt_text', $locale) ?? '',
            'caption' => $this->exactTranslation($media, 'caption', $locale),
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    private function excerpt(string $html, string $locale): string
    {
        $text = trim(RichText::plainText($html, $locale));
        if ($text === '') {
            return '';
        }

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($words) || count($words) <= 28) {
            return $text;
        }

        return rtrim(implode(' ', array_slice($words, 0, 28)), '.,;:').'…';
    }

    private function exactTranslation(Model $model, string $field, string $locale): ?string
    {
        if (! $model->relationLoaded('translations')) {
            return null;
        }

        $translation = $model->getRelation('translations')->firstWhere('locale', $locale);

        return $translation?->getAttribute($field);
    }
}
