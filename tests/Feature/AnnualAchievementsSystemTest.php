<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\AchievementMetric;
use App\Models\AchievementYear;
use App\Models\HomepageSection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\AchievementService;
use App\Services\HomepageService;
use Database\Seeders\Demo\DemoAchievementsSeeder;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AnnualAchievementsSystemTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const PERMISSIONS = [
        'achievements.view', 'achievements.create', 'achievements.update',
        'achievements.delete', 'achievements.publish',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();
        Artisan::call('pcdr:permissions:sync');
    }

    public function test_admin_dashboard_renders_for_authorized_users_and_is_denied_to_others(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS))
            ->get(route('admin.achievements.index', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Achievements/Index')
                ->has('years')
                ->has('summary')
                ->has('reportTypes')
                ->has('statuses')
                ->where('can.create', true)
                ->where('can.update', true)
                ->where('can.delete', true)
                ->where('can.publish', true));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.achievements.index', ['locale' => 'ar']))
            ->assertForbidden();
    }

    public function test_year_creation_rejects_duplicates_and_enforces_publication_rules(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AchievementYear::factory()->create(['year' => 2031]);

        $this->actingAs($user)
            ->post(route('admin.achievements.store', ['locale' => 'en']), $this->yearData(2031))
            ->assertSessionHasErrors('year');

        $this->actingAs($user)
            ->post(route('admin.achievements.store', ['locale' => 'en']), $this->yearData(2032, 'draft', true))
            ->assertSessionHasErrors('is_default');

        $this->assertDatabaseMissing('achievement_years', ['year' => 2032]);

        $response = $this->actingAs($user)
            ->post(route('admin.achievements.store', ['locale' => 'en']), $this->yearData(2032, 'published', true));
        $created = AchievementYear::query()->where('year', 2032)->firstOrFail();
        $response->assertRedirect(route('admin.achievements.edit', ['locale' => 'en', 'year' => $created->getKey()]));

        $this->assertDatabaseHas('achievement_years', [
            'year' => 2032,
            'status' => 'published',
            'is_default' => true,
        ]);
    }

    public function test_dialog_store_redirects_to_index(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user)
            ->post(route('admin.achievements.store', ['locale' => 'en']), $this->yearData(2040, 'published', true) + ['dialog' => true])
            ->assertRedirect(route('admin.achievements.index', ['locale' => 'en']));
    }

    public function test_metrics_can_be_created_updated_deleted_reordered_and_ownership_is_enforced(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $first = AchievementYear::factory()->create(['year' => 2033]);
        $second = AchievementYear::factory()->create(['year' => 2034]);

        $response = $this->actingAs($user)
            ->post(route('admin.achievements.metrics.store', ['locale' => 'en', 'year' => $first->getKey()]), [
                'key' => 'families',
                'label_ar' => 'الأسر',
                'label_en' => 'Families',
                'value' => 125,
                'unit_ar' => 'أسرة',
                'unit_en' => 'families',
                'sort_order' => 2,
                'is_visible' => true,
            ]);
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $metric = AchievementMetric::query()->where('key', 'families')->firstOrFail();
        $this->assertSame(2, (int) $metric->sort_order);

        $this->actingAs($user)
            ->put(route('admin.achievements.metrics.update', ['locale' => 'en', 'year' => $first->getKey(), 'metric' => $metric->getKey()]), [
                'key' => 'families',
                'label_ar' => 'الأسر المستفيدة',
                'label_en' => 'Benefiting families',
                'value' => 250,
                'sort_order' => 2,
                'is_visible' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('250.00', (string) $metric->fresh()->value);

        $this->actingAs($user)
            ->put(route('admin.achievements.metrics.update', ['locale' => 'en', 'year' => $second->getKey(), 'metric' => $metric->getKey()]), [
                'key' => 'families',
                'label_ar' => 'الأسر',
                'label_en' => 'Families',
                'value' => 1,
            ])
            ->assertNotFound();

        $other = AchievementMetric::factory()->create(['achievement_year_id' => $first->getKey(), 'key' => 'other']);

        $this->actingAs($user)
            ->post(route('admin.achievements.metrics.reorder', ['locale' => 'en', 'year' => $first->getKey()]), [
                'ids' => [$other->getKey(), $metric->getKey()],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, (int) $other->fresh()->sort_order);
        $this->assertSame(1, (int) $metric->fresh()->sort_order);

        $this->actingAs($user)
            ->delete(route('admin.achievements.metrics.destroy', ['locale' => 'en', 'year' => $first->getKey(), 'metric' => $metric->getKey()]))
            ->assertRedirect();

        $this->assertDatabaseMissing('achievement_metrics', ['id' => $metric->getKey()]);
    }

    public function test_public_page_exposes_only_published_years_and_visible_metrics(): void
    {
        $draft = AchievementYear::factory()->create(['year' => 2040, 'status' => 'draft', 'published_at' => null]);
        AchievementMetric::factory()->create(['achievement_year_id' => $draft->getKey(), 'key' => 'secret']);
        $archived = AchievementYear::factory()->create(['year' => 2039, 'status' => 'archived']);
        AchievementMetric::factory()->create(['achievement_year_id' => $archived->getKey(), 'key' => 'old']);

        $published = AchievementYear::factory()->create([
            'year' => 2038,
            'status' => 'published',
            'report_type' => 'target',
            'is_default' => true,
        ]);
        AchievementMetric::factory()->create([
            'achievement_year_id' => $published->getKey(),
            'key' => 'visible',
            'label_ar' => 'مؤشر مرئي',
            'label_en' => 'Visible metric',
            'value' => 42,
        ]);
        AchievementMetric::factory()->hidden()->create([
            'achievement_year_id' => $published->getKey(),
            'key' => 'hidden',
            'label_ar' => 'مؤشر مخفي',
            'label_en' => 'Hidden metric',
        ]);

        $props = $this->inertiaProps($this->get('/ar/about/achievements')->assertOk());

        $this->assertSame([2038], array_column($props['years'], 'year'));
        $this->assertSame(2038, $props['selectedYear']);
        $this->assertSame('target', $props['reportType']);
        $this->assertSame(['visible'], array_column($props['metrics'], 'key'));
        $this->assertSame('مؤشر مرئي', $props['metrics'][0]['label']);

        $publicPayload = json_encode([
            'years' => $props['years'],
            'metrics' => $props['metrics'],
        ], JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('secret', $publicPayload);
        $this->assertStringNotContainsString('Hidden metric', $publicPayload);
    }

    public function test_year_selector_uses_query_parameter_default_and_unavailable_years(): void
    {
        $default = AchievementYear::factory()->create(['year' => 2026, 'is_default' => true]);
        $other = AchievementYear::factory()->create(['year' => 2025, 'is_default' => false]);
        AchievementMetric::factory()->create([
            'achievement_year_id' => $default->getKey(),
            'key' => 'default-metric',
        ]);
        AchievementMetric::factory()->create([
            'achievement_year_id' => $other->getKey(),
            'key' => 'other-metric',
        ]);

        $this->assertSame(2026, $this->inertiaProps($this->get('/en/about/achievements')->assertOk())['selectedYear']);

        $selected = $this->inertiaProps($this->get('/en/about/achievements?year=2025')->assertOk());
        $this->assertSame(2025, $selected['selectedYear']);
        $this->assertSame(['other-metric'], array_column($selected['metrics'], 'key'));

        $missing = $this->inertiaProps($this->get('/en/about/achievements?year=1999')->assertOk());
        $this->assertSame(2026, $missing['selectedYear']);
        $this->assertSame(1999, $missing['requestedYear']);
    }

    public function test_homepage_uses_the_same_achievement_source_and_existing_section_visibility(): void
    {
        $year = AchievementYear::factory()->create(['year' => 2035, 'is_default' => true]);
        AchievementMetric::factory()->create([
            'achievement_year_id' => $year->getKey(),
            'key' => 'home-metric',
            'label_ar' => 'مؤشر الرئيسية',
            'label_en' => 'Homepage metric',
            'value' => 77,
        ]);

        $section = HomepageSection::query()->create([
            'key' => 'impact',
            'page_key' => 'home',
            'type' => 'impact',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
            'is_enabled' => true,
            'display_order' => 2,
        ]);
        $section->translations()->create(['locale' => 'ar', 'title' => 'أثرنا في المجتمع']);
        app(HomepageService::class)->flush();

        $props = $this->inertiaProps($this->get('/ar')->assertOk());
        $this->assertSame(2035, $props['achievements']['year']);
        $this->assertSame('مؤشر الرئيسية', $props['achievements']['metrics'][0]['label']);
        $this->assertContains('impact', array_column($props['sections'], 'key'));

        $section->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();

        $disabled = $this->inertiaProps($this->get('/ar')->assertOk());
        $this->assertNotContains('impact', array_column($disabled['sections'], 'key'));
        $this->assertSame(2035, $disabled['achievements']['year'], 'Disabling the section must not delete achievements.');
        $this->get('/ar/about/achievements')->assertOk();
    }

    public function test_cache_is_invalidated_after_metric_changes(): void
    {
        $service = app(AchievementService::class);
        $year = AchievementYear::factory()->create(['year' => 2036, 'is_default' => true]);
        $metric = AchievementMetric::factory()->create([
            'achievement_year_id' => $year->getKey(),
            'key' => 'cached',
            'value' => 1,
        ]);

        $this->assertSame('1.00', (string) $service->homepagePayload('en')['metrics'][0]['value']);

        $service->saveMetric($year, [
            'key' => 'cached',
            'label_ar' => $metric->label_ar,
            'label_en' => $metric->label_en,
            'value' => 99,
            'sort_order' => $metric->sort_order,
            'is_visible' => true,
        ], $metric);

        $this->assertSame('99.00', (string) $service->homepagePayload('en')['metrics'][0]['value']);
    }

    public function test_public_page_recovers_from_unserializable_legacy_cache_payloads(): void
    {
        $year = AchievementYear::factory()->create(['year' => 2037, 'is_default' => true]);
        $metric = AchievementMetric::factory()->create([
            'achievement_year_id' => $year->getKey(),
            'key' => 'legacy-cache-metric',
            'label_en' => 'Legacy cache metric',
            'value' => 17,
        ]);

        Cache::swap(new Repository(new ArrayStore(true, false)));

        Cache::put('achievements.published-years', AchievementYear::query()->published()->get());
        Cache::put('achievements.year-'.$year->getKey(), AchievementYear::query()
            ->published()
            ->with(['metrics' => fn ($query) => $query->where('is_visible', true)])
            ->findOrFail($year->getKey()));

        $props = $this->inertiaProps($this->get('/en/about/achievements')->assertOk());

        $this->assertSame([2037], array_column($props['years'], 'year'));
        $this->assertSame(2037, $props['selectedYear']);
        $this->assertSame([$metric->key], array_column($props['metrics'], 'key'));
        $this->assertSame('17.00', (string) $props['metrics'][0]['value']);
    }

    public function test_2027_seeder_is_idempotent_and_never_overwrites_admin_values(): void
    {
        config([
            'preview.initialize' => true,
            'preview.demo_seed' => true,
        ]);

        $this->seed(DemoAchievementsSeeder::class);
        $this->seed(DemoAchievementsSeeder::class);

        $year = AchievementYear::query()->where('year', 2027)->firstOrFail();
        $this->assertSame('target', $year->report_type);
        $this->assertSame('draft', $year->status);
        $this->assertFalse((bool) $year->is_default);
        $this->assertSame(7, $year->metrics()->count());
        $this->assertSame([500, 50, 100, 100, 200, 500, 10], array_map(
            static fn (AchievementMetric $metric): int => (int) $metric->value,
            $year->metrics()->orderBy('sort_order')->get()->all(),
        ));

        $metric = $year->metrics()->where('key', 'food_security_families')->firstOrFail();
        $metric->update(['value' => 999]);
        $this->seed(DemoAchievementsSeeder::class);

        $this->assertSame(1, AchievementYear::query()->where('year', 2027)->count());
        $this->assertSame(7, $year->metrics()->count());
        $this->assertSame('999.00', (string) $metric->fresh()->value);
    }

    public function test_frontend_components_use_the_database_source_for_both_surfaces(): void
    {
        $public = (string) file_get_contents(resource_path('js/Pages/Public/About/Achievements.vue'));
        $this->assertStringContainsString('defineProps', $public);
        $this->assertStringContainsString('years', $public);
        $this->assertStringContainsString('selectedYear', $public);
        $this->assertStringContainsString('reportType', $public);
        $this->assertStringContainsString('@change="selectYear"', $public);
        $this->assertStringContainsString('مستهدفات عام', $public);
        $this->assertStringContainsString('إنجازات عام', $public);

        $home = (string) file_get_contents(resource_path('js/Pages/Public/Home.vue'));
        $this->assertStringContainsString("'achievements' => \$achievements->homepagePayload(\$locale)", (string) file_get_contents(app_path('Http/Controllers/Public/HomeController.php')));
        $this->assertStringContainsString(':achievements="section.key === \'impact\' ? props.achievements : null"', $home);

        $impact = (string) file_get_contents(resource_path('js/Components/RedesignHome/ProImpact.vue'));
        $this->assertStringContainsString('props.achievements?.metrics', $impact);
        $this->assertStringNotContainsString("content.items('impact', 'stat-')", $impact);
        $this->assertStringContainsString('id="targets"', $impact);
    }

    /** @param array<string, mixed> $overrides */
    private function yearData(int $year, string $status = 'published', bool $isDefault = false): array
    {
        return [
            'year' => $year,
            'title_ar' => "إنجازات $year",
            'title_en' => "Achievements $year",
            'report_type' => 'achieved',
            'status' => $status,
            'is_default' => $isDefault,
        ];
    }

    /** @param list<string> $keys */
    private function userWithPermissions(array $keys): User
    {
        $key = 'achievements-test-'.uniqid();
        $role = Role::query()->create([
            'key' => $key,
            'name' => 'Achievements Test '.$key,
            'is_system' => false,
        ]);

        $ids = [];
        foreach ($keys as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'website',
                'is_protected' => false,
            ]);
            $ids[] = $permission->getKey();
        }

        $role->permissions()->sync($ids);
        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }

    /** @return array<string, mixed> */
    private function inertiaProps(TestResponse $response): array
    {
        $html = str_replace('\\/', '/', (string) $response->getContent());

        $this->assertSame(
            1,
            preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $html, $matches),
            'Inertia page payload was not found in the HTML response.',
        );

        $page = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($page);

        return array_merge(
            (array) ($page['props'] ?? []),
            ['component' => (string) ($page['component'] ?? '')],
        );
    }
}
