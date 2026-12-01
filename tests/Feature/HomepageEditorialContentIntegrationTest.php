<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\ProjectStatus;
use App\Models\AchievementMetric;
use App\Models\AchievementYear;
use App\Models\Article;
use App\Models\Media;
use App\Models\Project;
use App\Models\SuccessStory;
use App\Services\AchievementService;
use App\Services\HomepageService;
use Database\Seeders\CmsStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class HomepageEditorialContentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CmsStructureSeeder::class);
        Cache::flush();
    }

    public function test_homepage_editorial_sections_have_backend_caps_published_only_and_actual_media(): void
    {
        $newsCovers = [];
        for ($index = 1; $index <= 7; $index++) {
            $cover = Media::factory()->publicImage()->create();
            $newsCovers[$index] = $cover;
            $this->article("News {$index}", $index, $cover);
        }

        $projectCovers = [];
        for ($index = 1; $index <= 6; $index++) {
            $cover = Media::factory()->publicImage()->create();
            $projectCovers[$index] = $cover;
            $this->project("Project {$index}", $index, $cover);
        }

        $storyCovers = [];
        for ($index = 1; $index <= 4; $index++) {
            $cover = Media::factory()->publicImage()->create();
            $storyCovers[$index] = $cover;
            $this->story("Story {$index}", $index, $cover);
        }

        $draftCover = Media::factory()->publicImage()->create();
        $this->article('Draft news', 0, $draftCover, ContentStatus::Draft);
        $this->article('Arabic only news', 0, null, ContentStatus::Published, 'ar');

        $sections = app(HomepageService::class)->sections('en');
        $newsItems = $this->items($sections, 'news');
        $news = array_values(array_filter($newsItems, static fn (array $item): bool => ($item['tab'] ?? null) === 'news'));
        $projects = array_values(array_filter($newsItems, static fn (array $item): bool => ($item['tab'] ?? null) === 'projects'));
        $stories = $this->items($sections, 'stories');

        $this->assertCount(5, $news);
        $this->assertCount(5, $projects);
        $this->assertCount(3, $stories);

        $this->assertSame(['News 1', 'News 2', 'News 3', 'News 4', 'News 5'], array_column($news, 'title'));
        $this->assertSame(['Project 1', 'Project 2', 'Project 3', 'Project 4', 'Project 5'], array_column($projects, 'title'));
        $this->assertSame(['Story 1', 'Story 2', 'Story 3'], array_column($stories, 'title'));

        $titles = array_column([...$news, ...$projects, ...$stories], 'title');
        $this->assertNotContains('Draft news', $titles);
        $this->assertNotContains('Arabic only news', $titles);

        foreach ([...$news, ...$projects] as $index => $item) {
            $cover = $index < 5 ? $newsCovers[$index + 1] : $projectCovers[$index - 4];
            $this->assertIsArray($item['media'] ?? null);
            $this->assertStringContainsString($cover->path, (string) $item['media']['url']);
        }

        foreach ($stories as $index => $story) {
            $this->assertStringContainsString($storyCovers[$index + 1]->path, (string) $story['media']['url']);
            $this->assertNull($story['body']);
            $this->assertIsString($story['excerpt']);
            $this->assertStringStartsWith('Story body', (string) $story['excerpt']);
        }
    }

    public function test_homepage_renders_empty_sections_without_synthesizing_records(): void
    {
        $sections = app(HomepageService::class)->sections('en');

        $this->assertSame([], $this->items($sections, 'news'));
        $this->assertSame([], $this->items($sections, 'stories'));
    }

    public function test_editorial_detail_pages_expose_real_image_reading_time_and_locale(): void
    {
        $cover = Media::factory()->publicImage()->create();
        $article = $this->article('Detailed news', 1, $cover, ContentStatus::Published, 'en', 'detailed-news');
        $article->translations()->where('locale', 'en')->update([
            'body' => '<p>'.str_repeat('briefing ', 240).'</p>',
        ]);

        $this->get('/en/news/detailed-news')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Editorial/Detail')
                ->where('record.title', 'Detailed news')
                ->where('record.image.id', $cover->getKey())
                ->where('record.readingTime', fn (int $minutes): bool => $minutes >= 1)
                ->where('page.image.id', $cover->getKey())
                ->where('page.contentType', 'News and activities')
                ->where('page.blocks.0.type', 'rich'));

        $this->get('/ar/news/detailed-news')->assertNotFound();
    }

    public function test_achievement_selection_prefers_current_year_then_default_and_never_exposes_draft_targets(): void
    {
        $default = AchievementYear::factory()->create([
            'year' => 2035,
            'status' => 'published',
            'is_default' => true,
        ]);
        AchievementMetric::factory()->create(['achievement_year_id' => $default->getKey(), 'key' => 'default-metric']);

        $draft = AchievementYear::factory()->create([
            'year' => 2027,
            'status' => 'draft',
            'report_type' => 'target',
            'is_default' => false,
            'published_at' => null,
        ]);
        AchievementMetric::factory()->create(['achievement_year_id' => $draft->getKey(), 'key' => 'draft-target']);

        $current = AchievementYear::factory()->create([
            'year' => (int) now()->year,
            'status' => 'published',
            'is_default' => false,
        ]);
        AchievementMetric::factory()->create(['achievement_year_id' => $current->getKey(), 'key' => 'current-metric']);

        $payload = app(AchievementService::class)->homepagePayload('en');

        $this->assertNotNull($payload);
        $this->assertSame((int) now()->year, $payload['year']);
        $this->assertSame(['current-metric'], array_column($payload['metrics'], 'key'));

        $draft->delete();
        $current->delete();
        Cache::flush();

        $fallback = app(AchievementService::class)->homepagePayload('en');
        $this->assertNotNull($fallback);
        $this->assertSame(2035, $fallback['year']);
    }

    public function test_achievement_homepage_returns_null_when_no_published_report_exists(): void
    {
        AchievementYear::factory()->create(['year' => 2027, 'status' => 'draft', 'published_at' => null]);
        AchievementYear::factory()->create(['year' => 2028, 'status' => 'archived']);

        $this->assertNull(app(AchievementService::class)->homepagePayload('en'));
    }

    private function article(
        string $title,
        int $order,
        ?Media $cover = null,
        ContentStatus $status = ContentStatus::Published,
        string $locale = 'en',
        ?string $slug = null,
    ): Article {
        $article = Article::query()->create([
            'status' => $status,
            'published_at' => $status === ContentStatus::Published ? now()->subDay() : null,
            'display_order' => $order,
            'is_featured' => true,
            'cover_media_id' => $cover?->getKey(),
        ]);

        $article->translations()->create([
            'locale' => $locale,
            'slug' => $slug ?? str()->slug($title.'-'.$locale),
            'title' => $title,
            'excerpt' => "{$title} summary",
            'body' => "<p>{$title} body content for reading-time calculation.</p>",
        ]);

        return $article;
    }

    private function project(string $title, int $order, Media $cover): Project
    {
        $project = Project::query()->create([
            'status' => ProjectStatus::Ongoing,
            'workflow_status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => $order,
            'featured_image_id' => $cover->getKey(),
        ]);

        $project->translations()->create([
            'locale' => 'en',
            'slug' => str()->slug($title),
            'title' => $title,
            'summary' => "{$title} summary",
            'description' => "<p>{$title} body content.</p>",
        ]);

        return $project;
    }

    private function story(string $title, int $order, Media $cover): SuccessStory
    {
        $story = SuccessStory::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => $order,
            'is_featured' => true,
            'cover_media_id' => $cover->getKey(),
        ]);

        $story->translations()->create([
            'locale' => 'en',
            'slug' => str()->slug($title),
            'title' => $title,
            'short_description' => '',
            'content' => '<p>'.str_repeat('Story body content ', 40).'</p>',
        ]);

        return $story;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function items(array $sections, string $key): array
    {
        foreach ($sections as $section) {
            if (($section['key'] ?? null) === $key) {
                return array_values($section['items'] ?? []);
            }
        }

        return [];
    }
}
