<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Program;
use App\Models\Project;
use App\Models\SuccessStory;
use App\Services\CmsAccess;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Server-side draft preview for authorized CMS users. Published content is
 * never required for a preview, and previews are not publicly discoverable.
 */
final class PreviewController extends Controller
{
    /** @var array<string, array{model: class-string<Model>, permission: string, shortDescription: string, content: string}> */
    private const RESOURCES = [
        'news' => [
            'model' => Article::class,
            'permission' => 'news.view',
            'shortDescription' => 'excerpt',
            'content' => 'body',
        ],
        'programs' => [
            'model' => Program::class,
            'permission' => 'programs.view',
            'shortDescription' => 'summary',
            'content' => 'description',
        ],
        'projects' => [
            'model' => Project::class,
            'permission' => 'programs.view',
            'shortDescription' => 'summary',
            'content' => 'description',
        ],
        'success-stories' => [
            'model' => SuccessStory::class,
            'permission' => 'homepage.view',
            'shortDescription' => 'short_description',
            'content' => 'content',
        ],
    ];

    public function __invoke(string $locale, string $resource, int $content): Response
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);

        $definition = self::RESOURCES[$resource];
        abort_unless(auth()->check() && app(CmsAccess::class)->allows(auth()->user(), $definition['permission']), 403);

        /** @var class-string<Model> $class */
        $class = $definition['model'];
        $record = $class::query()->with('translations')->findOrFail($content);
        $translation = $record->translations->firstWhere('locale', $locale);

        return Inertia::render('Cms/Content/Preview', [
            'resource' => $resource,
            'title' => $translation?->getAttribute('title') ?: '#'.$record->getKey(),
            'summary' => $translation?->getAttribute($definition['shortDescription']) ?: '',
            'body' => RichText::clean($translation?->getAttribute($definition['content']) ?: ''),
            'status' => $record->workflow_status ?? $record->status,
            'previewLocale' => $translation?->locale ?? $locale,
        ]);
    }
}
