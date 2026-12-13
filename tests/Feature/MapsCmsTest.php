<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Map;
use App\Models\MapLayer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MapsCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_authorized_editor_can_create_a_draft_map_and_preview_it(): void
    {
        $editor = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $this->actingAs($editor)
            ->post(route('cms.maps.store', ['locale' => 'en']), $this->mapPayload())
            ->assertRedirect(route('cms.maps.index', ['locale' => 'en']));

        $map = Map::query()->firstOrFail();

        $this->assertSame('draft', $map->status->value);
        $this->assertSame('Map title', $map->t('title', 'en'));
        $this->assertSame('عنوان الخريطة', $map->t('title', 'ar'));

        $this->actingAs($editor)
            ->get(route('cms.maps.preview', ['locale' => 'en', 'record' => $map->getKey()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Maps/Show')
                ->where('preview', true)
                ->where('map.slug', 'map-en'));
    }

    public function test_publishing_a_public_map_requires_safety_review(): void
    {
        $editor = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $this->actingAs($editor)
            ->post(route('cms.maps.store', ['locale' => 'en']), $this->mapPayload([
                'is_public' => '1',
                'safety_reviewed' => '0',
            ]))
            ->assertRedirect(route('cms.maps.index', ['locale' => 'en']));

        $map = Map::query()->firstOrFail();

        $this->actingAs($editor)
            ->from(route('cms.maps.edit', ['locale' => 'en', 'record' => $map->getKey()]))
            ->post(route('cms.maps.status', ['locale' => 'en', 'record' => $map->getKey()]), ['status' => 'published'])
            ->assertRedirect(route('cms.maps.edit', ['locale' => 'en', 'record' => $map->getKey()]))
            ->assertSessionHasErrors(['status']);

        $this->assertSame('draft', $map->fresh()->status->value);
    }

    public function test_static_map_requires_an_uploaded_file_before_public_publication(): void
    {
        $editor = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $this->actingAs($editor)
            ->post(route('cms.maps.store', ['locale' => 'en']), $this->mapPayload([
                'publication_mode' => 'static',
                'static_media_id' => '',
                'is_public' => '1',
                'safety_reviewed' => '1',
            ]))
            ->assertRedirect(route('cms.maps.index', ['locale' => 'en']));

        $map = Map::query()->firstOrFail();

        $this->actingAs($editor)
            ->from(route('cms.maps.edit', ['locale' => 'en', 'record' => $map->getKey()]))
            ->post(route('cms.maps.status', ['locale' => 'en', 'record' => $map->getKey()]), ['status' => 'published'])
            ->assertRedirect(route('cms.maps.edit', ['locale' => 'en', 'record' => $map->getKey()]))
            ->assertSessionHasErrors(['status']);

        $this->assertSame('draft', $map->fresh()->status->value);
    }

    public function test_cms_rejects_invalid_layer_coordinates_with_a_clear_error(): void
    {
        $editor = $this->userWith([
            'map_layers.view', 'map_layers.create', 'map_layers.update', 'map_layers.publish',
        ]);

        $map = Map::query()->create([
            'map_type' => 'community_services',
            'publication_mode' => 'interactive',
            'status' => 'draft',
            'verification_status' => 'unverified',
            'source_name' => 'Approved source',
        ]);

        $this->actingAs($editor)
            ->from(route('cms.map-layers.create', ['locale' => 'en']))
            ->post(route('cms.map-layers.store', ['locale' => 'en']), [
                'map_id' => (string) $map->getKey(),
                'layer_type' => 'points',
                'status' => 'draft',
                'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[999,999]},"properties":{}}]}',
                'source_name' => 'Approved source',
                'display_order' => 10,
                'is_public' => '0',
                'safety_reviewed' => '0',
                'translations' => [
                    'ar' => ['title' => 'طبقة اختبار', 'slug' => 'test-layer-ar', 'description' => 'وصف'],
                    'en' => ['title' => 'Test layer', 'slug' => 'test-layer-en', 'description' => 'Description'],
                ],
            ])
            ->assertRedirect(route('cms.map-layers.create', ['locale' => 'en']))
            ->assertSessionHasErrors(['geojson']);

        $this->assertSame(0, MapLayer::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function mapPayload(array $overrides = []): array
    {
        return array_merge([
            'map_type' => 'community_services',
            'publication_mode' => 'interactive',
            'status' => 'draft',
            'verification_status' => 'unverified',
            'source_name' => 'Approved source',
            'source_url' => '',
            'collection_date' => '2026-09-15',
            'last_updated_date' => '',
            'display_order' => 10,
            'static_media_id' => '',
            'is_demo' => '0',
            'safety_reviewed' => '0',
            'is_public' => '0',
            'translations' => [
                'ar' => [
                    'title' => 'عنوان الخريطة',
                    'slug' => 'map-ar',
                    'description' => 'وصف الخريطة',
                    'caption' => 'تعليق مختصر',
                ],
                'en' => [
                    'title' => 'Map title',
                    'slug' => 'map-en',
                    'description' => 'Map description',
                    'caption' => 'Short caption',
                ],
            ],
        ], $overrides);
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $role = Role::query()->create([
            'key' => 'maps-cms-'.count($keys),
            'name' => 'Maps CMS user',
        ]);

        foreach ($keys as $key) {
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $key,
                'module' => 'map_layers',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
