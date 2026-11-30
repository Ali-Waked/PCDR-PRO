<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\MediaType;
use App\Enums\ProjectStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\Tag;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CmsContentRedesignTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    private const BOOTSTRAP_EMAIL = 'cms-redesign@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cms.bootstrap.email', self::BOOTSTRAP_EMAIL);
        config()->set('cms.local_auth_enabled', true);
        Storage::fake('public');
        Storage::fake('private');
    }

    private function bootstrapUser(): User
    {
        return User::factory()->create([
            'name' => 'CMS Redesign Editor',
            'email' => self::BOOTSTRAP_EMAIL,
            'password' => Hash::make('password'),
        ]);
    }

    private function login(): User
    {
        $user = $this->bootstrapUser();
        $this->actingAs($user);

        return $user;
    }

    private function createPillar(string $code, string $title): StrategicPillar
    {
        $pillar = StrategicPillar::create([
            'status' => ContentStatus::Published->value,
            'display_order' => 1,
        ]);

        foreach (['ar' => $title, 'en' => $code.' goal'] as $locale => $value) {
            $pillar->translations()->create([
                'locale' => $locale,
                'title' => $value,
            ]);
        }

        return $pillar;
    }

    private function createImage(string $name): Media
    {
        return Media::create([
            'uuid' => (string) Str::uuid(),
            'disk' => 'public',
            'path' => 'media/2026/11/'.$name,
            'type' => MediaType::Image->value,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => 1024,
            'width' => 800,
            'height' => 600,
            'checksum' => hash('sha256', $name),
            'original_name' => $name,
            'is_restricted' => false,
        ]);
    }

    /** @return array<string, mixed> */
    private function projectPayload(string $slug, array $extra = []): array
    {
        return array_merge([
            'status' => ContentStatus::Draft->value,
            'published_at' => null,
            'display_order' => 0,
            'lifecycle_status' => ProjectStatus::Planned->value,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'translations' => [
                'ar' => [
                    'title' => 'مشروع '.$slug,
                    'slug' => $slug.'-ar',
                    'summary' => 'ملخص عربي',
                    'description' => '<p>وصف عربي</p>',
                    'objectives' => 'أهداف المشروع',
                    'seo_title' => 'SEO عربي',
                    'seo_description' => 'وصف سيو عربي',
                ],
                'en' => [
                    'title' => 'Project '.$slug,
                    'slug' => $slug.'-en',
                    'summary' => 'English summary',
                    'description' => '<p>English description</p>',
                    'objectives' => 'Project objectives',
                    'seo_title' => 'English SEO',
                    'seo_description' => 'English SEO description',
                ],
            ],
        ], $extra);
    }

    /** @return array<string, mixed> */
    private function articlePayload(string $slug, array $extra = []): array
    {
        return array_merge([
            'status' => ContentStatus::Draft->value,
            'published_at' => null,
            'display_order' => 0,
            'publication_date' => '2026-11-29',
            'translations' => [
                'ar' => [
                    'title' => 'خبر '.$slug,
                    'slug' => $slug.'-ar',
                    'excerpt' => 'ملخص الخبر',
                    'body' => '<p>نص الخبر</p>',
                    'seo_title' => 'SEO عربي',
                    'seo_description' => 'وصف سيو عربي',
                ],
                'en' => [
                    'title' => 'News '.$slug,
                    'slug' => $slug.'-en',
                    'excerpt' => 'News summary',
                    'body' => '<p>News body</p>',
                    'seo_title' => 'English SEO',
                    'seo_description' => 'English SEO description',
                ],
            ],
        ], $extra);
    }

    private function createProject(
        string $slug,
        ProjectStatus $stage,
        ContentStatus $workflow,
        ?StrategicPillar $pillar = null,
        ?Media $image = null,
    ): Project {
        $project = Project::create([
            'status' => $stage->value,
            'workflow_status' => $workflow->value,
            'strategic_pillar_id' => $pillar?->getKey(),
            'featured_image_id' => $image?->getKey(),
            'published_at' => $workflow === ContentStatus::Published ? now()->subDay() : null,
        ]);

        foreach (['ar' => 'مشروع '.$slug, 'en' => 'Project '.$slug] as $locale => $title) {
            $project->translations()->create([
                'locale' => $locale,
                'slug' => $slug.'-'.$locale,
                'title' => $title,
                'summary' => 'Summary '.$slug,
            ]);
        }

        return $project;
    }

    private function createArticle(
        string $slug,
        ContentStatus $status,
        ?ArticleCategory $category = null,
        ?Tag $tag = null,
        bool $featured = false,
    ): Article {
        $article = Article::create([
            'status' => $status->value,
            'article_category_id' => $category?->getKey(),
            'is_featured' => $featured,
            'published_at' => $status === ContentStatus::Published ? now()->subDay() : null,
        ]);

        foreach (['ar' => 'خبر '.$slug, 'en' => 'News '.$slug] as $locale => $title) {
            $article->translations()->create([
                'locale' => $locale,
                'slug' => $slug.'-'.$locale,
                'title' => $title,
                'excerpt' => 'Excerpt '.$slug,
            ]);
        }

        if ($tag !== null) {
            $article->tags()->attach($tag);
        }

        return $article;
    }

    private function createCategory(string $slug, string $name): ArticleCategory
    {
        $category = ArticleCategory::create(['slug' => $slug, 'display_order' => 1]);
        foreach (['ar' => $name, 'en' => $slug.' category'] as $locale => $value) {
            $category->translations()->create(['locale' => $locale, 'name' => $value]);
        }

        return $category;
    }

    private function createTag(string $slug, string $name): Tag
    {
        $tag = Tag::create(['slug' => $slug]);
        foreach (['ar' => $name, 'en' => $slug.' tag'] as $locale => $value) {
            $tag->translations()->create(['locale' => $locale, 'name' => $value]);
        }

        return $tag;
    }

    public function test_projects_index_and_edit_preserve_lifecycle_relations_and_media(): void
    {
        $this->login();
        $pillar = $this->createPillar('ED', 'التعليم');
        $image = $this->createImage('project-cover.png');
        $ongoing = $this->createProject('school', ProjectStatus::Ongoing, ContentStatus::Published, $pillar, $image);
        $this->createProject('clinic', ProjectStatus::Planned, ContentStatus::Draft, $pillar);

        $this->get(route('cms.projects.index', [
            'locale' => self::LOCALE,
            'pillar' => $pillar->getKey(),
            'project_status' => 'ongoing',
            'status' => 'published',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Cms/Content/Index')
            ->where('pageTitle', __('website.ui.cms_projects_page.title', [], self::LOCALE))
            ->where('items.0.id', $ongoing->getKey())
            ->where('items.0.strategicGoal', 'التعليم')
            ->where('items.0.projectStatus', 'ongoing')
            ->where('items.0.projectStatusLabel', 'قيد التنفيذ')
            ->where('items.0.cover.url', $image->url())
            ->where('pagination.total', 1)
            ->where('filterOptions.1.key', 'project_status')
            ->where('counts.published', 1)
            ->etc(),
        );

        $this->get(route('cms.projects.edit', [
            'locale' => self::LOCALE,
            'content' => $ongoing->getKey(),
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Cms/Content/Edit')
            ->where('resource', 'projects')
            ->where('pageTitle', __('website.ui.cms_projects_page.title', [], self::LOCALE))
            ->where('record.attributes.lifecycle_status', 'ongoing')
            ->where('record.status', 'published')
            ->where('options.projectStatuses.0.value', 'planned')
            ->where('options.media.0.id', $image->getKey())
            ->etc(),
        );
    }

    public function test_news_index_filters_featured_and_edit_restores_canonical_fields(): void
    {
        $this->login();
        $featured = $this->createArticle('featured', ContentStatus::Published, null, null, true);
        $this->createArticle('plain', ContentStatus::Draft, null, null, false);

        $this->get(route('cms.news.index', [
            'locale' => self::LOCALE,
            'featured' => '1',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Cms/Content/Index')
            ->where('pageTitle', __('website.ui.cms_news_page.title', [], self::LOCALE))
            ->where('filters.featured', '1')
            ->where('items.0.id', $featured->getKey())
            ->where('items.0.isFeatured', true)
            ->where('items.0.title', 'خبر featured')
            ->where('pagination.total', 1)
            ->where('filterOptions.1.key', 'featured')
            ->etc(),
        );

        $this->get(route('cms.news.index', ['locale' => self::LOCALE, 'featured' => '0']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pagination.total', 1)
                ->where('items.0.isFeatured', false)
                ->etc(),
            );

        $this->get(route('cms.news.edit', [
            'locale' => self::LOCALE,
            'content' => $featured->getKey(),
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Cms/Content/Edit')
            ->where('record.attributes.is_featured', true)
            ->where('record.status', 'published')
            ->etc(),
        );
    }

    public function test_forms_persist_relationships_media_and_revision_actor(): void
    {
        $user = $this->login();
        $pillar = $this->createPillar('PS', 'السلام');
        $image = $this->createImage('featured.png');

        $this->post(route('cms.projects.store', ['locale' => self::LOCALE]), $this->projectPayload('new-project', [
            'strategic_goal_id' => $pillar->getKey(),
            'lifecycle_status' => ProjectStatus::Ongoing->value,
            'cover_media_id' => $image->getKey(),
        ]))->assertRedirect();

        $project = Project::query()->where('featured_image_id', $image->getKey())->firstOrFail();
        $this->assertSame($pillar->getKey(), $project->strategic_pillar_id);
        $this->assertSame(ProjectStatus::Ongoing, $project->status);
        $this->assertSame(ContentStatus::Draft, $project->workflow_status);

        $this->put(route('cms.projects.update', [
            'locale' => self::LOCALE,
            'content' => $project->getKey(),
        ]), $this->projectPayload('new-project', [
            'lifecycle_status' => ProjectStatus::Completed->value,
        ]))->assertRedirect();

        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);
        $this->assertSame(ContentStatus::Draft, $project->fresh()->workflow_status);

        $this->post(route('cms.news.store', ['locale' => self::LOCALE]), $this->articlePayload('new-news', [
            'is_featured' => true,
        ]))->assertRedirect();

        $article = Article::query()->where('is_featured', true)->firstOrFail();
        $this->assertTrue($article->is_featured);

        $revision = ContentRevision::query()->latest('id')->firstOrFail();
        $this->assertSame($user->name, $revision->actor?->name);
        $this->assertSame(self::LOCALE, $revision->locale);

        $this->put(route('cms.news.update', [
            'locale' => self::LOCALE,
            'content' => $article->getKey(),
        ]), $this->articlePayload('new-news', ['is_featured' => false]))->assertRedirect();

        $this->assertFalse($article->fresh()->is_featured);
    }

    public function test_project_transitions_are_permission_aware_and_preserve_executed_workflow_graph(): void
    {
        $this->login();
        $project = $this->createProject('workflow', ProjectStatus::Planned, ContentStatus::Draft);

        $this->get(route('cms.projects.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('transitions.draft', fn ($actions) => in_array('pending_review', array_column($actions->all(), 'value'), true))
                ->where('transitions.draft.0.confirmation', null)
                ->where('filters.status', 'all')
                ->etc(),
            );

        $this->post(route('cms.projects.status', [
            'locale' => self::LOCALE,
            'content' => $project->getKey(),
        ]), ['status' => 'pending_review'])->assertRedirect();

        $this->assertSame(ContentStatus::PendingReview, $project->fresh()->workflow_status);

        $viewer = User::factory()->create(['email' => 'viewer-redesign@example.test']);
        app(AccessManagementService::class)->syncRoles($viewer, []);
        $role = Role::create(['key' => 'projects-view-only', 'name' => 'Viewer']);
        $permission = Permission::create([
            'key' => 'projects.view',
            'name' => 'View projects',
            'module' => 'content',
        ]);
        $role->permissions()->attach($permission);
        app(AccessManagementService::class)->syncRoles($viewer, [$role->getKey()]);

        $this->actingAs($viewer)
            ->get(route('cms.projects.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.create', false)
                ->where('transitions.pending_review', [])
                ->etc(),
            );

        $this->post(route('cms.projects.status', [
            'locale' => self::LOCALE,
            'content' => $project->getKey(),
        ]), ['status' => 'published'])->assertForbidden();
    }
}
