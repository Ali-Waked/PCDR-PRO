<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\ProjectStatus;
use App\Models\Article;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\SuccessStory;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use App\Support\RichText;
use Database\Seeders\CmsStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class EditorialContentRebuildTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CmsStructureSeeder::class);
        Storage::fake('public');
    }

    public function test_validation_identifies_the_exact_locale_and_field_for_editorial_content(): void
    {
        $editor = $this->editor(['news.view', 'news.create']);

        $this->actingAs($editor)
            ->post(route('cms.news.store', ['locale' => 'en']), [
                'status' => 'draft',
                'publication_date' => '2026-11-29',
                'translations' => [
                    'ar' => [
                        'slug' => 'arabic-news',
                        'title' => 'خبر عربي',
                        'content' => '<p>محتوى عربي</p>',
                    ],
                    'en' => [
                        'slug' => 'english-news',
                        'title' => 'English news',
                        'short_description' => 'English summary',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'translations.ar.short_description' => 'Arabic short description is required.',
                'translations.en.content' => 'English content is required.',
            ]);

        $this->assertSame(0, Article::query()->count());
    }

    public function test_project_validation_requires_a_lifecycle_and_a_valid_date_range(): void
    {
        $editor = $this->editor(['programs.view', 'programs.create']);

        $this->actingAs($editor)
            ->post(route('cms.projects.store', ['locale' => 'en']), [
                'status' => 'draft',
                'start_date' => '2026-11-20',
                'end_date' => '2026-11-10',
                'translations' => $this->translations('Project'),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'lifecycle_status' => 'Lifecycle status is required.',
                'end_date' => 'End date must be on or after the start date.',
            ]);

        $this->assertSame(0, Project::query()->count());
    }

    public function test_news_crud_maps_canonical_fields_to_authoritative_storage_and_invalidates_homepage_cache(): void
    {
        $editor = $this->editor([
            'news.view', 'news.create', 'news.update', 'news.delete', 'news.publish', 'news.unpublish',
        ]);
        $goal = $this->goal('Climate resilience');
        $cover = Media::factory()->publicImage()->create();

        // Warm the public projection before the write so a missing invalidation
        // would leave the stale empty snapshot in place.
        app(HomepageService::class)->sections('en');

        $this->actingAs($editor)
            ->post(route('cms.news.store', ['locale' => 'en']), $this->newsPayload($goal, $cover, 'Coastal restoration'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $article = Article::query()->firstOrFail();
        $this->assertSame('2026-11-29', $article->event_date?->toDateString());
        $this->assertSame($goal->getKey(), $article->strategic_pillar_id);
        $this->assertSame($cover->getKey(), $article->cover_media_id);
        $this->assertTrue($article->is_featured);
        $this->assertSame(ContentStatus::Published, $article->status);

        $english = $article->translations()->where('locale', 'en')->firstOrFail();
        $this->assertSame('English summary', $english->excerpt);
        $storedBody = (string) $english->body;
        $this->assertStringContainsString('data-media-id="'.$cover->getKey().'"', $storedBody);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/abcdefghijk', $storedBody);
        $this->assertStringNotContainsString('<script', $storedBody);
        $this->assertStringNotContainsString('javascript:', RichText::render($storedBody, 'en'));

        $homepageTitles = $this->sectionItems(app(HomepageService::class)->sections('en'))
            ->pluck('title')
            ->filter()
            ->values()
            ->all();
        $this->assertContains('Coastal restoration', $homepageTitles);

        $this->actingAs($editor)
            ->put(route('cms.news.update', ['locale' => 'en', 'content' => $article->getKey()]), $this->newsPayload(
                $goal,
                $cover,
                'Revised coastal restoration',
                'Revised English summary',
            ))
            ->assertRedirect();

        $this->assertSame(
            'Revised coastal restoration',
            $article->translations()->where('locale', 'en')->firstOrFail()->title,
        );
        $this->assertSame('Revised English summary', $article->fresh()->translations()->where('locale', 'en')->firstOrFail()->excerpt);

        $this->actingAs($editor)
            ->delete(route('cms.news.destroy', ['locale' => 'en', 'content' => $article->getKey()]))
            ->assertRedirect();

        $this->assertSoftDeleted('articles', ['id' => $article->getKey()]);
    }

    public function test_projects_persist_lifecycle_dates_and_shared_editorial_fields_without_featured(): void
    {
        $editor = $this->editor([
            'programs.view', 'programs.create', 'programs.update', 'programs.delete',
            'programs.publish', 'programs.unpublish',
        ]);
        $goal = $this->goal('Water access');
        $cover = Media::factory()->publicImage()->create();

        $payload = array_merge(['translations' => $this->translations('Water programme')], [
            'status' => 'published',
            'strategic_goal_id' => $goal->getKey(),
            'cover_media_id' => $cover->getKey(),
            'lifecycle_status' => 'ongoing',
            'start_date' => '2026-01-10',
            'end_date' => '2026-12-20',
            'is_featured' => true,
        ]);

        $this->actingAs($editor)
            ->post(route('cms.projects.store', ['locale' => 'en']), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $project = Project::query()->firstOrFail();
        $this->assertSame(ProjectStatus::Ongoing, $project->status);
        $this->assertSame(ContentStatus::Published, $project->workflow_status);
        $this->assertSame('2026-01-10', $project->start_date?->toDateString());
        $this->assertSame('2026-12-20', $project->end_date?->toDateString());
        $this->assertSame($goal->getKey(), $project->strategic_pillar_id);
        $this->assertSame($cover->getKey(), $project->featured_image_id);
        $this->assertNull($project->getAttribute('is_featured'));

        $english = $project->translations()->where('locale', 'en')->firstOrFail();
        $this->assertSame('English summary', $english->summary);
        $this->assertStringContainsString('<h2>English body</h2>', (string) $english->description);
        $this->assertStringNotContainsString('<script', (string) $english->description);

        $this->actingAs($editor)
            ->put(route('cms.projects.update', ['locale' => 'en', 'content' => $project->getKey()]), array_merge(
                $payload,
                ['lifecycle_status' => 'completed'],
            ))
            ->assertRedirect();

        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);

        $this->actingAs($editor)
            ->delete(route('cms.projects.destroy', ['locale' => 'en', 'content' => $project->getKey()]))
            ->assertRedirect();

        $this->assertSoftDeleted('projects', ['id' => $project->getKey()]);
    }

    public function test_success_stories_use_homepage_permissions_and_never_accept_a_strategic_goal(): void
    {
        $editor = $this->editor(['homepage.view', 'homepage.update']);
        $cover = Media::factory()->publicImage()->create();

        $this->actingAs($editor)
            ->post(route('cms.success-stories.store', ['locale' => 'en']), array_merge(['translations' => $this->translations('Community story')], [
                'status' => 'published',
                'cover_media_id' => $cover->getKey(),
                'is_featured' => true,
                'strategic_goal_id' => 999,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $story = SuccessStory::query()->firstOrFail();
        $this->assertTrue($story->is_featured);
        $this->assertSame($cover->getKey(), $story->cover_media_id);
        $this->assertFalse(Schema::hasColumn('success_stories', 'strategic_pillar_id'));

        $this->actingAs($editor)
            ->get(route('cms.success-stories.index', ['locale' => 'en', 'search' => 'Community']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/Content/Index')
                ->where('resource', 'success-stories')
                ->has('items', 1)
                ->where('items.0.title', 'Community story')
                ->where('pagination.total', 1));

        $this->actingAs($editor)
            ->put(route('cms.success-stories.update', ['locale' => 'en', 'content' => $story->getKey()]), array_merge(['translations' => $this->translations('Revised community story')], [
                'status' => 'published',
                'cover_media_id' => $cover->getKey(),
                'is_featured' => false,
            ]))
            ->assertRedirect();

        $this->assertFalse($story->fresh()->is_featured);
        $this->assertSame('Revised community story', $story->translations()->where('locale', 'en')->firstOrFail()->title);

        $this->actingAs($editor)
            ->delete(route('cms.success-stories.destroy', ['locale' => 'en', 'content' => $story->getKey()]))
            ->assertRedirect();

        $this->assertSoftDeleted('success_stories', ['id' => $story->getKey()]);
    }

    public function test_editorial_writes_are_denied_without_the_existing_module_permissions(): void
    {
        $viewer = $this->editor(['news.view', 'homepage.view']);

        $this->actingAs($viewer)
            ->post(route('cms.news.store', ['locale' => 'en']), $this->newsPayload(null, null, 'Forbidden news'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('cms.success-stories.store', ['locale' => 'en']), ['translations' => $this->translations('Forbidden story')])
            ->assertForbidden();

        $this->assertSame(0, Article::query()->count());
        $this->assertSame(0, SuccessStory::query()->count());
    }

    public function test_public_editorial_pages_are_db_only_exact_locale_and_never_fall_back(): void
    {
        $this->get('/en/news')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Editorial/Index')
                ->where('page.blocks.0.items', []));

        $cover = Media::factory()->publicImage()->create();
        $article = Article::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'event_date' => '2026-11-28',
            'is_featured' => true,
            'cover_media_id' => $cover->getKey(),
        ]);
        $article->translations()->create([
            'locale' => 'en',
            'slug' => 'english-news',
            'title' => 'English news',
            'excerpt' => 'English news summary',
            'body' => '<h2>English body</h2><script>alert(1)</script>',
        ]);

        $project = Project::query()->create([
            'status' => ProjectStatus::Ongoing,
            'workflow_status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $project->translations()->create([
            'locale' => 'ar',
            'slug' => 'arabic-project',
            'title' => 'مشروع عربي',
            'summary' => 'ملخص المشروع',
            'description' => '<h2>محتوى المشروع</h2>',
        ]);

        $story = SuccessStory::factory()->published()->create(['cover_media_id' => $cover->getKey()]);
        $story->translations()->create([
            'locale' => 'en',
            'slug' => 'english-story',
            'title' => 'English story',
            'short_description' => 'English story summary',
            'content' => '<p>English story body</p>',
        ]);

        $this->get('/en/news')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Public/Editorial/Index')
            ->where('page.blocks.0.items.0.title', 'English news')
            ->where('page.blocks.0.items.0.url', '/en/news/english-news'));

        $this->get('/en/news/english-news')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Public/Editorial/Detail')
            ->where('record.title', 'English news')
            ->where('record.content', fn (string $html): bool => str_contains($html, '<h2>English body</h2>')
                && ! str_contains($html, '<script')));
        $this->get('/ar/news/english-news')->assertNotFound();

        $this->get('/ar/projects')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('page.blocks.0.items.0.title', 'مشروع عربي')
            ->where('page.blocks.0.items.0.lifecycleLabel', 'قيد التنفيذ'));
        $this->get('/en/projects')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Public/Editorial/Index')
            ->where('page.blocks.0.items', []));
        $this->get('/ar/projects/arabic-project')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('record.slug', 'arabic-project'));
        $this->get('/en/projects/arabic-project')->assertNotFound();

        $this->get('/en/success-stories')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('page.blocks.0.items.0.title', 'English story')
            ->where('page.blocks.0.items.0.strategicGoal', null)
            ->where('page.blocks.0.items.0.url', '/en/success-stories/english-story'));
        $this->get('/en/success-stories/english-story')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Public/Editorial/Detail')
            ->where('record.title', 'English story'));
        $this->get('/ar/success-stories/english-story')->assertNotFound();
    }

    public function test_homepage_editorial_sections_use_authoritative_records_and_the_requested_locale_only(): void
    {
        $arabicArticle = Article::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'event_date' => '2026-11-28',
        ]);
        $arabicArticle->translations()->create([
            'locale' => 'ar',
            'slug' => 'arabic-only-news',
            'title' => 'خبر عربي فقط',
            'excerpt' => 'ملخص عربي',
            'body' => '<p>محتوى عربي</p>',
        ]);

        $inline = $this->section('stories')->items()->create([
            'item_type' => 'inline',
            'is_published' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $inline->translations()->create([
            'locale' => 'en',
            'title' => 'Inline placeholder story',
        ]);

        $englishTitles = $this->sectionItems(app(HomepageService::class)->sections('en'))
            ->pluck('title')
            ->filter()
            ->values()
            ->all();
        $this->assertNotContains('خبر عربي فقط', $englishTitles);
        $this->assertNotContains('Inline placeholder story', $englishTitles);

        $arabicTitles = $this->sectionItems(app(HomepageService::class)->sections('ar'))
            ->pluck('title')
            ->filter()
            ->values()
            ->all();
        $this->assertContains('خبر عربي فقط', $arabicTitles);
    }

    /** @param list<string> $permissions */
    private function editor(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'editorial-'.strtolower((string) Str::random(10)),
            'name' => 'Editorial tester',
        ]);

        foreach ($permissions as $permission) {
            $record = Permission::query()->firstOrCreate(
                ['key' => $permission],
                ['name' => $permission, 'module' => 'website'],
            );
            $role->permissions()->attach($record);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }

    private function goal(string $title): StrategicPillar
    {
        $goal = StrategicPillar::query()->create([
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
            'display_order' => 1,
        ]);
        $goal->translations()->create([
            'locale' => 'en',
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'title' => $title,
        ]);

        return $goal;
    }

    /** @return array<string, array<string, string>> */
    private function translations(string $subject): array
    {
        $slug = strtolower(str_replace(' ', '-', $subject));

        return [
            'ar' => [
                'slug' => $slug.'-ar',
                'title' => 'عنوان '.$subject,
                'short_description' => 'ملخص عربي',
                'content' => '<h2>محتوى عربي</h2>',
            ],
            'en' => [
                'slug' => $slug,
                'title' => $subject,
                'short_description' => 'English summary',
                'content' => '<h2>English body</h2><script>alert(1)</script>',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function newsPayload(?StrategicPillar $goal, ?Media $cover, string $title, string $summary = 'English summary'): array
    {
        $translations = $this->translations($title);
        $translations['en']['short_description'] = $summary;
        $translations['en']['content'] = '<p>'.str_repeat('word ', 220).'</p>'
            .'<p><img src="/storage/cover.png" data-media-id="'.($cover?->getKey() ?? 1).'" alt="Cover"></p>'
            .'<iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk"></iframe>'
            .'<script>alert(1)</script>';

        return array_merge(['translations' => $translations], [
            'status' => 'published',
            'publication_date' => '2026-11-29',
            'strategic_goal_id' => $goal?->getKey(),
            'cover_media_id' => $cover?->getKey(),
            'is_featured' => true,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return Collection<int, array<string, mixed>>
     */
    private function sectionItems(array $sections): Collection
    {
        return collect($sections)
            ->flatMap(static fn (array $section): array => $section['items'] ?? [])
            ->values();
    }

    private function section(string $key): HomepageSection
    {
        return HomepageSection::query()->where('key', $key)->firstOrFail();
    }
}
