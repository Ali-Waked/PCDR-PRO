<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\PublicContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class StrategicGoalsCmsTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    private const BOOTSTRAP_EMAIL = 'admin@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cms.bootstrap.email', self::BOOTSTRAP_EMAIL);
        config()->set('cms.local_auth_enabled', true);
    }

    public function test_index_uses_goals_copy_and_a_direct_visibility_filter(): void
    {
        $this->loginAsBootstrap();
        $this->createGoal(2, ContentStatus::Draft->value);

        $this->get(route('cms.pillars.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Pillars/Index')
                ->where('pageTitle', 'الأهداف الاستراتيجية')
                ->where('filters', ['search' => '', 'status' => 'all'])
                ->where('items.0.order', 2)
                ->where('items.0.title', 'هدف عربي')
                ->has('statuses', 2)
                ->missing('workflow')
                ->missing('transitions')
                ->etc(),
            );

        $this->get(route('cms.pillars.index', ['locale' => self::LOCALE, 'status' => 'published']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'published')
                ->has('items', 0)
                ->where('counts.all', 1)
                ->where('counts.draft', 1)
                ->etc(),
            );
    }

    public function test_edit_exposes_locale_preview_urls_and_no_media_options(): void
    {
        $this->loginAsBootstrap();
        $goal = $this->createGoal(4, ContentStatus::Published->value);

        $expected = [];
        foreach (['ar', 'en'] as $locale) {
            $expected[$locale] = route('public.about.objectives', ['locale' => $locale]).'#goal-'.$goal->getKey();
        }

        $this->get(route('cms.pillars.edit', ['locale' => 'en', 'content' => $goal->getKey()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Content/Edit')
                ->where('previewUrls', $expected)
                ->where('options.media', [])
                ->where('translations.ar.title', 'هدف عربي')
                ->where('translations.en.title', 'English goal')
                ->etc(),
            );
    }

    public function test_goals_editor_has_one_header_preview_control_and_no_bottom_preview(): void
    {
        $source = (string) file_get_contents(resource_path('js/Pages/Cms/Content/Edit.vue'));

        $this->assertSame(1, substr_count($source, "t('ui.cms_goals_page.preview')"));
        $this->assertSame(2, substr_count($source, '{{ goalsPreviewLabel }}'));
        $this->assertSame(2, substr_count($source, ':aria-label="goalsPreviewLabel"'));
        $this->assertStringContainsString('target="_blank"', $source);
        $this->assertStringContainsString('rel="noopener"', $source);
        $this->assertStringContainsString(':title="goalsPreviewDisabled"', $source);
        $this->assertStringContainsString('v-if="!isGoals && previewPath"', $source);
        $this->assertStringContainsString("if (form.processing) {\n        return\n    }", $source);
        $this->assertStringContainsString(':disabled="form.processing"', $source);
        $this->assertStringNotContainsString('form.code', $source);
    }

    public function test_create_update_delete_reorder_and_toggle_invalidate_goals_cache(): void
    {
        $this->loginAsBootstrap();
        $arKey = PublicContentService::goalsCacheKey('ar');
        $enKey = PublicContentService::goalsCacheKey('en');

        Cache::put($arKey, [['id' => 999]], 300);
        Cache::put($enKey, [['id' => 999]], 300);

        $this->post(route('cms.pillars.store', ['locale' => self::LOCALE]), $this->payload(5))
            ->assertRedirect(route('cms.pillars.edit', ['locale' => self::LOCALE, 'content' => 1]));

        $this->assertFalse(Cache::has($arKey));
        $this->assertFalse(Cache::has($enKey));

        $goal = StrategicPillar::query()->findOrFail(1);
        $this->assertSame(5, (int) $goal->display_order);
        $this->assertSame('هدف عربي', $goal->t('title', 'ar'));
        $this->assertSame('English goal', $goal->t('title', 'en'));

        Cache::put($arKey, [['id' => 999]], 300);
        Cache::put($enKey, [['id' => 999]], 300);

        $published = $this->payload(2, ContentStatus::Published->value, "سطر أول\nسطر ثانٍ", "First line\nSecond line");
        $this->put(route('cms.pillars.update', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), $published)
            ->assertRedirect();

        $this->assertFalse(Cache::has($arKey));
        $this->assertFalse(Cache::has($enKey));

        $goal->refresh();
        $this->assertSame('published', $goal->status->value);
        $this->assertNotNull($goal->published_at);
        $this->assertSame(2, (int) $goal->display_order);
        $this->assertSame("سطر أول\nسطر ثانٍ", $goal->t('description', 'ar'));

        $second = $this->createGoal(7, ContentStatus::Draft->value, 'ثاني', 'Second');
        $third = $this->createGoal(9, ContentStatus::Draft->value, 'ثالث', 'Third');

        Cache::put($arKey, [['id' => 999]], 300);
        $this->post(route('cms.pillars.reorder', ['locale' => self::LOCALE]), [
            'ids' => [$third->getKey(), $goal->getKey(), $second->getKey()],
        ])->assertRedirect();

        $this->assertFalse(Cache::has($arKey));
        $this->assertFalse(Cache::has($enKey));
        $this->assertSame(1, (int) $third->fresh()->display_order);
        $this->assertSame(2, (int) $goal->fresh()->display_order);
        $this->assertSame(3, (int) $second->fresh()->display_order);

        Cache::put($arKey, [['id' => 999]], 300);
        $this->delete(route('cms.pillars.destroy', ['locale' => self::LOCALE, 'content' => $goal->getKey()]))
            ->assertRedirect(route('cms.pillars.index', ['locale' => self::LOCALE]));

        $this->assertFalse(Cache::has($arKey));
        $this->assertFalse(Cache::has($enKey));
        $this->assertSoftDeleted('strategic_pillars', ['id' => $goal->getKey()]);
    }

    public function test_update_rejects_every_field_outside_the_goals_contract(): void
    {
        $this->loginAsBootstrap();
        $goal = $this->createGoal(1);

        $payload = $this->payload(3);
        foreach ([
            'code', 'slug', 'short_title', 'featured_image_id', 'is_featured',
            'seo_title', 'seo_description', 'objectives', 'target_groups', 'published_at',
        ] as $field) {
            $payload[$field] = 'removed';
        }
        foreach (['slug', 'short_title', 'objectives', 'target_groups', 'seo_title', 'seo_description'] as $field) {
            $payload['translations']['ar'][$field] = 'removed';
        }

        $this->put(route('cms.pillars.update', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), $payload)
            ->assertSessionHasErrors([
                'code', 'slug', 'short_title', 'featured_image_id', 'is_featured',
                'seo_title', 'seo_description', 'objectives', 'target_groups', 'published_at',
                'translations.ar.slug', 'translations.ar.short_title', 'translations.ar.objectives',
                'translations.ar.target_groups', 'translations.ar.seo_title', 'translations.ar.seo_description',
            ]);

        $goal->refresh();
        $this->assertSame(1, (int) $goal->display_order);
        $this->assertSame('هدف عربي', $goal->t('title', 'ar'));
    }

    public function test_validation_messages_follow_the_active_cms_locale(): void
    {
        $this->loginAsBootstrap();
        $arabic = $this->createGoal(1);
        $english = $this->createGoal(2, ContentStatus::Draft->value, 'عربية', 'English');

        $arabicPayload = $this->payload(1);
        $arabicPayload['translations']['en']['title'] = '';

        $this->put(route('cms.pillars.update', ['locale' => 'ar', 'content' => $arabic->getKey()]), $arabicPayload)
            ->assertSessionHasErrors('translations.en.title');

        $this->assertSame(
            'العنوان مطلوب.',
            session('errors')->get('translations.en.title')[0] ?? null,
        );

        $englishPayload = $this->payload(2);
        $englishPayload['translations']['ar']['title'] = '';

        $this->put(route('cms.pillars.update', ['locale' => 'en', 'content' => $english->getKey()]), $englishPayload)
            ->assertSessionHasErrors('translations.ar.title');

        $this->assertSame(
            'The title is required.',
            session('errors')->get('translations.ar.title')[0] ?? null,
        );
    }

    public function test_visibility_toggle_bypasses_workflow_and_requires_publish_permissions(): void
    {
        $this->loginAsBootstrap();
        $goal = $this->createGoal(1, ContentStatus::Draft->value);

        $this->postJson(route('cms.pillars.status', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), [
            'status' => 'published',
        ])->assertRedirect();

        $this->assertSame('published', $goal->fresh()->status->value);

        $editor = $this->userWith(['pillars.view', 'pillars.update', 'pillars.publish']);
        $this->actingAs($editor)
            ->postJson(route('cms.pillars.status', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), [
                'status' => 'draft',
            ])->assertForbidden();

        $this->putJson(route('cms.pillars.update', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), $this->payload(1))
            ->assertForbidden();

        $this->assertSame('published', $goal->fresh()->status->value);

        $publisher = $this->userWith(['pillars.view', 'pillars.update', 'pillars.publish', 'pillars.unpublish']);
        $this->actingAs($publisher)
            ->postJson(route('cms.pillars.status', ['locale' => self::LOCALE, 'content' => $goal->getKey()]), [
                'status' => 'draft',
            ])->assertRedirect();

        $this->assertSame('draft', $goal->fresh()->status->value);
        $this->assertNull($goal->fresh()->published_at);
    }

    private function loginAsBootstrap(): User
    {
        $user = User::factory()->create([
            'name' => 'CMS Admin',
            'email' => self::BOOTSTRAP_EMAIL,
            'password' => Hash::make('password'),
        ]);
        auth()->login($user);

        return $user;
    }

    /** @param list<string> $permissions */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'key' => 'goals-'.implode('-', $permissions),
            'name' => 'Goals editor',
        ]);

        foreach ($permissions as $permission) {
            $record = Permission::query()->firstOrCreate(
                ['key' => $permission],
                ['name' => $permission, 'module' => 'content'],
            );
            $role->permissions()->attach($record);
        }

        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }

    private function createGoal(
        int $order,
        string $status = ContentStatus::Draft->value,
        string $arabicTitle = 'هدف عربي',
        string $englishTitle = 'English goal',
    ): StrategicPillar {
        $goal = StrategicPillar::query()->create([
            'status' => $status,
            'published_at' => $status === ContentStatus::Published->value ? now()->subDay() : null,
            'display_order' => $order,
        ]);

        $goal->translations()->create([
            'locale' => 'ar',
            'title' => $arabicTitle,
            'description' => 'وصف عربي',
        ]);
        $goal->translations()->create([
            'locale' => 'en',
            'title' => $englishTitle,
            'description' => 'English description',
        ]);

        return $goal;
    }

    /** @return array<string, mixed> */
    private function payload(
        int $order,
        string $status = ContentStatus::Draft->value,
        string $arabicDescription = 'وصف عربي',
        string $englishDescription = 'English description',
    ): array {
        return [
            'status' => $status,
            'display_order' => $order,
            'translations' => [
                'ar' => ['title' => 'هدف عربي', 'description' => $arabicDescription],
                'en' => ['title' => 'English goal', 'description' => $englishDescription],
            ],
        ];
    }
}
