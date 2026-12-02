<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Services\EditorialContentService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Localized public News, Projects and Success Stories pages. Every record is
 * read from the authoritative CMS tables through EditorialContentService.
 */
final class EditorialContentController extends PublicController
{
    /** @var array<string, array{page: string, path: string}> */
    private const SECTIONS = [
        'news' => ['page' => 'media_news', 'path' => 'news'],
        'projects' => ['page' => 'projects', 'path' => 'projects'],
        'success-stories' => ['page' => 'media_stories', 'path' => 'success-stories'],
    ];

    public function news(string $locale, EditorialContentService $editorial): Response
    {
        return $this->index($locale, 'news', $editorial);
    }

    public function projects(string $locale, EditorialContentService $editorial): Response
    {
        return $this->index($locale, 'projects', $editorial);
    }

    public function successStories(string $locale, EditorialContentService $editorial): Response
    {
        return $this->index($locale, 'success-stories', $editorial);
    }

    public function newsShow(string $locale, string $slug, EditorialContentService $editorial): Response
    {
        return $this->show($locale, 'news', $slug, $editorial);
    }

    public function projectShow(string $locale, string $slug, EditorialContentService $editorial): Response
    {
        return $this->show($locale, 'projects', $slug, $editorial);
    }

    public function storyShow(string $locale, string $slug, EditorialContentService $editorial): Response
    {
        return $this->show($locale, 'success-stories', $slug, $editorial);
    }

    private function index(string $locale, string $type, EditorialContentService $editorial): Response
    {
        $definition = $this->definition($type);
        $this->assertPageVisible($definition['page']);
        $content = $editorial->index($type, $locale);

        return Inertia::render('Public/Editorial/Index', [
            'page' => [
                'eyebrow' => $locale === 'ar' ? 'المركز الإعلامي' : 'Media centre',
                'title' => $content['title'],
                'lead' => $content['summary'],
                'blocks' => [[
                    'id' => $type,
                    'kicker' => $content['title'],
                    'title' => $content['title'],
                    'type' => 'editorial',
                    'items' => $content['items'],
                    'empty' => $locale === 'ar' ? 'لا توجد محتويات منشورة بعد.' : 'No published content yet.',
                ]],
            ],
            'meta' => $this->pageSeo(
                $locale,
                $definition['page'],
                $content['title'],
                $content['summary'],
                "{$locale}/{$definition['path']}",
            ),
        ]);
    }

    private function show(string $locale, string $type, string $slug, EditorialContentService $editorial): Response
    {
        $definition = $this->definition($type);
        $this->assertPageVisible($definition['page']);
        $record = $editorial->detail($type, $locale, $slug);
        abort_unless(is_array($record), 404);

        $backUrl = match ($type) {
            'news' => "/{$locale}/media/news",
            'success-stories' => "/{$locale}/media/stories",
            default => $record['backUrl'],
        };
        $backLabel = match ($type) {
            'news' => $locale === 'ar' ? 'العودة إلى الأخبار والأنشطة' : 'Back to News & Activities',
            'success-stories' => $locale === 'ar' ? 'العودة إلى قصص النجاح' : 'Back to Success Stories',
            default => $record['backLabel'],
        };

        return Inertia::render('Public/Editorial/Detail', [
            'record' => $record,
            'page' => [
                'type' => $record['type'],
                'eyebrow' => $record['eyebrow'],
                'title' => $record['title'],
                'lead' => $record['shortDescription'],
                'backLabel' => $backLabel,
                'backUrl' => $backUrl,
                'category' => $record['strategicGoal']['title'] ?? null,
                'contentType' => $record['eyebrow'],
                'image' => $record['image'] ?? null,
                'publicationDate' => $record['publicationDate'] ?? $record['publishedAt'] ?? null,
                'readingTime' => $record['readingTime'] ?? null,
                'startDate' => $record['startDate'] ?? null,
                'endDate' => $record['endDate'] ?? null,
                'lifecycleLabel' => $record['lifecycleLabel'] ?? null,
                'blocks' => [
                    [
                        'id' => 'content',
                        'kicker' => $record['eyebrow'],
                        'title' => $record['title'],
                        'type' => 'rich',
                        'html' => $record['content'],
                        'empty' => $locale === 'ar' ? 'لا يوجد محتوى منشور بعد.' : 'No published content yet.',
                    ],
                    [
                        'id' => 'related',
                        'kicker' => $record['eyebrow'],
                        'title' => $locale === 'ar' ? 'ذات صلة' : 'Related',
                        'type' => 'editorial',
                        'items' => $record['related'],
                        'empty' => $locale === 'ar' ? 'لا توجد محتويات أخرى منشورة بعد.' : 'No other published content yet.',
                    ],
                ],
            ],
            'meta' => $this->pageSeo(
                $locale,
                $definition['page'],
                (string) $record['title'],
                $record['shortDescription'],
                "{$locale}/{$definition['path']}/{$slug}",
            ),
        ]);
    }

    /** @return array{page: string, path: string} */
    private function definition(string $type): array
    {
        $definition = self::SECTIONS[$type] ?? null;
        abort_if($definition === null, 404);

        return $definition;
    }
}
