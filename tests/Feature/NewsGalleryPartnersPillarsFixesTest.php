<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SuccessStory;
use App\Models\User;
use App\Services\AccessManagementService;
use Database\Seeders\CmsStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsGalleryPartnersPillarsFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CmsStructureSeeder::class);
        Storage::fake('public');
    }

    public function test_public_media_news_listing_is_unified_and_excludes_non_news_content(): void
    {
        $newsCategory = ArticleCategory::factory()->create(['slug' => 'news']);
        $activityCategory = ArticleCategory::factory()->create(['slug' => 'activities']);

        $news = $this->article('Unified News', $newsCategory, '2026-05-10');
        $activity = $this->article('Unified Activity', $activityCategory, '2026-05-11');

        // Success story should not appear in news listing.
        $story = SuccessStory::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => 0,
        ]);
        $story->translations()->createMany([
            ['locale' => 'ar', 'slug' => 'story-ar', 'title' => 'قصة نجاح', 'short_description' => 'ملخص', 'content' => '<p>محتوى</p>'],
            ['locale' => 'en', 'slug' => 'story-en', 'title' => 'Success Story', 'short_description' => 'Summary', 'content' => '<p>Body</p>'],
        ]);

        $this->get(route('public.media.news', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/News')
                ->where('content.news.0.title', 'Unified Activity')
                ->where('content.news.1.title', 'Unified News')
                ->where('content.activities', [])
                ->has('content.items', 2)
            );

        $this->get(route('public.media.news', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/News')
                ->has('content.items', 2)
                ->where('content.items.0.title', 'Unified Activity')
                ->where('content.items.1.title', 'Unified News')
            );
    }

    public function test_news_detail_page_shows_selected_record_and_hides_unpublished(): void
    {
        $category = ArticleCategory::factory()->create(['slug' => 'news']);
        $published = $this->article('Published Detail', $category, '2026-05-10');
        $draft = $this->article('Draft Detail', $category, '2026-05-09', ContentStatus::Draft);

        $this->get(route('public.news.show', ['locale' => 'en', 'news' => 'published-detail']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Editorial/Detail')
                ->where('record.title', 'Published Detail')
                ->where('page.backUrl', '/en/media/news')
            );

        $this->get(route('public.news.show', ['locale' => 'ar', 'news' => 'published-detail-ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Editorial/Detail')
                ->where('record.title', 'Published Detail AR')
                ->where('page.backUrl', '/ar/media/news')
            );

        $this->get(route('public.news.show', ['locale' => 'en', 'news' => 'draft-detail']))
            ->assertNotFound();

        $this->get(route('public.news.show', ['locale' => 'en', 'news' => 'missing-slug']))
            ->assertNotFound();
    }

    public function test_success_story_cards_have_detail_pages_and_unpublished_are_hidden(): void
    {
        $published = SuccessStory::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => 0,
        ]);
        $published->translations()->createMany([
            ['locale' => 'ar', 'slug' => 'story-pub-ar', 'title' => 'قصة منشورة', 'short_description' => 'ملخص', 'content' => '<p>محتوى عربي</p>'],
            ['locale' => 'en', 'slug' => 'story-pub-en', 'title' => 'Published Story', 'short_description' => 'Summary', 'content' => '<p>English body</p>'],
        ]);

        $draft = SuccessStory::query()->create([
            'status' => ContentStatus::Draft,
            'published_at' => null,
            'display_order' => 1,
        ]);
        $draft->translations()->createMany([
            ['locale' => 'ar', 'slug' => 'story-draft-ar', 'title' => 'مسودة', 'short_description' => 'ملخص', 'content' => '<p>محتوى</p>'],
            ['locale' => 'en', 'slug' => 'story-draft-en', 'title' => 'Draft Story', 'short_description' => 'Summary', 'content' => '<p>Body</p>'],
        ]);

        $this->get(route('public.media.stories', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/Stories')
                ->has('content.stories.items', 1)
                ->where('content.stories.items.0.title', 'Published Story')
                ->where('content.stories.items.0.url', route('public.success-stories.show', ['locale' => 'en', 'story' => 'story-pub-en']))
            );

        $this->get(route('public.success-stories.show', ['locale' => 'en', 'story' => 'story-pub-en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Editorial/Detail')
                ->where('record.title', 'Published Story')
                ->where('page.backUrl', '/en/media/stories')
            );

        $this->get(route('public.success-stories.show', ['locale' => 'en', 'story' => 'story-draft-en']))
            ->assertNotFound();
    }

    public function test_pillars_create_page_has_translated_title_and_no_raw_keys(): void
    {
        $editor = $this->cmsEditor(['pillars.view', 'pillars.create']);

        $response = $this->actingAs($editor)->get(route('cms.pillars.create', ['locale' => 'ar']));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page): Assert => $page
            ->component('Cms/Content/Edit')
            ->where('pageTitle', 'الأهداف الاستراتيجية')
            ->where('pageDescription', 'إدارة الأهداف الاستراتيجية وترتيبها والتحكم في ظهورها على الموقع العام.')
        );

        $enResponse = $this->actingAs($editor)->get(route('cms.pillars.create', ['locale' => 'en']));
        $enResponse->assertOk();
        $enResponse->assertInertia(fn (Assert $page): Assert => $page
            ->component('Cms/Content/Edit')
            ->where('pageTitle', 'Strategic Goals')
            ->where('pageDescription', 'Manage strategic goals, their display order and their visibility on the public website.')
        );
    }

    private function article(string $title, ArticleCategory $category, string $date, ContentStatus $status = ContentStatus::Published): Article
    {
        $article = Article::query()->create([
            'status' => $status,
            'published_at' => $status === ContentStatus::Published ? now()->subDay() : null,
            'event_date' => $date,
            'article_category_id' => $category->id,
            'display_order' => 0,
            'is_featured' => false,
        ]);

        $slug = str($title)->slug()->toString();
        $article->translations()->createMany([
            ['locale' => 'ar', 'slug' => $slug . '-ar', 'title' => $title . ' AR', 'excerpt' => 'ملخص', 'body' => '<p>محتوى</p>'],
            ['locale' => 'en', 'slug' => $slug, 'title' => $title, 'excerpt' => 'Summary', 'body' => '<p>Body</p>'],
        ]);

        return $article;
    }

    private function cmsEditor(array $permissions): User
    {
        $role = Role::query()->create([
            'name' => 'editor-' . str()->random(6),
            'slug' => 'editor-' . str()->random(6),
        ]);

        foreach ($permissions as $name) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => str_replace('.', '_', $name)]
            );
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        app(AccessManagementService::class)->syncManagedPermissionState($role);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
