<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\DemoSeedManifest;
use Database\Seeders\Demo\DemoDatabaseSeeder;
use Database\Seeders\Demo\MapLayersSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class DemoMapAndMediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_demo_seeder_delegates_to_guarded_demo_database_seeder(): void
    {
        $this->assertTrue(class_exists(DemoSeeder::class));
        $this->assertTrue(class_exists(DemoDatabaseSeeder::class));

        $ref = new \ReflectionMethod(DemoSeeder::class, 'run');
        $file = file_get_contents((string) $ref->getFileName());
        $this->assertIsString($file);
        $this->assertStringContainsString('DemoDatabaseSeeder::class', $file);
    }

    public function test_map_layers_demo_seeder_creates_supported_types_and_is_idempotent(): void
    {
        $manifest = new DemoSeedManifest;
        $this->app->instance(DemoSeedManifest::class, $manifest);

        $seeder = app(MapLayersSeeder::class);
        $seeder->run($manifest);
        $seeder->run($manifest);

        $this->assertSame(5, DB::table('map_layers')->count());
        $this->assertSame(1, DB::table('map_layers')->where('layer_type', 'polygons')->where('status', 'published')->where('is_public', true)->count());
        $this->assertGreaterThanOrEqual(1, DB::table('map_layers')->where('layer_type', 'points')->where('status', 'published')->where('is_public', true)->count());
        $this->assertSame(1, DB::table('map_layers')->where('status', 'draft')->where('is_public', false)->count());
    }

    public function test_demo_map_geojson_is_valid_feature_collections(): void
    {
        $manifest = new DemoSeedManifest;
        $this->app->instance(DemoSeedManifest::class, $manifest);
        app(MapLayersSeeder::class)->run($manifest);

        $layers = DB::table('map_layers')->get();
        $this->assertNotEmpty($layers);

        foreach ($layers as $layer) {
            $decoded = json_decode((string) $layer->geojson, true);
            $this->assertIsArray($decoded);
            $this->assertSame('FeatureCollection', $decoded['type'] ?? null);
            $this->assertIsArray($decoded['features'] ?? null);
            $this->assertNotEmpty($decoded['features']);

            foreach ($decoded['features'] as $feature) {
                $this->assertSame('Feature', $feature['type'] ?? null);
                $this->assertIsArray($feature['geometry'] ?? null);
                $this->assertContains($feature['geometry']['type'] ?? null, ['Point', 'Polygon', 'MultiPolygon', 'LineString']);
                $this->assertIsArray($feature['geometry']['coordinates'] ?? null);
            }
        }
    }

    public function test_demo_maps_and_media_library_are_seeded_idempotently_and_are_publicly_visible(): void
    {
        config([
            'preview.initialize' => true,
            'preview.demo_seed' => true,
        ]);

        Storage::fake('public');

        $this->seed(DemoDatabaseSeeder::class);

        $mapIds = DB::table('maps')->orderBy('id')->pluck('id')->all();
        $albumIds = DB::table('gallery_albums')->where('is_demo', true)->orderBy('id')->pluck('id')->all();

        $this->assertCount(5, $mapIds);
        $this->assertCount(8, $albumIds);

        $this->assertSame(5, DB::table('maps')->where('is_demo', true)->where('status', 'published')->where('is_public', true)->where('safety_reviewed', true)->count());
        $this->assertSame(2, DB::table('maps')->where('publication_mode', 'static')->whereNotNull('static_media_id')->count());
        $this->assertSame(1, DB::table('maps')->where('publication_mode', 'attachments')->count());
        $this->assertGreaterThanOrEqual(1, DB::table('map_attachments')->count());

        $this->assertSame(8, DB::table('gallery_albums')->where('is_demo', true)->where('status', 'published')->count());
        $this->assertSame(1, DB::table('gallery_albums')->where('media_format', 'infographic')->count());
        $this->assertGreaterThanOrEqual(8, DB::table('gallery_album_images')->count());

        $this->seed(DemoDatabaseSeeder::class);

        $this->assertSame($mapIds, DB::table('maps')->orderBy('id')->pluck('id')->all());
        $this->assertSame($albumIds, DB::table('gallery_albums')->where('is_demo', true)->orderBy('id')->pluck('id')->all());
        $this->assertSame(5, DB::table('maps')->count());
        $this->assertSame(8, DB::table('gallery_albums')->where('is_demo', true)->count());
        $this->assertSame(2, DB::table('maps')->where('publication_mode', 'static')->whereNotNull('static_media_id')->count());
        $this->assertSame(4, DB::table('media')->whereIn('original_name', [
            'education-coverage.png',
            'needs-assessment.pdf',
            'project-locations-data.pdf',
            'community-support-infographic.png',
        ])->count());
    }

    public function test_demo_maps_are_visible_through_public_routes_with_demo_warnings(): void
    {
        config([
            'preview.initialize' => true,
            'preview.demo_seed' => true,
        ]);

        Storage::fake('public');

        $this->seed(DemoDatabaseSeeder::class);

        $this->get('/en/maps')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Maps/Index')
                ->has('maps.maps', 5)
                ->where('maps.demo', true)
                ->where('maps.maps.0.demoWarning', 'Demo data — not verified field data'));

        $this->get('/ar/maps')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('maps.maps.0.demoWarning', 'بيانات تجريبية — ليست بيانات ميدانية فعلية'));

        $this->get('/en/media/albums')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/Albums')
                ->where('pagination.total', 8));
    }
}
