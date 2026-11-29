<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WebsiteOrganization;
use App\Models\WebsiteOrganizationTranslation;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use App\Services\NavigationService;
use App\Services\SiteSettings;
use App\Services\VisionMissionService;
use Database\Seeders\CmsStructureSeeder;
use Database\Seeders\HomepagePrototypeContentSeeder;
use Database\Seeders\SiteSettingsSeeder;
use Database\Seeders\WebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class VisionMissionManagementTest extends TestCase
{
    use RefreshDatabase;

    private const VISION_AR = 'الريادة في العمل الإنساني والتنموي التشاركي، والمساهمة في بناء مجتمع فلسطيني أكثر قدرة على الصمود والتعافي، يتمتع فيه الأفراد والأسر بالكرامة والعدالة وتكافؤ الفرص.';

    private const VISION_EN = 'To lead participatory humanitarian and development work and to contribute to building a Palestinian society more capable of resilience and recovery, in which individuals and families enjoy dignity, justice and equal opportunity.';

    private const MISSION_AR = 'تنسيق الجهود الإنسانية وتعزيز الشراكات المحلية والدولية، وتقديم الاستجابات الإغاثية والتنموية المتكاملة، وتمكين الفئات الأكثر هشاشة، وتحسين الظروف المعيشية للأسر المتضررة والفقيرة، من خلال برامج مهنية ومستدامة تقوم على المشاركة المجتمعية والشفافية والمساءلة.';

    private const MISSION_EN = 'To coordinate humanitarian efforts, strengthen local and international partnerships, deliver integrated relief and development responses, empower the most vulnerable groups and improve the living conditions of affected and poor families through professional and sustainable programmes founded on community participation, transparency and accountability.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_initialization_seeds_the_existing_frontend_values_in_both_languages(): void
    {
        app(VisionMissionService::class)->initialize();

        $organization = WebsiteOrganization::query()->with('translations')->firstOrFail();

        $this->assertSame(1, WebsiteOrganization::query()->count());
        $this->assertSame(2, $organization->translations()->count());

        foreach ([
            'ar' => ['vision' => self::VISION_AR, 'mission' => self::MISSION_AR, 'visionTitle' => 'رؤيتنا', 'missionTitle' => 'رسالتنا'],
            'en' => ['vision' => self::VISION_EN, 'mission' => self::MISSION_EN, 'visionTitle' => 'Our vision', 'missionTitle' => 'Our mission'],
        ] as $locale => $expected) {
            $translation = $organization->translations->firstWhere('locale', $locale);

            $this->assertNotNull($translation, $locale);
            $this->assertSame($expected['vision'], $translation->vision, $locale);
            $this->assertSame($expected['mission'], $translation->mission, $locale);
            $this->assertSame($expected['visionTitle'], $translation->vision_title, $locale);
            $this->assertSame($expected['missionTitle'], $translation->mission_title, $locale);
        }
    }

    public function test_repeated_seeding_preserves_administrator_edits_and_avoids_duplicates(): void
    {
        $this->seed(CmsStructureSeeder::class);

        $service = app(VisionMissionService::class);
        $edited = [
            'ar' => ['vision' => 'رؤية معدّلة', 'mission' => 'رسالة معدّلة'],
            'en' => ['vision' => 'Edited vision', 'mission' => 'Edited mission'],
        ];
        $service->update(['translations' => $edited]);

        $this->seed(CmsStructureSeeder::class);
        $this->seed(CmsStructureSeeder::class);

        $this->assertSame($edited, $service->translations());
        $this->assertSame(1, WebsiteOrganization::query()->count());
        $this->assertSame(2, WebsiteOrganizationTranslation::query()->count());
    }

    public function test_authorized_administrator_can_view_the_management_page(): void
    {
        $user = User::factory()->create();
        $this->grantPermissions($user, ['homepage.update']);

        $this->actingAs($user)
            ->get(route('cms.vision-mission.edit', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/VisionMission/Edit')
                ->where('translations.ar.vision', self::VISION_AR)
                ->where('translations.ar.mission', self::MISSION_AR)
                ->where('translations.en.vision', self::VISION_EN)
                ->where('translations.en.mission', self::MISSION_EN)
                ->where('locales', ['ar', 'en']));
    }

    public function test_authorized_administrator_can_update_vision_and_mission(): void
    {
        $user = User::factory()->create();
        $this->grantPermissions($user, ['homepage.update']);
        app(VisionMissionService::class)->initialize();

        $updates = [
            'ar' => ['vision' => 'رؤية جديدة', 'mission' => 'رسالة جديدة'],
            'en' => ['vision' => 'A new vision', 'mission' => 'A new mission'],
        ];

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), ['translations' => $updates])
            ->assertRedirect()
            ->assertSessionHas('flash.success', 'Content saved.');

        $this->assertSame($updates, app(VisionMissionService::class)->translations());
        $this->assertSame(1, AuditLog::query()->where('action', 'cms.vision_mission.update')->count());
        $this->assertSame(
            (string) WebsiteOrganization::query()->value('id'),
            AuditLog::query()->where('action', 'cms.vision_mission.update')->value('subject_id'),
        );
    }

    public function test_unauthorized_user_cannot_view_or_modify_the_content(): void
    {
        $user = User::factory()->create();
        $this->grantPermissions($user, ['homepage.view']);
        app(VisionMissionService::class)->initialize();

        $this->actingAs($user)
            ->get(route('cms.vision-mission.edit', ['locale' => 'en']))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), [
                'translations' => [
                    'ar' => ['vision' => '未授權', 'mission' => '未授權'],
                    'en' => ['vision' => 'Unauthorized', 'mission' => 'Unauthorized'],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(self::VISION_AR, app(VisionMissionService::class)->translations()['ar']['vision']);
        $this->assertSame(0, AuditLog::query()->where('action', 'cms.vision_mission.update')->count());
    }

    public function test_invalid_content_is_rejected_by_server_validation(): void
    {
        $user = User::factory()->create();
        $this->grantPermissions($user, ['homepage.update']);
        app(VisionMissionService::class)->initialize();

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'en']), [
                'translations' => [
                    'ar' => ['vision' => '', 'mission' => self::MISSION_AR],
                    'en' => ['vision' => self::VISION_EN],
                ],
            ])
            ->assertSessionHasErrors(['translations.ar.vision', 'translations.en.mission']);

        $this->assertSame(self::VISION_AR, app(VisionMissionService::class)->translations()['ar']['vision']);
        $this->assertSame(self::MISSION_EN, app(VisionMissionService::class)->translations()['en']['mission']);
    }

    public function test_existing_public_page_receives_exact_database_backed_content_in_both_languages(): void
    {
        $this->seedPublicSite();

        foreach ([
            'ar' => ['vision' => self::VISION_AR, 'mission' => self::MISSION_AR, 'visionTitle' => 'رؤيتنا', 'missionTitle' => 'رسالتنا'],
            'en' => ['vision' => self::VISION_EN, 'mission' => self::MISSION_EN, 'visionTitle' => 'Our vision', 'missionTitle' => 'Our mission'],
        ] as $locale => $expected) {
            $props = $this->inertiaProps($this->get('/'.$locale.'/about/vision')->assertOk());

            $this->assertSame('Public/About/Vision', $props['component'] ?? null);
            $this->assertSame(['vision', 'mission', 'body', 'image'], array_keys($props['content'] ?? []));
            $this->assertSame($expected['visionTitle'], $props['content']['vision']['title'] ?? null);
            $this->assertSame($expected['vision'], $props['content']['vision']['body'] ?? null);
            $this->assertSame($expected['missionTitle'], $props['content']['mission']['title'] ?? null);
            $this->assertSame($expected['mission'], $props['content']['mission']['body'] ?? null);
        }
    }

    public function test_public_page_has_no_configuration_fallback_when_database_content_is_missing(): void
    {
        $this->seedPublicSite();
        WebsiteOrganizationTranslation::query()->delete();

        foreach (['ar', 'en'] as $locale) {
            $props = $this->inertiaProps($this->get('/'.$locale.'/about/vision')->assertOk());

            $this->assertArrayHasKey('body', $props['content']['vision']);
            $this->assertArrayHasKey('body', $props['content']['mission']);
            $this->assertNull($props['content']['vision']['body']);
            $this->assertNull($props['content']['mission']['body']);
        }
    }

    public function test_updated_content_appears_on_the_existing_public_page_without_changing_its_structure(): void
    {
        $this->seedPublicSite();

        $user = User::factory()->create();
        $this->grantPermissions($user, ['homepage.update']);

        $updates = [
            'ar' => ['vision' => 'رؤية بعد التعديل', 'mission' => 'رسالة بعد التعديل'],
            'en' => ['vision' => 'Updated public vision', 'mission' => 'Updated public mission'],
        ];

        $this->actingAs($user)
            ->put(route('cms.vision-mission.update', ['locale' => 'ar']), ['translations' => $updates])
            ->assertRedirect();

        foreach ([
            'ar' => $updates['ar'],
            'en' => $updates['en'],
        ] as $locale => $expected) {
            $props = $this->inertiaProps($this->get('/'.$locale.'/about/vision')->assertOk());

            $this->assertSame('Public/About/Vision', $props['component'] ?? null);
            $this->assertSame($expected['vision'], $props['content']['vision']['body'] ?? null);
            $this->assertSame($expected['mission'], $props['content']['mission']['body'] ?? null);
        }
    }

    public function test_existing_public_component_structure_is_unchanged(): void
    {
        $vision = (string) file_get_contents(resource_path('js/Pages/Public/About/Vision.vue'));
        $mapping = (string) file_get_contents(resource_path('js/Support/standaloneChildPage.js'));
        $layout = (string) file_get_contents(resource_path('js/Components/RedesignHome/ProStandalonePage.vue'));

        $this->assertStringContainsString("import ProStandalonePage from '../../../Components/RedesignHome/ProStandalonePage.vue'", $vision);
        $this->assertStringContainsString("import { aboutVisionPage } from '../../../Support/standaloneChildPage'", $vision);
        $this->assertStringContainsString('<ProStandalonePage :page="page" :meta="meta" />', $vision);

        $this->assertStringContainsString("id: 'vision'", $mapping);
        $this->assertStringContainsString("type: 'statements'", $mapping);
        $this->assertStringContainsString("key: 'vision', title: vision.title || copy.vision, body: vision.body", $mapping);
        $this->assertStringContainsString("key: 'mission', title: mission.title || copy.mission, body: mission.body", $mapping);

        $this->assertStringContainsString('PageHero', $layout);
        $this->assertStringNotContainsString('standalone-hero', $layout);
        $this->assertStringContainsString('standalone-grid', $layout);
        $this->assertStringContainsString('ProPrototypeSprite', $layout);
        $this->assertStringContainsString('ProPrototypeFooter', $layout);
        $this->assertStringContainsString('@media (max-width: 640px)', $layout);
    }

    public function test_routes_navigation_and_translations_are_registered_without_duplicates(): void
    {
        $this->assertTrue(Route::has('cms.vision-mission.edit'));
        $this->assertTrue(Route::has('cms.vision-mission.update'));
        $this->assertSame('/ar/cms/vision-mission', parse_url((string) route('cms.vision-mission.edit', ['locale' => 'ar']), PHP_URL_PATH));
        $this->assertSame('/en/cms/vision-mission', parse_url((string) route('cms.vision-mission.update', ['locale' => 'en']), PHP_URL_PATH));

        /** @var array{groups: list<array{items: list<array{key: string, label: string, path: string, permission: ?string}>}>} $navigation */
        $navigation = require config_path('admin_navigation.php');
        $items = collect($navigation['groups'])->flatMap(fn (array $group): array => $group['items']);
        $item = $items->firstWhere('key', 'vision_mission');

        $this->assertNotNull($item);
        $this->assertSame('vision_mission', $item['label']);
        $this->assertSame('/cms/vision-mission', $item['path']);
        $this->assertSame('homepage.update', $item['permission']);
        $this->assertSame(1, $items->where('key', 'vision_mission')->count());

        $this->assertSame('Vision & Mission', __('ui.admin_nav.vision_mission', [], 'en'));
        $this->assertSame('الرؤية والرسالة', __('ui.admin_nav.vision_mission', [], 'ar'));
        $this->assertSame('Vision & Mission', __('website.ui.vision_mission', [], 'en'));
        $this->assertSame('الرؤية والرسالة', __('website.ui.vision_mission', [], 'ar'));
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

    /** @param list<string> $permissions */
    private function grantPermissions(User $user, array $permissions): void
    {
        $role = Role::query()->create([
            'key' => 'vision-mission-'.Str::lower(Str::random(10)),
            'name' => 'Vision and Mission tester',
        ]);

        foreach ($permissions as $permission) {
            $record = Permission::query()->firstOrCreate(
                ['key' => $permission],
                ['name' => $permission, 'module' => 'website'],
            );
            $role->permissions()->attach($record);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->id]);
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
            ['component' => $page['component'] ?? null],
        );
    }
}
