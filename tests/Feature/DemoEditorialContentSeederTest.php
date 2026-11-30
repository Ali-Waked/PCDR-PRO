<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Services\EditorialContentService;
use App\Services\HomepageService;
use App\Support\DemoSeedManifest;
use Database\Seeders\Demo\DemoDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class DemoEditorialContentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'preview.initialize' => true,
            'preview.demo_seed' => true,
        ]);
    }

    public function test_it_seeds_bilingual_editorial_records_once_without_touching_real_content(): void
    {
        $realStoryId = $this->createRealStory();
        $before = $this->counts();

        $this->seed(DemoDatabaseSeeder::class);
        $first = $this->counts();

        $this->assertSame($before['articles'] + 12, $first['articles']);
        $this->assertSame($before['projects'] + 8, $first['projects']);
        $this->assertSame($before['success_stories'] + 8, $first['success_stories']);
        $this->assertSame($before['article_translations'] + 24, $first['article_translations']);
        $this->assertSame($before['project_translations'] + 16, $first['project_translations']);
        $this->assertSame($before['success_story_translations'] + 16, $first['success_story_translations']);

        $this->seed(DemoDatabaseSeeder::class);
        $this->assertSame($first, $this->counts());

        $this->assertSame('محتوى حقيقي محفوظ', DB::table('success_story_translations')
            ->where('success_story_id', $realStoryId)
            ->where('locale', 'ar')
            ->value('title'));

        foreach (DB::table('success_story_translations')->get() as $translation) {
            $this->assertNotSame('', trim((string) $translation->title));
            $this->assertNotSame('', trim((string) $translation->short_description));
            $this->assertNotSame('', trim((string) $translation->content));
            $this->assertNotNull($translation->slug);
        }

        foreach (DB::table('article_translations')->get() as $translation) {
            $this->assertNotSame('', trim((string) $translation->title));
            $this->assertNotSame('', trim((string) $translation->excerpt));
            $this->assertNotSame('', trim((string) $translation->body));
        }

        foreach (DB::table('project_translations')->get() as $translation) {
            $this->assertNotSame('', trim((string) $translation->title));
            $this->assertNotSame('', trim((string) $translation->summary));
            $this->assertNotSame('', trim((string) $translation->description));
        }

        foreach (DB::table('articles')->get() as $article) {
            $this->assertNotNull($article->cover_media_id);
            $this->assertTrue(DB::table('media')->where('id', $article->cover_media_id)->exists());
            $this->assertSame(ContentStatus::Published->value, $article->status);
            $this->assertFalse($article->published_at > now()->toDateTimeString());
            $this->assertContains($article->is_featured, [0, 1]);
            if ($article->strategic_pillar_id !== null) {
                $this->assertTrue(DB::table('strategic_pillars')->where('id', $article->strategic_pillar_id)->exists());
            }
        }

        $demoStoryIds = array_map(
            static fn (array $row): string => $row['id'],
            array_filter(
                app(DemoSeedManifest::class)->rows(),
                static fn (array $row): bool => $row['table'] === 'success_stories',
            ),
        );

        foreach (DB::table('success_stories')->whereIn('id', $demoStoryIds)->get() as $story) {
            $this->assertNotNull($story->cover_media_id);
            $this->assertTrue(DB::table('media')->where('id', $story->cover_media_id)->exists());
            $this->assertSame(ContentStatus::Published->value, $story->status);
            $this->assertFalse($story->published_at > now()->toDateTimeString());
            $this->assertContains($story->is_featured, [0, 1]);
        }

        foreach (DB::table('projects')->get() as $project) {
            $this->assertNotNull($project->featured_image_id);
            $this->assertTrue(DB::table('media')->where('id', $project->featured_image_id)->exists());
            $this->assertSame(ContentStatus::Published->value, $project->workflow_status);
            $this->assertContains($project->status, config('cms.project_statuses'));
            $this->assertGreaterThanOrEqual($project->start_date, $project->end_date);
            if ($project->strategic_pillar_id !== null) {
                $this->assertTrue(DB::table('strategic_pillars')->where('id', $project->strategic_pillar_id)->exists());
            }
        }

        $this->assertSame(1, DB::table('success_stories')->where('id', $realStoryId)->count());
    }

    public function test_public_services_and_homepage_sections_retrieve_the_seeded_content(): void
    {
        $this->seed(DemoDatabaseSeeder::class);

        $editorial = app(EditorialContentService::class);

        foreach (['ar', 'en'] as $locale) {
            $this->assertGreaterThanOrEqual(10, count($editorial->index('news', $locale)['items']));
            $this->assertGreaterThanOrEqual(8, count($editorial->index('projects', $locale)['items']));
            $this->assertGreaterThanOrEqual(8, count($editorial->index('success-stories', $locale)['items']));

            foreach ($editorial->index('success-stories', $locale)['items'] as $item) {
                $this->assertNotSame('', (string) $item['title']);
                $this->assertNotNull($item['image']['url'] ?? null);
            }
        }

        $detail = $editorial->detail('success-stories', 'ar', 'household-food-security-pathway');
        $this->assertNotNull($detail);
        $this->assertSame('مسار أسري نحو أمن غذائي أكثر استقرارًا', $detail['title']);
        $this->assertStringContainsString('<ul>', (string) $detail['content']);

        $englishDetail = $editorial->detail('success-stories', 'en', 'small-livelihood-restart-illustration');
        $this->assertNotNull($englishDetail);
        $this->assertSame('Restarting a small livelihood activity', $englishDetail['title']);

        $homepage = app(HomepageService::class);
        $stories = $homepage->section('stories', 'ar');
        $this->assertNotNull($stories);
        $storyKeys = array_column($stories['items'], 'key');
        $this->assertContains('demo-featured-story-001', $storyKeys);
        $this->assertContains('demo-featured-story-002', $storyKeys);
        $this->assertContains('demo-featured-story-007', $storyKeys);

        $allItems = [];
        foreach ($homepage->sections('ar') as $section) {
            $allItems = array_merge($allItems, $section['items']);
        }

        $this->assertNotEmpty(array_filter(
            $allItems,
            static fn (array $item): bool => str_starts_with((string) $item['key'], 'article-'),
        ));
        $this->assertNotEmpty(array_filter(
            $allItems,
            static fn (array $item): bool => str_starts_with((string) $item['key'], 'project-'),
        ));
    }

    public function test_cleanup_deletes_only_demo_owned_records_and_verified_files(): void
    {
        $realStoryId = $this->createRealStory();

        $this->seed(DemoDatabaseSeeder::class);

        $demoMediaPaths = DB::table('media')
            ->whereIn('id', DB::table('settings')
                ->where('group', DemoSeedManifest::GROUP)
                ->where('key', 'like', 'key:media:%')
                ->select('value'))
            ->pluck('path')
            ->all();
        $this->assertNotEmpty($demoMediaPaths);

        foreach ($demoMediaPaths as $path) {
            $this->assertTrue(Storage::disk('public')->exists($path), $path);
        }

        $exitCode = Artisan::call('pcdr:demo:cleanup', ['--force' => true]);
        $this->assertSame(0, $exitCode);

        $this->assertSame(1, DB::table('success_stories')->count());
        $this->assertSame(1, DB::table('success_story_translations')->count());
        $this->assertSame(0, DB::table('articles')->count());
        $this->assertSame(0, DB::table('projects')->count());
        $this->assertSame(1, DB::table('success_stories')->where('id', $realStoryId)->count());
        $this->assertSame('محتوى حقيقي محفوظ', DB::table('success_story_translations')
            ->where('success_story_id', $realStoryId)
            ->where('locale', 'ar')
            ->value('title'));

        foreach ($demoMediaPaths as $path) {
            $this->assertFalse(Storage::disk('public')->exists($path), $path);
        }
    }

    public function test_seeding_is_blocked_in_production_even_with_preview_flags(): void
    {
        $previousEnvironment = app()->environment();

        app()->detectEnvironment(static fn (): string => 'production');
        config(['app.env' => 'production']);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Refusing to seed demo data: APP_ENV=production');

            (new DemoDatabaseSeeder)->run();
        } finally {
            app()->detectEnvironment(static fn () => $previousEnvironment);
            config(['app.env' => $previousEnvironment]);
        }
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return [
            'articles' => DB::table('articles')->count(),
            'projects' => DB::table('projects')->count(),
            'success_stories' => DB::table('success_stories')->count(),
            'article_translations' => DB::table('article_translations')->count(),
            'project_translations' => DB::table('project_translations')->count(),
            'success_story_translations' => DB::table('success_story_translations')->count(),
        ];
    }

    private function createRealStory(): int
    {
        $id = (int) DB::table('success_stories')->insertGetId([
            'status' => ContentStatus::Published->value,
            'published_at' => '2026-07-01 09:00:00',
            'cover_media_id' => null,
            'is_featured' => false,
            'display_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('success_story_translations')->insert([
            'success_story_id' => $id,
            'locale' => 'ar',
            'slug' => 'real-story-do-not-delete',
            'title' => 'محتوى حقيقي محفوظ',
            'short_description' => 'سجل غير توضيحي يجب أن يبقى بعد التنظيف.',
            'content' => '<p>محتوى حقيقي.</p>',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
