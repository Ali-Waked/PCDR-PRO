<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use App\Services\NavigationService;
use App\Services\SiteSettings;
use App\Services\WebsiteStructureService;
use Database\Seeders\CmsStructureSeeder;
use Database\Seeders\HomepagePrototypeContentSeeder;
use Database\Seeders\SiteSettingsSeeder;
use Database\Seeders\WebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class CmsHomepageNotificationsBoardUxFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_content_management_hides_irrelevant_and_duplicate_entries_only(): void
    {
        $this->seedPublicSite();

        $structure = app(WebsiteStructureService::class)->structure('ar');
        $keys = collect($structure['sections'])->pluck('key')->all();

        foreach ([
            'intro', 'framework', 'targets', 'community', 'knowledge', 'cta',
            'program_areas', 'partners', 'areas', 'about', 'vision_mission',
        ] as $hidden) {
            $this->assertNotContains($hidden, $keys, "Hidden key {$hidden} should not appear in CMS content management.");
            $this->assertDatabaseHas('homepage_sections', ['key' => $hidden]);
        }

        foreach (['hero', 'ticker', 'news', 'latest_projects', 'vision', 'mission', 'objectives'] as $kept) {
            $this->assertContains($kept, $keys, "Real section {$kept} should remain in CMS content management.");
        }
    }

    public function test_homepage_news_tabs_hide_disabled_source_and_keep_empty_state_for_enabled_empty_source(): void
    {
        $this->seedPublicSite();
        $this->clearHomepageItems('news', ['article-%']);
        $this->clearHomepageItems('latest_projects', ['project-%']);
        app(HomepageService::class)->flush();

        // Both enabled but empty: section present, both tab labels present, no items.
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $news = collect($props['sections'])->firstWhere('key', 'news');
        $this->assertNotNull($news);
        $this->assertSame('News', $news['tabLabels']['news'] ?? null);
        $this->assertSame('Projects', $news['tabLabels']['projects'] ?? null);
        $this->assertSame([], $news['items'] ?? []);

        // Disable projects source: projects tab must disappear, news tab remains.
        HomepageSection::query()->where('key', 'latest_projects')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $news = collect($props['sections'])->firstWhere('key', 'news');
        $this->assertNotNull($news);
        $this->assertArrayHasKey('news', $news['tabLabels'] ?? []);
        $this->assertArrayNotHasKey('projects', $news['tabLabels'] ?? []);

        // Disable news too: entire merged section must be hidden.
        HomepageSection::query()->where('key', 'news')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $this->assertNull(collect($props['sections'])->firstWhere('key', 'news'));
    }

    public function test_homepage_about_tabs_order_and_independent_visibility(): void
    {
        $this->seedPublicSite();
        app(HomepageService::class)->flush();

        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $this->assertNotNull($about);
        $tabKeys = array_keys((array) ($about['tabLabels'] ?? []));
        $this->assertSame(['vision', 'objectives', 'mission'], array_values(array_intersect(['vision', 'objectives', 'mission'], $tabKeys)));

        // Disable goals only.
        HomepageSection::query()->where('key', 'objectives')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $tabLabels = (array) ($about['tabLabels'] ?? []);
        $this->assertArrayHasKey('vision', $tabLabels);
        $this->assertArrayHasKey('mission', $tabLabels);
        $this->assertArrayNotHasKey('objectives', $tabLabels);

        // Disable vision only (re-enable goals).
        HomepageSection::query()->where('key', 'objectives')->update(['is_enabled' => true]);
        HomepageSection::query()->where('key', 'vision')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $tabLabels = (array) ($about['tabLabels'] ?? []);
        $this->assertArrayNotHasKey('vision', $tabLabels);
        $this->assertArrayHasKey('objectives', $tabLabels);
        $this->assertArrayHasKey('mission', $tabLabels);

        // Disable mission only (re-enable vision).
        HomepageSection::query()->where('key', 'vision')->update(['is_enabled' => true]);
        HomepageSection::query()->where('key', 'mission')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $tabLabels = (array) ($about['tabLabels'] ?? []);
        $this->assertArrayHasKey('vision', $tabLabels);
        $this->assertArrayHasKey('objectives', $tabLabels);
        $this->assertArrayNotHasKey('mission', $tabLabels);

        // All three disabled: no about tab labels.
        HomepageSection::query()->whereIn('key', ['vision', 'mission', 'objectives', 'vision_mission'])->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $tabLabels = is_array($about['tabLabels'] ?? null) ? $about['tabLabels'] : [];
        $this->assertArrayNotHasKey('vision', $tabLabels);
        $this->assertArrayNotHasKey('mission', $tabLabels);
        $this->assertArrayNotHasKey('objectives', $tabLabels);
    }

    public function test_mission_principles_are_dashboard_manageable_and_public_renders_only_enabled_ordered_records(): void
    {
        $this->seedPublicSite();
        $user = $this->userWithPermissions(['homepage.update']);
        $section = HomepageSection::query()->where('key', 'about')->firstOrFail();
        HomepageSectionItem::query()->where('homepage_section_id', $section->id)->where('item_key', 'like', 'value-%')->delete();
        app(HomepageService::class)->flush();

        $this->actingAs($user)->post(route('cms.vision-mission.principles.store', ['locale' => 'en']), [
            'is_published' => true,
            'translations' => [
                'ar' => ['title' => 'مبدأ أول'],
                'en' => ['title' => 'First principle'],
            ],
        ])->assertRedirect();

        $this->actingAs($user)->post(route('cms.vision-mission.principles.store', ['locale' => 'en']), [
            'is_published' => true,
            'translations' => [
                'ar' => ['title' => 'مبدأ ثاني'],
                'en' => ['title' => 'Second principle'],
            ],
        ])->assertRedirect();

        $this->actingAs($user)->post(route('cms.vision-mission.principles.store', ['locale' => 'en']), [
            'is_published' => false,
            'translations' => [
                'ar' => ['title' => 'مبدأ مخفي'],
                'en' => ['title' => 'Hidden principle'],
            ],
        ])->assertRedirect();

        $principles = HomepageSectionItem::query()
            ->where('homepage_section_id', $section->id)
            ->where('item_key', 'like', 'value-%')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $principles);

        $first = $principles[0];
        $second = $principles[1];
        $hidden = $principles[2];

        // Reorder: second before first.
        $this->actingAs($user)->post(route('cms.vision-mission.principles.reorder', ['locale' => 'en']), [
            'order' => [
                ['id' => $second->id, 'sort_order' => 0],
                ['id' => $first->id, 'sort_order' => 1],
                ['id' => $hidden->id, 'sort_order' => 2],
            ],
        ])->assertRedirect();

        // Toggle hidden on, then off again to confirm toggle works.
        $this->actingAs($user)->patch(route('cms.vision-mission.principles.toggle', ['locale' => 'en', 'homepageSectionItem' => $hidden->id]), [
            'is_published' => true,
        ])->assertRedirect();
        $this->actingAs($user)->patch(route('cms.vision-mission.principles.toggle', ['locale' => 'en', 'homepageSectionItem' => $hidden->id]), [
            'is_published' => false,
        ])->assertRedirect();

        // Update first principle.
        $this->actingAs($user)->put(route('cms.vision-mission.principles.update', ['locale' => 'en', 'homepageSectionItem' => $first->id]), [
            'is_published' => true,
            'translations' => [
                'ar' => ['title' => 'مبدأ أول معدل'],
                'en' => ['title' => 'First principle updated'],
            ],
        ])->assertRedirect();

        app(HomepageService::class)->flush();
        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $items = collect((array) ($about['items'] ?? []));
        $publicPrinciples = $items
            ->filter(fn (array $item): bool => str_starts_with((string) ($item['key'] ?? ''), 'value-'))
            ->values();

        $this->assertCount(2, $publicPrinciples);
        $this->assertSame('Second principle', $publicPrinciples[0]['title'] ?? $publicPrinciples[0]['label'] ?? null);
        $this->assertSame('First principle updated', $publicPrinciples[1]['title'] ?? $publicPrinciples[1]['label'] ?? null);

        // AR parity
        $propsAr = $this->inertiaProps($this->get('/ar')->assertOk());
        $aboutAr = collect($propsAr['sections'])->firstWhere('key', 'about');
        $itemsAr = collect((array) ($aboutAr['items'] ?? []));
        $publicPrinciplesAr = $itemsAr
            ->filter(fn (array $item): bool => str_starts_with((string) ($item['key'] ?? ''), 'value-'))
            ->values();
        $this->assertSame('مبدأ ثاني', $publicPrinciplesAr[0]['title'] ?? $publicPrinciplesAr[0]['label'] ?? null);
        $this->assertSame('مبدأ أول معدل', $publicPrinciplesAr[1]['title'] ?? $publicPrinciplesAr[1]['label'] ?? null);

        // Delete one and confirm.
        $this->actingAs($user)->delete(route('cms.vision-mission.principles.destroy', ['locale' => 'en', 'homepageSectionItem' => $second->id]))
            ->assertRedirect();
        $this->assertDatabaseMissing('homepage_section_items', ['id' => $second->id]);
    }

    public function test_board_page_uses_light_gray_stage_and_white_cards(): void
    {
        $source = (string) file_get_contents(resource_path('js/Pages/Public/About/Board.vue'));
        $this->assertStringContainsString('background: var(--bg);', $source);
        $this->assertStringContainsString('/* Established light gray page background; member cards remain white. */', $source);
        $this->assertStringContainsString('background: var(--surface);', $source);
        $this->assertStringContainsString('border: 1px solid var(--line);', $source);
    }

    private function seedPublicSite(): void
    {
        $this->seed(SiteSettingsSeeder::class);
        $this->seed(WebsiteSeeder::class);
        $this->seed(HomepagePrototypeContentSeeder::class);
        $this->seed(CmsStructureSeeder::class);
        app(SiteSettings::class)->flush();
        app(HomepageService::class)->flush();
        app(NavigationService::class)->flush();
    }

    private function clearHomepageItems(string $sectionKey, array $prefixes = []): void
    {
        $section = HomepageSection::query()->where('key', $sectionKey)->first();
        if ($section === null) {
            return;
        }
        HomepageSectionItem::query()->where('homepage_section_id', $section->id)->delete();
    }

    /** @param list<string> $permissions */
    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'ux-fix-'.Str::lower(Str::random(10)),
            'name' => 'UX fix tester',
        ]);
        foreach ($permissions as $permission) {
            $record = Permission::query()->firstOrCreate(
                ['key' => $permission],
                ['name' => $permission, 'module' => 'website'],
            );
            $role->permissions()->attach($record);
        }
        app(AccessManagementService::class)->syncRoles($user, [$role->id]);

        return $user;
    }

    /** @return array<string, mixed> */
    private function inertiaProps(TestResponse $response): array
    {
        $html = str_replace('\\/', '/', (string) $response->getContent());
        $this->assertSame(1, preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $html, $matches));
        $page = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($page);

        return array_merge((array) ($page['props'] ?? []), ['component' => $page['component'] ?? null]);
    }
}
