<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\DemoSeedManifest;
use Database\Seeders\Demo\DemoDatabaseSeeder;
use Database\Seeders\Demo\MapLayersSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $manifest = new DemoSeedManifest();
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
        $manifest = new DemoSeedManifest();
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
}
