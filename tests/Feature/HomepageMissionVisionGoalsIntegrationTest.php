<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\HomepageSection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\User;
use App\Models\WebsiteOrganizationTranslation;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use App\Services\SiteSettings;
use App\Services\VisionMissionService;
use Database\Seeders\CmsStructureSeeder;
use Database\Seeders\HomepagePrototypeContentSeeder;
use Database\Seeders\SiteSettingsSeeder;
use Database\Seeders\WebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class HomepageMissionVisionGoalsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_homepage_payload_reads_mission_vision_and_published_goals_from_existing_sources(): void
    {
        $this->seedPublicSite();

        $copy = [
            'ar' => ['mission' => 'رسالة homepage', 'vision' => 'رؤية homepage'],
            'en' => ['mission' => 'Homepage mission copy', 'vision' => 'Homepage vision copy'],
        ];
        app(VisionMissionService::class)->update(['translations' => $copy]);

        $second = $this->createGoal(51, 'الهدف الثاني', 'Second homepage goal');
        $first = $this->createGoal(50, 'الهدف الأول', 'First homepage goal');
        $draft = $this->createGoal(49, 'هدف مخفي', 'Hidden homepage goal', ContentStatus::Draft);
        app(HomepageService::class)->flush();

        foreach ([
            'ar' => ['mission' => $copy['ar']['mission'], 'vision' => $copy['ar']['vision'], 'first' => 'الهدف الأول', 'second' => 'الهدف الثاني'],
            'en' => ['mission' => $copy['en']['mission'], 'vision' => $copy['en']['vision'], 'first' => 'First homepage goal', 'second' => 'Second homepage goal'],
        ] as $locale => $expected) {
            $props = $this->inertiaProps($this->get('/'.$locale)->assertOk());
            $about = collect($props['sections'])->firstWhere('key', 'about');
            $items = collect((array) ($about['items'] ?? []));

            $this->assertSame($expected['mission'], $items->firstWhere('key', 'mission')['body'] ?? null, $locale);
            $this->assertSame($expected['vision'], $items->firstWhere('key', 'vision')['body'] ?? null, $locale);

            $goals = $items
                ->filter(static fn (array $item): bool => str_starts_with((string) ($item['key'] ?? ''), 'pillar-'))
                ->values()
                ->all();
            $integrationGoals = array_values(array_filter(
                $goals,
                static fn (array $item): bool => in_array((int) ($item['id'] ?? 0), [$first->getKey(), $second->getKey()], true),
            ));

            $this->assertCount(2, $integrationGoals, $locale);
            $this->assertSame([$first->getKey(), $second->getKey()], array_column($integrationGoals, 'id'), $locale);
            $this->assertLessThan(
                (int) ($integrationGoals[1]['sortOrder'] ?? 0),
                (int) ($integrationGoals[0]['sortOrder'] ?? 0),
                $locale,
            );
            $this->assertSame([$expected['first'], $expected['second']], array_column($integrationGoals, 'title'), $locale);
            $this->assertStringNotContainsString((string) $draft->translations()->where('locale', $locale)->value('title'), json_encode($props, JSON_THROW_ON_ERROR));
        }
    }

    public function test_missing_organization_translations_do_not_expose_seeded_inline_copy(): void
    {
        $this->seedPublicSite();

        WebsiteOrganizationTranslation::query()->delete();
        app(HomepageService::class)->flush();

        foreach (['ar', 'en'] as $locale) {
            $props = $this->inertiaProps($this->get('/'.$locale)->assertOk());
            $about = collect($props['sections'])->firstWhere('key', 'about');
            $items = collect((array) ($about['items'] ?? []));

            $missionItem = $items->firstWhere('key', 'mission');
            $visionItem = $items->firstWhere('key', 'vision');

            $this->assertArrayHasKey('body', $missionItem, $locale);
            $this->assertArrayHasKey('body', $visionItem, $locale);
            $this->assertNull($missionItem['body'], $locale);
            $this->assertNull($visionItem['body'], $locale);
            $this->assertStringNotContainsString((string) config('website.mission.'.$locale), json_encode($props, JSON_THROW_ON_ERROR));
        }
    }

    public function test_existing_section_visibility_controls_hide_goals_and_statements_independently(): void
    {
        $this->seedPublicSite();
        $goal = $this->createGoal(60, 'هدف مرئي', 'Visible homepage goal');
        app(HomepageService::class)->flush();

        HomepageSection::query()->where('key', 'objectives')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();

        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $items = collect((array) ($about['items'] ?? []));

        $this->assertNull($items->firstWhere('key', 'pillar-'.$goal->getKey()));
        $this->assertNotNull($items->firstWhere('key', 'mission'));

        HomepageSection::query()->where('key', 'vision_mission')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();

        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $items = collect((array) ($about['items'] ?? []));

        $this->assertNull($items->firstWhere('key', 'mission'));
        $this->assertNull($items->firstWhere('key', 'vision'));
    }

    public function test_dashboard_edits_reach_the_homepage_inertia_payload_and_invalidate_caches(): void
    {
        $this->seedPublicSite();

        $user = $this->userWith([
            'homepage.update',
            'pillars.view',
            'pillars.create',
            'pillars.update',
            'pillars.publish',
        ]);

        $this->get('/en')->assertOk();

        $copy = [
            'ar' => ['vision' => 'رؤية بعد التعديل', 'mission' => 'رسالة بعد التعديل'],
            'en' => ['vision' => 'Edited homepage vision', 'mission' => 'Edited homepage mission'],
        ];

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), ['translations' => $copy])
            ->assertRedirect()
            ->assertSessionHas('flash.success');

        $this->actingAs($user)
            ->post(route('cms.pillars.store', ['locale' => 'en']), [
                'status' => ContentStatus::Published->value,
                'display_order' => 70,
                'translations' => [
                    'ar' => ['title' => 'هدف جديد', 'description' => 'وصف جديد'],
                    'en' => ['title' => 'Fresh homepage goal', 'description' => 'Fresh description'],
                ],
            ])
            ->assertRedirect();

        $props = $this->inertiaProps($this->get('/en')->assertOk());
        $about = collect($props['sections'])->firstWhere('key', 'about');
        $items = collect((array) ($about['items'] ?? []));

        $this->assertSame('Edited homepage mission', $items->firstWhere('key', 'mission')['body'] ?? null);
        $this->assertSame('Edited homepage vision', $items->firstWhere('key', 'vision')['body'] ?? null);
        $this->assertSame(
            'Fresh homepage goal',
            $items->firstWhere('key', 'pillar-'.(string) StrategicPillar::query()->where('display_order', 70)->value('id'))['title'] ?? null,
        );
    }

    public function test_invalid_dashboard_submissions_do_not_change_homepage_content(): void
    {
        $this->seedPublicSite();

        $user = $this->userWith([
            'homepage.update',
            'pillars.view',
            'pillars.create',
            'pillars.publish',
        ]);

        $before = $this->inertiaProps($this->get('/en')->assertOk());
        $beforeMission = collect((array) (collect($before['sections'])->firstWhere('key', 'about')['items'] ?? []))
            ->firstWhere('key', 'mission')['body'] ?? null;

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), [
                'translations' => [
                    'ar' => ['mission' => '', 'vision' => 'رؤية'],
                    'en' => ['mission' => 'Mission', 'vision' => ''],
                ],
            ])
            ->assertSessionHasErrors(['translations.ar.mission', 'translations.en.vision']);

        $this->actingAs($user)
            ->post(route('cms.pillars.store', ['locale' => 'en']), [
                'status' => ContentStatus::Published->value,
                'display_order' => 71,
                'translations' => [
                    'ar' => ['title' => ''],
                    'en' => ['title' => 'Invalid goal'],
                ],
            ])
            ->assertSessionHasErrors(['translations.ar.title']);

        $after = $this->inertiaProps($this->get('/en')->assertOk());
        $afterMission = collect((array) (collect($after['sections'])->firstWhere('key', 'about')['items'] ?? []))
            ->firstWhere('key', 'mission')['body'] ?? null;

        $this->assertSame($beforeMission, $afterMission);
        $this->assertSame(0, StrategicPillar::query()->where('display_order', 71)->count());
    }

    public function test_unauthorized_users_cannot_change_homepage_content(): void
    {
        $this->seedPublicSite();

        $user = User::factory()->create();
        $before = app(VisionMissionService::class)->translations();
        $goalCount = StrategicPillar::query()->count();

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), [
                'translations' => [
                    'ar' => ['mission' => 'غير مصرح', 'vision' => 'غير مصرح'],
                    'en' => ['mission' => 'Unauthorized', 'vision' => 'Unauthorized'],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('cms.pillars.store', ['locale' => 'en']), [
                'status' => ContentStatus::Published->value,
                'display_order' => 72,
                'translations' => [
                    'ar' => ['title' => 'غير مصرح'],
                    'en' => ['title' => 'Unauthorized goal'],
                ],
            ])
            ->assertForbidden();

        $this->assertSame($before, app(VisionMissionService::class)->translations());
        $this->assertSame($goalCount, StrategicPillar::query()->count());
    }

    public function test_vue_component_renders_authoritative_items_without_legacy_goal_copy(): void
    {
        $component = (string) file_get_contents(resource_path('js/Components/RedesignHome/ProAboutTabs.vue'));

        $this->assertStringContainsString("content.items('about', 'pillar-')", $component);
        $this->assertStringNotContainsString("content.items('about', 'objective-')", $component);
        $this->assertStringContainsString("bodyFor('mission')", $component);
        $this->assertStringContainsString("bodyFor('vision')", $component);
        $this->assertStringContainsString('emptyMission', $component);
        $this->assertStringContainsString('emptyObjectives', $component);
        $this->assertStringContainsString('emptyVision', $component);
        $this->assertStringContainsString('role="tablist"', $component);
        $this->assertStringContainsString('role="tabpanel"', $component);
        $this->assertStringContainsString('aria-selected', $component);
        $this->assertStringContainsString('@keydown="onKeydown($event, index)"', $component);
        $this->assertStringContainsString('tabindex="0"', $component);
        $this->assertStringContainsString('min-height:260px', $component);
        $this->assertStringContainsString('min-width: 760px', $component);
        $this->assertStringNotContainsString((string) config('website.mission.ar'), $component);
        $this->assertStringNotContainsString((string) config('website.vision.en'), $component);
    }

    private function seedPublicSite(): void
    {
        $this->seed(SiteSettingsSeeder::class);
        $this->seed(WebsiteSeeder::class);
        $this->seed(HomepagePrototypeContentSeeder::class);
        $this->seed(CmsStructureSeeder::class);

        app(SiteSettings::class)->flush();
        app(HomepageService::class)->flush();
    }

    /** @param list<string> $permissions */
    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'homepage-integration-'.Str::lower(Str::random(10)),
            'name' => 'Homepage integration tester',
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

    private function createGoal(
        int $order,
        string $arabicTitle,
        string $englishTitle,
        ContentStatus $status = ContentStatus::Published,
    ): StrategicPillar {
        $goal = StrategicPillar::query()->create([
            'status' => $status->value,
            'published_at' => $status === ContentStatus::Published ? now()->subMinute() : null,
            'display_order' => $order,
        ]);

        foreach (['ar' => $arabicTitle, 'en' => $englishTitle] as $locale => $title) {
            $goal->translations()->create([
                'locale' => $locale,
                'title' => $title,
                'description' => 'Homepage integration description',
            ]);
        }

        return $goal;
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

        return (array) ($page['props'] ?? []);
    }
}
