<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MapLayersSeeder extends Seeder
{
    /** @var list<array<string,mixed>> */
    private const ITEMS = [
        [
            'key' => 'community-service-points',
            'layer_type' => 'points',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 10,
            'source_name' => 'بيانات تجريبية داخلية',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","properties":{"name":"نقطة خدمة مجتمعية أ"},"geometry":{"type":"Point","coordinates":[34.45,31.50]}},{"type":"Feature","properties":{"name":"نقطة خدمة مجتمعية ب"},"geometry":{"type":"Point","coordinates":[34.47,31.52]}}]}',
            'ar' => ['title' => 'نقاط خدمات مجتمعية (نموذج)', 'description' => 'طبقة تجريبية تعرض مواقع عامة لنقاط خدمات مجتمعية لأغراض العرض والتدريب.'],
            'en' => ['title' => 'Community service points (demo)', 'description' => 'Demo layer showing generic community service point locations for display and training purposes.'],
        ],
        [
            'key' => 'temporary-shelter-areas',
            'layer_type' => 'polygons',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 20,
            'source_name' => 'بيانات تجريبية داخلية',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","properties":{"name":"منطقة إيواء مؤقتة أ"},"geometry":{"type":"Polygon","coordinates":[[[34.40,31.45],[34.42,31.45],[34.42,31.47],[34.40,31.47],[34.40,31.45]]]}}]}',
            'ar' => ['title' => 'مناطق إيواء مؤقتة (نموذج)', 'description' => 'طبقة تجريبية لمناطق إيواء عامة بدون تحديد مرافق حقيقية.'],
            'en' => ['title' => 'Temporary shelter areas (demo)', 'description' => 'Demo layer for generic shelter areas without identifying real facilities.'],
        ],
        [
            'key' => 'community-kitchen-points',
            'layer_type' => 'points',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 30,
            'source_name' => 'بيانات تجريبية داخلية',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","properties":{"name":"مطبخ مجتمعي أ"},"geometry":{"type":"Point","coordinates":[34.43,31.48]}},{"type":"Feature","properties":{"name":"مطبخ مجتمعي ب"},"geometry":{"type":"Point","coordinates":[34.49,31.51]}}]}',
            'ar' => ['title' => 'نقاط مطابخ مجتمعية (نموذج)', 'description' => 'طبقة تجريبية توضح توزيعًا عامًا لنقاط مطابخ مجتمعية.'],
            'en' => ['title' => 'Community kitchen points (demo)', 'description' => 'Demo layer showing a generic distribution of community kitchen points.'],
        ],
        [
            'key' => 'distribution-points',
            'layer_type' => 'points',
            'status' => 'draft',
            'is_public' => false,
            'display_order' => 40,
            'source_name' => 'بيانات تجريبية داخلية',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","properties":{"name":"نقطة توزيع أ"},"geometry":{"type":"Point","coordinates":[34.44,31.49]}}]}',
            'ar' => ['title' => 'نقاط توزيع (نموذج)', 'description' => 'طبقة تجريبية لنقاط توزيع عامة لأغراض التخطيط والعرض الداخلي.'],
            'en' => ['title' => 'Distribution points (demo)', 'description' => 'Demo layer for generic distribution points for planning and internal display purposes.'],
        ],
        [
            'key' => 'health-outreach-points',
            'layer_type' => 'points',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 50,
            'source_name' => 'بيانات تجريبية داخلية',
            'geojson' => '{"type":"FeatureCollection","features":[{"type":"Feature","properties":{"name":"نقطة توعية صحية أ"},"geometry":{"type":"Point","coordinates":[34.46,31.53]}},{"type":"Feature","properties":{"name":"نقطة توعية صحية ب"},"geometry":{"type":"Point","coordinates":[34.41,31.46]}}]}',
            'ar' => ['title' => 'نقاط توعية صحية (نموذج)', 'description' => 'طبقة تجريبية لمواقع عامة لأنشطة توعية صحية.'],
            'en' => ['title' => 'Health outreach points (demo)', 'description' => 'Demo layer for generic health outreach activity locations.'],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        if (! $this->shouldSeed('map_layers', 'PCDR_MAP_LAYERS_RESEED')) {
            return;
        }

        foreach (self::ITEMS as $item) {
            $id = $manifest->ensureRow(
                'map_layers',
                'map_layers',
                $item['key'],
                [
                    'layer_type' => $item['layer_type'],
                    'status' => $item['status'],
                    'published_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    'display_order' => $item['display_order'],
                    'geojson' => $item['geojson'],
                    'source_name' => $item['source_name'],
                    'source_url' => null,
                    'as_of_date' => null,
                    'is_public' => $item['is_public'],
                    'created_by' => null,
                    'updated_by' => null,
                    ...DemoSeedManifest::stamps(),
                ],
            );

            foreach (['ar', 'en'] as $locale) {
                $tr = $item[$locale];
                $manifest->ensureRow(
                    'map_layer_translations',
                    'map_layer_translations',
                    $item['key'].':'.$locale,
                    [
                        'map_layer_id' => (int) $id,
                        'locale' => $locale,
                        'title' => $tr['title'],
                        'slug' => Str::slug($tr['title']).'-'.$locale,
                        'description' => $tr['description'],
                        ...DemoSeedManifest::stamps(),
                    ],
                    ['map_layer_id' => (int) $id, 'locale' => $locale],
                );
            }
        }
    }

    private function shouldSeed(string $table, string $reseedEnv): bool
    {
        if (filter_var(env($reseedEnv, false), FILTER_VALIDATE_BOOL)) {
            return true;
        }

        return ! DB::table($table)->exists();
    }
}
