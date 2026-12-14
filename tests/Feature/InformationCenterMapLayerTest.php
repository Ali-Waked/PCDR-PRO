<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MapLayer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class InformationCenterMapLayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_information_center_shows_only_approved_public_map_layers(): void
    {
        $published = MapLayer::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'safety_reviewed' => true,
            'layer_type' => 'points',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.45,31.5]},"properties":{"name":"Sensitive"}}]}',
            'source_name' => 'Approved source',
            'display_order' => 1,
        ]);
        $published->translations()->create(['locale' => 'ar', 'title' => 'طبقة منشورة', 'slug' => 'published-layer', 'description' => 'وصف']);
        $published->translations()->create(['locale' => 'en', 'title' => 'Published layer', 'slug' => 'published-layer-en', 'description' => 'Desc']);

        $draft = MapLayer::query()->create([
            'status' => 'draft',
            'is_public' => true,
            'safety_reviewed' => true,
            'layer_type' => 'points',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.46,31.51]},"properties":{}}]}',
            'source_name' => 'Draft source',
            'display_order' => 2,
        ]);
        $draft->translations()->create(['locale' => 'ar', 'title' => 'طبقة مسودة', 'slug' => 'draft-layer', 'description' => '']);

        $private = MapLayer::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => false,
            'safety_reviewed' => true,
            'layer_type' => 'points',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.47,31.52]},"properties":{}}]}',
            'source_name' => 'Private source',
            'display_order' => 3,
        ]);
        $private->translations()->create(['locale' => 'ar', 'title' => 'طبقة خاصة', 'slug' => 'private-layer', 'description' => '']);

        $this->get('/ar/information-center')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/InformationCenter/Index')
                ->has('mapItems', 1)
                ->where('mapItems.0.title', 'طبقة منشورة')
            );
    }

    public function test_public_map_geojson_strips_feature_properties(): void
    {
        $layer = MapLayer::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'safety_reviewed' => true,
            'layer_type' => 'points',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.45,31.5]},"properties":{"name":"Sensitive place","phone":"123"}}]}',
            'source_name' => 'Approved source',
            'display_order' => 1,
        ]);
        $layer->translations()->create(['locale' => 'ar', 'title' => 'طبقة آمنة', 'slug' => 'safe-layer', 'description' => '']);

        $response = $this->get('/ar/information-center')->assertOk();

        $mapItems = $response->original->getData()['page']['props']['mapItems'];
        $this->assertCount(1, $mapItems);
        $feature = $mapItems[0]['geojson']['features'][0];
        $this->assertSame('Feature', $feature['type']);
        $this->assertSame([], (array) ($feature['properties'] ?? []));
    }

    public function test_cms_map_layer_store_rejects_invalid_geojson(): void
    {
        $admin = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $response = $this->actingAs($admin)->from(route('cms.map-layers.create', ['locale' => 'ar']))
            ->post(route('cms.map-layers.store', ['locale' => 'ar']), $this->validPayload([
                'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[999,999]},"properties":{}}]}',
            ]));

        $response->assertRedirect(route('cms.map-layers.create', ['locale' => 'ar']));
        $response->assertSessionHasErrors(['geojson']);
        $this->assertDatabaseCount('map_layers', 0);
    }

    public function test_cms_map_layer_store_rejects_public_publish_without_safety_review(): void
    {
        $admin = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $response = $this->actingAs($admin)->from(route('cms.map-layers.create', ['locale' => 'ar']))
            ->post(route('cms.map-layers.store', ['locale' => 'ar']), $this->validPayload([
                'status' => 'published',
                'is_public' => '1',
                'safety_reviewed' => '0',
            ]));

        $response->assertRedirect(route('cms.map-layers.create', ['locale' => 'ar']));
        $response->assertSessionHasErrors(['safety_reviewed']);
        $this->assertDatabaseCount('map_layers', 0);
    }

    public function test_cms_map_layer_store_accepts_valid_reviewed_public_layer(): void
    {
        $admin = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $this->actingAs($admin)->post(route('cms.map-layers.store', ['locale' => 'ar']), $this->validPayload([
            'status' => 'published',
            'is_public' => '1',
            'safety_reviewed' => '1',
        ]))->assertRedirect(route('cms.map-layers.index', ['locale' => 'ar']));

        $layer = MapLayer::query()->first();
        $this->assertNotNull($layer);
        $this->assertTrue($layer->is_public);
        $this->assertTrue($layer->safety_reviewed);
        $this->assertSame('published', $layer->status->value);
        $this->assertNotNull($layer->geojson);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $payload = [
            'layer_type' => 'points',
            'status' => 'draft',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[34.45,31.5]},"properties":{}}]}',
            'source_name' => 'Approved source',
            'source_url' => 'https://example.com/source',
            'as_of_date' => '2026-12-01',
            'display_order' => 1,
            'style_color' => '#237E7A',
            'style_opacity' => 25,
            'is_public' => '0',
            'safety_reviewed' => '0',
            'translations' => [
                'ar' => ['title' => 'طبقة اختبار', 'slug' => 'test-layer', 'description' => 'وصف'],
                'en' => ['title' => 'Test layer', 'slug' => 'test-layer-en', 'description' => 'Description'],
            ],
        ];

        return array_merge($payload, $overrides);
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'map-layer-editor-'.$user->id,
            'name' => 'Map layer editor',
        ]);

        foreach ($keys as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'map_layers',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
