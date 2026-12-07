<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FundingOpportunity;
use App\Models\MapLayer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class InstitutionalModulesContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_information_center_renders_approved_map_and_funding(): void
    {
        $map = MapLayer::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'layer_type' => 'points',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.45,31.5]},"properties":{"name":"Test"}}]}',
            'source_name' => 'Approved source',
            'display_order' => 1,
        ]);
        $map->translations()->create(['locale' => 'ar', 'title' => 'طبقة تجريبية', 'slug' => 'test-layer', 'description' => 'وصف']);

        $funding = FundingOpportunity::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'category' => 'partnership',
            'deadline' => now()->addDays(10)->toDateString(),
            'donor_name' => 'Partner X',
            'display_order' => 1,
        ]);
        $funding->translations()->create(['locale' => 'ar', 'title' => 'فرصة شراكة', 'slug' => 'partnership-1', 'summary' => 'ملخص']);

        $this->get('/ar/information-center')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/InformationCenter/Index')
                ->where('mapItems.0.title', 'طبقة تجريبية')
                ->where('fundingOpportunities.0.title', 'فرصة شراكة')
            );

        $this->get('/ar/funding-opportunities')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Funding/Index')
                ->where('items.0.slug', 'partnership-1')
            );

        $this->get('/ar/funding-opportunities/partnership-1')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Funding/Show')
                ->where('record.title', 'فرصة شراكة')
            );
    }

    public function test_non_public_or_draft_records_are_not_exposed_publicly(): void
    {
        $draft = FundingOpportunity::query()->create(['status' => 'draft', 'is_public' => true, 'category' => 'funding']);
        $draft->translations()->create(['locale' => 'ar', 'title' => 'مسودة', 'slug' => 'draft']);

        $private = FundingOpportunity::query()->create(['status' => 'published', 'published_at' => now(), 'is_public' => false, 'category' => 'funding']);
        $private->translations()->create(['locale' => 'ar', 'title' => 'خاص', 'slug' => 'private']);

        $this->get('/ar/funding-opportunities/draft')->assertNotFound();
        $this->get('/ar/funding-opportunities/private')->assertNotFound();

        $this->get('/ar/funding-opportunities')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->where('items', []));
    }

    public function test_public_volunteer_application_flow_stores_consent_and_no_ip(): void
    {
        $opportunity = VolunteerOpportunity::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'deadline' => now()->addDays(5)->toDateString(),
            'location' => 'رام الله',
            'commitment' => 'يومان أسبوعياً',
        ]);
        $opportunity->translations()->create([
            'locale' => 'ar',
            'title' => 'متطوع ميداني',
            'slug' => 'field-volunteer',
            'summary' => 'ملخص',
            'description' => 'وصف',
        ]);

        $this->get('/ar/participate')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Participation/Index')
                ->where('opportunities.0.title', 'متطوع ميداني')
            );

        $this->get('/ar/participate/field-volunteer')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Participation/Show')
                ->where('record.title', 'متطوع ميداني')
            );

        $response = $this->post('/ar/participate/field-volunteer/apply', [
            'full_name' => 'Test Volunteer',
            'email' => 'volunteer@example.com',
            'phone' => '0590000000',
            'city' => 'Ramallah',
            'age_group' => '25_34',
            'availability' => 'Weekends',
            'motivation' => 'I want to support the community response work.',
            'consent' => '1',
        ]);

        $response->assertRedirect();

        $application = VolunteerApplication::query()->first();
        $this->assertNotNull($application);
        $this->assertSame('Test Volunteer', $application->full_name);
        $this->assertSame('volunteer@example.com', $application->email);
        $this->assertNotNull($application->consent_at);
        $this->assertSame(VolunteerApplication::STATUS_NEW, $application->status);
        $this->assertNull($application->ip_address ?? null);
        $this->assertDatabaseMissing('volunteer_applications', ['ip_address' => '127.0.0.1']);
    }

    public function test_volunteer_application_requires_consent(): void
    {
        $opportunity = VolunteerOpportunity::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
        ]);
        $opportunity->translations()->create(['locale' => 'ar', 'title' => 'فرصة', 'slug' => 'opp']);

        $response = $this->from('/ar/participate/opp')->post('/ar/participate/opp/apply', [
            'full_name' => 'Test Volunteer',
            'email' => 'volunteer@example.com',
            'phone' => '0590000000',
            'motivation' => 'I want to support the community response work.',
            // consent missing
        ]);

        $response->assertRedirect('/ar/participate/opp');
        $response->assertSessionHasErrors(['consent']);
        $this->assertDatabaseCount('volunteer_applications', 0);
    }

    public function test_cms_managed_modules_require_permission(): void
    {
        $viewer = $this->userWith(['indicators.view']);
        $this->actingAs($viewer)->get(route('cms.indicators.index', ['locale' => 'ar']))->assertOk();
        $this->actingAs($viewer)->get(route('cms.indicators.create', ['locale' => 'ar']))->assertForbidden();

        $editor = $this->userWith(['indicators.view', 'indicators.create', 'indicators.update', 'funding_opportunities.view', 'funding_opportunities.create']);
        $this->actingAs($editor)->get(route('cms.indicators.create', ['locale' => 'ar']))->assertOk();
    }

    public function test_cms_can_create_indicator_and_funding_opportunity(): void
    {
        $admin = $this->userWith([
            'indicators.view', 'indicators.create', 'indicators.update', 'indicators.publish',
            'funding_opportunities.view', 'funding_opportunities.create', 'funding_opportunities.update', 'funding_opportunities.publish',
        ]);

        $this->actingAs($admin)->post(route('cms.indicators.store', ['locale' => 'ar']), [
            'category' => 'social_protection',
            'status' => 'draft',
            'value' => '100',
            'unit' => 'households',
            'period' => '2026',
            'geographic_scope' => 'Gaza',
            'source_name' => 'Approved source',
            'source_url' => 'https://example.com/source',
            'display_order' => 1,
            'is_public' => '1',
            'translations' => [
                'ar' => ['title' => 'مؤشر تجريبي', 'summary' => 'ملخص', 'methodology_note' => ''],
                'en' => ['title' => 'Test indicator', 'summary' => 'Summary', 'methodology_note' => ''],
            ],
        ])->assertRedirect(route('cms.indicators.index', ['locale' => 'ar']));

        $this->assertDatabaseHas('humanitarian_indicators', ['category' => 'social_protection', 'value' => '100']);
        $this->assertDatabaseHas('humanitarian_indicator_translations', ['locale' => 'ar', 'title' => 'مؤشر تجريبي']);

        $this->actingAs($admin)->post(route('cms.funding-opportunities.store', ['locale' => 'ar']), [
            'category' => 'funding',
            'status' => 'published',
            'reference_code' => 'F-001',
            'deadline' => now()->addDays(20)->toDateString(),
            'geographic_scope' => 'Palestine',
            'donor_name' => 'Donor',
            'amount_label' => 'Approved amount',
            'currency' => 'USD',
            'display_order' => 1,
            'is_public' => '1',
            'translations' => [
                'ar' => ['title' => 'فرصة تمويل', 'slug' => 'fund-1', 'summary' => 'ملخص', 'description' => 'وصف', 'eligibility' => 'شروط', 'how_to_apply' => 'طريقة'],
                'en' => ['title' => 'Funding opportunity', 'slug' => 'fund-1-en', 'summary' => 'Summary', 'description' => 'Desc', 'eligibility' => 'Eligibility', 'how_to_apply' => 'How'],
            ],
        ])->assertRedirect(route('cms.funding-opportunities.index', ['locale' => 'ar']));

        $this->assertDatabaseHas('funding_opportunities', ['reference_code' => 'F-001', 'status' => 'published']);
        $this->assertDatabaseHas('funding_opportunity_translations', ['locale' => 'ar', 'slug' => 'fund-1']);
    }

    public function test_run_endpoint_is_not_public(): void
    {
        $this->assertFalse(Route::has('run'));
        $this->get('/_run')->assertNotFound();
        $this->get('/_run/migrate')->assertNotFound();
    }

    public function test_information_center_page_renders_safe_empty_state(): void
    {
        $this->get('/ar/information-center')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/InformationCenter/Index')
                ->where('mapItems', [])
                ->where('fundingOpportunities', [])
            );
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'contract-test-'.$user->id.'-'.uniqid(),
            'name' => 'Contract test role',
        ]);

        foreach ($keys as $key) {
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $key,
                'module' => 'website',
                'is_protected' => false,
            ]);
            $role->permissions()->syncWithoutDetaching([$permission->getKey()]);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user->fresh();
    }
}
