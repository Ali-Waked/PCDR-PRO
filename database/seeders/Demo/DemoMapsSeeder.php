<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Illustrative institutional maps for the public preview.
 *
 * Everything here is demo-owned, bilingual, explicitly marked as unverified
 * demo data and cleaned up through the demo manifest. The interactive layers
 * contain generic coordinates around the Gaza Strip and never identify real
 * facilities, people or sensitive locations.
 */
final class DemoMapsSeeder extends Seeder
{
    private const OWNER_KEY = 'owner';

    private const SOURCE_NAME = 'بيانات تجريبية داخلية (PCDR demo)';

    /** @var array<string, array{ar: string, en: string}> */
    private const LEGENDS = [
        'community-service-points' => ['ar' => 'نقطة خدمة مجتمعية', 'en' => 'Community service point'],
        'community-kitchen-points' => ['ar' => 'نقطة مطبخ مجتمعي', 'en' => 'Community kitchen point'],
        'temporary-shelter-areas' => ['ar' => 'منطقة إيواء مؤقتة', 'en' => 'Temporary shelter area'],
        'health-outreach-points' => ['ar' => 'نقطة توعية صحية', 'en' => 'Health outreach point'],
    ];

    /** @var array<string, array<string, mixed>> */
    private const MAPS = [
        'community-services' => [
            'map_type' => 'community_services',
            'publication_mode' => 'interactive',
            'display_order' => 10,
            'collection_date' => '2026-09-15',
            'last_updated_date' => '2026-11-20',
            'static_media' => null,
            'layers' => ['community-service-points', 'community-kitchen-points'],
            'ar' => [
                'title' => 'خريطة الخدمات المجتمعية (بيانات تجريبية)',
                'slug' => 'kharitat-al-khadamat-al-mujtamaiya',
                'description' => 'خريطة تفاعلية توضيحية تعرض توزيعاً عاماً لنقاط الخدمات المجتمعية والمطابخ المجتمعية لأغراض العرض والتدريب.',
                'caption' => 'مواقع عامة تقريبية لا تمثل مرافق حقيقية ولا تصلح للاستخدام الميداني.',
            ],
            'en' => [
                'title' => 'Community services map (demo data)',
                'slug' => 'community-services-map',
                'description' => 'Illustrative interactive map showing a generic distribution of community service points and community kitchens for display and training.',
                'caption' => 'Approximate generic locations; they do not represent real facilities and are not for field use.',
            ],
        ],
        'education-coverage' => [
            'map_type' => 'education_coverage',
            'publication_mode' => 'static',
            'display_order' => 20,
            'collection_date' => '2026-08-01',
            'last_updated_date' => '2026-10-30',
            'static_media' => 'map-education-coverage',
            'layers' => [],
            'ar' => [
                'title' => 'خريطة التغطية التعليمية (بيانات تجريبية)',
                'slug' => 'kharitat-al-taghtiya-al-talimiyya',
                'description' => 'خريطة ثابتة توضيحية لتغطية الأنشطة التعليمية، مخصصة لمعاينة واجهة الخرائط فقط.',
                'caption' => 'صورة توضيحية عامة لا تحتوي على بيانات ميدانية فعلية.',
            ],
            'en' => [
                'title' => 'Education coverage map (demo data)',
                'slug' => 'education-coverage-map',
                'description' => 'Illustrative static map of education activity coverage, intended only for previewing the maps interface.',
                'caption' => 'Generic illustration that contains no verified field data.',
            ],
        ],
        'project-locations' => [
            'map_type' => 'project_locations',
            'publication_mode' => 'attachments',
            'display_order' => 30,
            'collection_date' => '2026-09-01',
            'last_updated_date' => '2026-11-10',
            'static_media' => null,
            'layers' => ['temporary-shelter-areas', 'health-outreach-points'],
            'attachments' => ['map-project-data-pdf'],
            'ar' => [
                'title' => 'خريطة مواقع المشروعات مع مرفقات (بيانات تجريبية)',
                'slug' => 'kharitat-mawaqi-al-mashruat',
                'description' => 'خريطة تفاعلية توضيحية لمواقع أنشطة المشروعات، مع مرفق منهجي مساند. جميع المواقع افتراضية.',
                'caption' => 'تُرفق ملاحظة منهجية توضيحية مع الخريطة التفاعلية.',
            ],
            'en' => [
                'title' => 'Project locations map with attachments (demo data)',
                'slug' => 'project-locations-map',
                'description' => 'Illustrative interactive map of project activity locations with a supporting methodology note. All locations are fictional.',
                'caption' => 'An illustrative methodology note accompanies the interactive map.',
            ],
        ],
        'needs-assessment' => [
            'map_type' => 'needs_assessments',
            'publication_mode' => 'static',
            'display_order' => 40,
            'collection_date' => '2026-07-20',
            'last_updated_date' => '2026-09-25',
            'static_media' => 'map-needs-assessment',
            'layers' => [],
            'ar' => [
                'title' => 'ملخص تقييم الاحتياجات (بيانات تجريبية)',
                'slug' => 'mulakhas-taqyeem-al-ihtiyajat',
                'description' => 'ملف PDF توضيحي لملخص تقييم احتياجات عام، لأغراض معاينة عرض الخرائط الثابتة.',
                'caption' => 'ملف توضيحي لا يتضمن نتائج تقييم حقيقية.',
            ],
            'en' => [
                'title' => 'Needs assessment summary (demo data)',
                'slug' => 'needs-assessment-summary',
                'description' => 'Illustrative PDF summary of a generic needs assessment, used to preview static map delivery.',
                'caption' => 'Illustrative document that contains no real assessment results.',
            ],
        ],
        'geographic-indicators' => [
            'map_type' => 'geographic_indicators',
            'publication_mode' => 'interactive',
            'display_order' => 50,
            'collection_date' => '2026-10-01',
            'last_updated_date' => '2026-11-28',
            'static_media' => null,
            'layers' => ['generalized-indicators'],
            'ar' => [
                'title' => 'مؤشرات جغرافية مجمعة (بيانات تجريبية)',
                'slug' => 'muashirat-jughrafiya-mujamaa',
                'description' => 'خريطة تفاعلية توضيحية لمؤشرات جغرافية مجمعة على مستوى مناطق عامة، دون أي بيانات شخصية أو مواقع حساسة.',
                'caption' => 'قيم المؤشرات افتراضية ومجمعة لأغراض العرض فقط.',
            ],
            'en' => [
                'title' => 'Generalized geographic indicators (demo data)',
                'slug' => 'generalized-geographic-indicators',
                'description' => 'Illustrative interactive map of generalized area-level indicators, with no personal data or sensitive locations.',
                'caption' => 'Indicator values are fictional and aggregated for display only.',
            ],
        ],
    ];

    /** @var array<string, array<string, mixed>> */
    private const MEDIA = [
        'map-education-coverage' => [
            'source' => 'education-coverage.png',
            'path' => 'media/2026/12/demo-map-education-coverage.png',
            'type' => 'image',
            'mime' => 'image/png',
            'extension' => 'png',
            'ar' => [
                'alt_text' => 'خريطة توضيحية للتغطية التعليمية بمناطق ملونة ونقاط',
                'caption' => 'خريطة توضيحية عامة لأغراض العرض، دون بيانات ميدانية فعلية.',
            ],
            'en' => [
                'alt_text' => 'Illustrative education coverage map with coloured zones and points',
                'caption' => 'Generic illustrative map for display only, without verified field data.',
            ],
        ],
        'map-needs-assessment' => [
            'source' => 'needs-assessment.pdf',
            'path' => 'media/2026/12/demo-map-needs-assessment.pdf',
            'type' => 'document',
            'mime' => 'application/pdf',
            'extension' => 'pdf',
            'ar' => [
                'alt_text' => 'ملف PDF توضيحي لملخص تقييم الاحتياجات',
                'caption' => 'ملف توضيحي لا يتضمن نتائج تقييم حقيقية.',
            ],
            'en' => [
                'alt_text' => 'Illustrative needs assessment summary PDF',
                'caption' => 'Illustrative document that contains no real assessment results.',
            ],
        ],
        'map-project-data-pdf' => [
            'source' => 'project-locations-data.pdf',
            'path' => 'media/2026/12/demo-map-project-locations-data.pdf',
            'type' => 'document',
            'mime' => 'application/pdf',
            'extension' => 'pdf',
            'ar' => [
                'alt_text' => 'ملاحظة منهجية مساندة لخريطة مواقع المشروعات',
                'caption' => 'ملاحظة توضيحية مصاحبة، جميع المواقع والبيانات افتراضية.',
            ],
            'en' => [
                'alt_text' => 'Supporting methodology note for the project locations map',
                'caption' => 'Accompanying illustrative note; all locations and data are fictional.',
            ],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        $disk = (string) config('website.uploads.public_disk', 'public');
        $ownerId = $this->resolveOwnerId($manifest);

        $this->seedExtraLayer($manifest);
        $mediaIds = [];

        foreach (self::MEDIA as $key => $definition) {
            $mediaIds[$key] = $this->seedMedia($manifest, $key, $definition, $disk, $ownerId);
        }

        foreach (self::MAPS as $key => $definition) {
            $mapId = $this->seedMap($manifest, $key, $definition, $mediaIds);

            $this->attachLayers($manifest, $mapId, (array) ($definition['layers'] ?? []));
            $this->attachMedia($manifest, $mapId, (array) ($definition['attachments'] ?? []), $mediaIds);
        }
    }

    /** @param array<string, mixed> $definition */
    private function seedMap(DemoSeedManifest $manifest, string $key, array $definition, array $mediaIds): int|string
    {
        $staticMediaId = $definition['static_media'] !== null
            ? ($mediaIds[$definition['static_media']] ?? null)
            : null;

        $attributes = [
            'map_type' => $definition['map_type'],
            'publication_mode' => $definition['publication_mode'],
            'status' => 'published',
            'published_at' => DemoSeedManifest::BASE_TIME,
            'display_order' => (int) $definition['display_order'],
            'source_name' => self::SOURCE_NAME,
            'source_url' => null,
            'collection_date' => $definition['collection_date'],
            'last_updated_date' => $definition['last_updated_date'],
            'verification_status' => 'demo',
            'is_demo' => true,
            'is_public' => true,
            'safety_reviewed' => true,
            'static_media_id' => $staticMediaId,
            'created_by' => null,
            'updated_by' => null,
            ...DemoSeedManifest::stamps(),
        ];

        $mapId = $manifest->ensureRow(
            'maps',
            'maps',
            $key,
            $attributes,
            ['map_type' => $definition['map_type'], 'display_order' => (int) $definition['display_order']],
        );

        DB::table('maps')->where('id', $mapId)->update($attributes);

        foreach (['ar', 'en'] as $locale) {
            $translation = $definition[$locale];

            $manifest->ensureRow(
                'map_translations',
                'map_translations',
                $key.':'.$locale,
                [
                    'map_id' => (int) $mapId,
                    'locale' => $locale,
                    'title' => $translation['title'],
                    'slug' => $translation['slug'],
                    'description' => $translation['description'],
                    'caption' => $translation['caption'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['map_id' => (int) $mapId, 'locale' => $locale],
            );
        }

        return $mapId;
    }

    /** @param list<string> $layerKeys */
    private function attachLayers(DemoSeedManifest $manifest, int|string $mapId, array $layerKeys): void
    {
        $assigned = [];

        foreach ($layerKeys as $layerKey) {
            $layerId = $this->trackedId($manifest, 'map_layers', $layerKey);

            if ($layerId === null) {
                continue;
            }

            $assigned[] = (int) $layerId;
            $legend = $this->legendFor($layerKey);

            DB::table('map_layers')->where('id', $layerId)->update([
                'map_id' => (int) $mapId,
                'is_demo' => true,
                'is_public' => true,
                'safety_reviewed' => true,
                'style_color' => $this->styleColor($layerKey),
                'style_opacity' => 90,
                'legend' => $legend === [] ? null : json_encode($legend, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => DemoSeedManifest::BASE_TIME,
            ]);
        }

        // Release demo layers that were previously assigned to this map but are
        // no longer part of its definition, without touching administrator rows.
        DB::table('map_layers')
            ->where('map_id', $mapId)
            ->where('is_demo', true)
            ->when($assigned !== [], fn ($query) => $query->whereNotIn('id', $assigned))
            ->update(['map_id' => null, 'updated_at' => DemoSeedManifest::BASE_TIME]);
    }

    /** @param list<string> $attachmentKeys @param array<string, int|string> $mediaIds */
    private function attachMedia(DemoSeedManifest $manifest, int|string $mapId, array $attachmentKeys, array $mediaIds): void
    {
        foreach ($attachmentKeys as $index => $key) {
            $mediaId = $mediaIds[$key] ?? null;

            if ($mediaId === null) {
                continue;
            }

            $manifest->ensureRow(
                'map_attachments',
                'map_attachments',
                $mapId.':'.$key,
                [
                    'map_id' => (int) $mapId,
                    'media_id' => (int) $mediaId,
                    'kind' => 'pdf',
                    'display_order' => $index + 1,
                    ...DemoSeedManifest::stamps(),
                ],
                ['map_id' => (int) $mapId, 'media_id' => (int) $mediaId],
            );
        }
    }

    /** @param array<string, mixed> $definition */
    private function seedMedia(
        DemoSeedManifest $manifest,
        string $key,
        array $definition,
        string $disk,
        int|string|null $ownerId,
    ): int|string {
        $sourcePath = storage_path('app/public/media/demo/maps/'.$definition['source']);

        if (! is_readable($sourcePath)) {
            throw new RuntimeException("Demo map asset [{$key}] is not readable.");
        }

        $bytes = file_get_contents($sourcePath);

        if ($bytes === false) {
            throw new RuntimeException("Demo map asset [{$key}] could not be read.");
        }

        $size = strlen($bytes);
        $checksum = hash('sha256', $bytes);

        if (Storage::disk($disk)->put($definition['path'], $bytes, 'public') === false) {
            throw new RuntimeException("Demo map asset [{$key}] could not be written to disk [{$disk}].");
        }

        $width = null;
        $height = null;

        if ($definition['type'] === 'image') {
            $dimensions = @getimagesize($sourcePath);

            if (! is_array($dimensions) || ($dimensions['mime'] ?? null) !== $definition['mime']) {
                throw new RuntimeException("Demo map asset [{$key}] is not a readable image.");
            }

            $width = (int) ($dimensions[0] ?? 0);
            $height = (int) ($dimensions[1] ?? 0);
        }

        $ulid = DemoSeedManifest::fixedUlid('map-media:'.$key);

        $attributes = [
            'uuid' => $ulid,
            'disk' => $disk,
            'path' => $definition['path'],
            'type' => $definition['type'],
            'mime_type' => $definition['mime'],
            'extension' => $definition['extension'],
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
            'checksum' => $checksum,
            'original_name' => $definition['source'],
            'is_restricted' => false,
            'uploaded_by' => $ownerId,
            ...DemoSeedManifest::stamps(),
        ];

        $mediaId = $manifest->ensureRow('media', 'media', $key, $attributes, ['uuid' => $ulid]);
        DB::table('media')->where('id', $mediaId)->update($attributes);

        foreach (['ar', 'en'] as $locale) {
            $translation = $definition[$locale];

            $manifest->ensureRow(
                'media_translations',
                'media_translations',
                $key.':'.$locale,
                [
                    'media_id' => (int) $mediaId,
                    'locale' => $locale,
                    'alt_text' => $translation['alt_text'],
                    'caption' => $translation['caption'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['media_id' => (int) $mediaId, 'locale' => $locale],
            );
        }

        $manifest->trackFile($key, $disk, $definition['path'], [
            'checksum' => $checksum,
            'size_bytes' => $size,
            'natural_key' => $key,
        ]);

        return $mediaId;
    }

    private function seedExtraLayer(DemoSeedManifest $manifest): void
    {
        $geojson = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => [
                        'name' => 'منطقة عامة أ',
                        'category' => 'مؤشر مجمّع',
                        'value' => 62,
                        'unit' => '%',
                        'color' => '#237E7A',
                    ],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[[34.36, 31.44], [34.42, 31.44], [34.42, 31.49], [34.36, 31.49], [34.36, 31.44]]],
                    ],
                ],
                [
                    'type' => 'Feature',
                    'properties' => [
                        'name' => 'منطقة عامة ب',
                        'category' => 'مؤشر مجمّع',
                        'value' => 48,
                        'unit' => '%',
                        'color' => '#4C7896',
                    ],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[[34.44, 31.47], [34.50, 31.47], [34.50, 31.52], [34.44, 31.52], [34.44, 31.47]]],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $attributes = [
            'map_id' => null,
            'layer_type' => 'polygons',
            'status' => 'published',
            'published_at' => DemoSeedManifest::BASE_TIME,
            'display_order' => 60,
            'geojson' => $geojson,
            'legend' => null,
            'source_name' => self::SOURCE_NAME,
            'source_url' => null,
            'as_of_date' => '2026-11-28',
            'is_public' => true,
            'safety_reviewed' => true,
            'is_demo' => true,
            'style_color' => '#237E7A',
            'style_opacity' => 90,
            'created_by' => null,
            'updated_by' => null,
            ...DemoSeedManifest::stamps(),
        ];

        $layerId = $manifest->ensureRow(
            'map_layers',
            'map_layers',
            'generalized-indicators',
            $attributes,
            ['display_order' => 60],
        );
        DB::table('map_layers')->where('id', $layerId)->update($attributes);

        foreach (['ar', 'en'] as $locale) {
            $translation = $locale === 'ar'
                ? [
                    'title' => 'مؤشرات جغرافية مجمعة (نموذج)',
                    'slug' => 'muashirat-jughrafiya-mujamaa',
                    'description' => 'طبقة تجريبية تعرض قيماً مجمعة على مستوى مناطق عامة دون أي تفاصيل شخصية.',
                ]
                : [
                    'title' => 'Generalized geographic indicators (demo)',
                    'slug' => 'generalized-geographic-indicators',
                    'description' => 'Demo layer showing aggregated values for generic areas without personal details.',
                ];

            $manifest->ensureRow(
                'map_layer_translations',
                'map_layer_translations',
                'generalized-indicators:'.$locale,
                [
                    'map_layer_id' => (int) $layerId,
                    'locale' => $locale,
                    'title' => $translation['title'],
                    'slug' => $translation['slug'],
                    'description' => $translation['description'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['map_layer_id' => (int) $layerId, 'locale' => $locale],
            );
        }
    }

    /** @return list<array{label: array{ar: string, en: string}, color: string}> */
    private function legendFor(string $layerKey): array
    {
        $label = self::LEGENDS[$layerKey] ?? null;

        if ($label === null) {
            return [];
        }

        return [['label' => $label, 'color' => $this->styleColor($layerKey)]];
    }

    private function styleColor(string $layerKey): string
    {
        return str_contains($layerKey, 'polygon') || str_contains($layerKey, 'shelter') || str_contains($layerKey, 'indicator')
            ? '#5E8C78'
            : '#237E7A';
    }

    private function trackedId(DemoSeedManifest $manifest, string $module, string $naturalKey): ?int
    {
        $value = $manifest->settingValue(DemoSeedManifest::GROUP, 'key:'.$module.':'.$naturalKey);

        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }

    private function resolveOwnerId(DemoSeedManifest $manifest): int|string|null
    {
        $trackedId = $manifest->settingValue(DemoSeedManifest::GROUP, 'key:users:'.self::OWNER_KEY);

        if ($trackedId !== null && $trackedId !== '') {
            return ctype_digit($trackedId) ? (int) $trackedId : $trackedId;
        }

        $ownerId = DB::table('users')->where('is_platform_owner', true)->orderBy('id')->value('id');

        return is_int($ownerId) || is_string($ownerId) ? $ownerId : null;
    }
}
