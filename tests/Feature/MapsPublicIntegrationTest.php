<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Map;
use App\Models\MapLayer;
use App\Models\WebsitePage;
use App\Services\PublicationsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MapsPublicIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_index_lists_only_published_public_reviewed_maps(): void
    {
        $published = $this->map('community-services', 'community_services');
        $this->map('draft-map', 'community_services', ['status' => 'draft', 'published_at' => null]);
        $this->map('private-map', 'community_services', ['is_public' => false]);
        $this->map('unreviewed-map', 'community_services', ['safety_reviewed' => false]);

        $this->get(route('public.maps.index', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Maps/Index')
                ->where('meta.locale', 'en')
                ->has('maps.maps', 1)
                ->where('maps.maps.0.id', $published->id)
                ->where('maps.maps.0.slug', 'community-services-en')
                ->where('maps.maps.0.title', 'Community services map')
                ->where('maps.maps.0.isDemo', false)
                ->where('maps.maps.0.demoWarning', null)
                ->where('maps.totals.all', 1)
                ->where('maps.totals.interactive', 1)
                ->where('maps.totals.static', 0));

        $this->get(route('public.maps.index', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('maps.maps.0.title', 'خريطة الخدمات المجتمعية')
                ->where('maps.maps.0.url', '/ar/maps/community-services-ar'));
    }

    public function test_public_index_reports_exact_demo_warning_for_demo_maps(): void
    {
        $this->map('demo-indicators', 'geographic_indicators', [
            'is_demo' => true,
            'verification_status' => 'demo',
        ]);

        $this->get(route('public.maps.index', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('maps.demo', true)
                ->where('maps.maps.0.isDemo', true)
                ->where('maps.maps.0.demoWarning', 'Demo data — not verified field data'));

        $this->get(route('public.maps.index', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('maps.maps.0.demoWarning', 'بيانات تجريبية — ليست بيانات ميدانية فعلية'));
    }

    public function test_public_show_returns_approved_layers_and_strips_private_properties(): void
    {
        $map = $this->map('community-services', 'community_services', ['publication_mode' => 'interactive']);
        $this->layer($map, 'community-service-points', [
            'name' => 'Public point',
            'description' => 'Generic community point',
            'value' => 12,
            'unit' => 'centres',
            'phone' => '0599000000',
            'internal_note' => 'do not expose',
        ]);

        $response = $this->get(route('public.maps.show', ['locale' => 'en', 'slug' => 'community-services-en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Maps/Show')
                ->where('map.slug', 'community-services-en')
                ->has('map.layers', 1)
                ->where('map.layers.0.title', 'Community service points'));

        $layers = $response->original->getData()['page']['props']['map']['layers'];
        $features = $layers[0]['geojson']['features'];
        $properties = $features[0]['properties'];

        $this->assertSame('Public point', $properties['name']);
        $this->assertSame(12, $properties['value']);
        $this->assertArrayNotHasKey('phone', $properties);
        $this->assertArrayNotHasKey('internal_note', $properties);
    }

    public function test_public_show_hides_draft_private_and_unreviewed_maps(): void
    {
        $this->map('draft-map', 'community_services', ['status' => 'draft', 'published_at' => null]);
        $this->map('private-map', 'community_services', ['is_public' => false]);
        $this->map('unreviewed-map', 'community_services', ['safety_reviewed' => false]);

        foreach (['draft-map-en', 'private-map-en', 'unreviewed-map-en'] as $slug) {
            $this->get(route('public.maps.show', ['locale' => 'en', 'slug' => $slug]))
                ->assertNotFound();
        }
    }

    public function test_public_maps_respect_page_visibility(): void
    {
        $this->map('community-services', 'community_services');
        WebsitePage::query()->create(['key' => 'maps', 'path' => '/maps', 'is_enabled' => false]);

        $this->get(route('public.maps.index', ['locale' => 'en']))->assertNotFound();
        $this->get(route('public.maps.show', ['locale' => 'en', 'slug' => 'community-services-en']))
            ->assertNotFound();
    }

    public function test_homepage_maps_card_respects_maps_page_visibility(): void
    {
        $page = WebsitePage::query()->create(['key' => 'maps', 'path' => '/maps', 'is_enabled' => true]);

        Cache::flush();
        $cards = app(PublicationsService::class)->homepage('en')['cards'];
        $this->assertContains('maps', array_column($cards, 'key'));

        $page->update(['is_enabled' => false]);

        Cache::flush();
        $cards = app(PublicationsService::class)->homepage('en')['cards'];
        $this->assertNotContains('maps', array_column($cards, 'key'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function map(string $key, string $type, array $overrides = []): Map
    {
        $map = Map::query()->create([
            'map_type' => $type,
            'publication_mode' => 'interactive',
            'status' => 'published',
            'published_at' => now(),
            'display_order' => 10,
            'source_name' => 'Demo source',
            'collection_date' => '2026-09-15',
            'last_updated_date' => '2026-11-20',
            'verification_status' => 'unverified',
            'is_demo' => false,
            'is_public' => true,
            'safety_reviewed' => true,
            ...$overrides,
        ]);

        $map->translations()->create([
            'locale' => 'ar',
            'title' => 'خريطة الخدمات المجتمعية',
            'slug' => $key.'-ar',
            'description' => 'وصف توضيحي',
        ]);
        $map->translations()->create([
            'locale' => 'en',
            'title' => 'Community services map',
            'slug' => $key.'-en',
            'description' => 'Illustrative description',
        ]);

        return $map;
    }

    /** @param array<string, mixed> $properties */
    private function layer(Map $map, string $key, array $properties): MapLayer
    {
        $layer = MapLayer::query()->create([
            'map_id' => $map->id,
            'layer_type' => 'points',
            'status' => 'published',
            'published_at' => now(),
            'display_order' => 10,
            'geojson' => json_encode([
                'type' => 'FeatureCollection',
                'features' => [[
                    'type' => 'Feature',
                    'geometry' => ['type' => 'Point', 'coordinates' => [34.45, 31.5]],
                    'properties' => $properties,
                ]],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'source_name' => 'Demo source',
            'is_public' => true,
            'safety_reviewed' => true,
            'is_demo' => false,
            'style_color' => '#237E7A',
            'style_opacity' => 90,
        ]);

        $layer->translations()->create([
            'locale' => 'en',
            'title' => 'Community service points',
            'slug' => $key.'-en',
            'description' => 'Illustrative layer',
        ]);
        $layer->translations()->create([
            'locale' => 'ar',
            'title' => 'نقاط الخدمات المجتمعية',
            'slug' => $key.'-ar',
            'description' => 'طبقة توضيحية',
        ]);

        return $layer;
    }
}
