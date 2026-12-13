<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Services\HomepageService;
use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Bilingual demo records for the public Media Library.
 *
 * Albums link only the existing demo-owned stock images created by
 * DemoMediaSeeder. One illustrative infographic asset is added here so the
 * media-format filter has real content. Every record is marked as demo data.
 */
final class DemoMediaLibrarySeeder extends Seeder
{
    private const OWNER_KEY = 'owner';

    private const INFOGRAPHIC_KEY = 'community-support-infographic';

    /** @var array<string, mixed> */
    private const INFOGRAPHIC = [
        'source' => 'community-support-infographic.png',
        'path' => 'media/2026/12/demo-media-community-support-infographic.png',
        'ar' => [
            'alt_text' => 'رسم بياني توضيحي لأعمدة ملونة تمثل مؤشرات دعم مجتمعي',
            'caption' => 'رسم توضيحي عام لأغراض العرض، دون أرقام أو نتائج ميدانية حقيقية.',
        ],
        'en' => [
            'alt_text' => 'Illustrative bar chart with coloured columns representing community support indicators',
            'caption' => 'Generic illustration for display purposes, without real figures or field results.',
        ],
    ];

    /** @var array<string, array<string, mixed>> */
    private const ALBUMS = [
        'education-classrooms' => [
            'category' => 'education',
            'media_format' => 'photo',
            'event_date' => '2026-09-12',
            'display_order' => 10,
            'cover' => 'classroom',
            'images' => ['classroom', 'adult-education', 'lecture'],
            'ar' => [
                'title' => 'بيئات تعلّم وورش تدريبية',
                'short_description' => 'مجموعة صور توضيحية لقاعات دراسية وجلسات تعليمية للبالغين.',
            ],
            'en' => [
                'title' => 'Learning spaces and training workshops',
                'short_description' => 'Illustrative photographs of classrooms and adult learning sessions.',
            ],
        ],
        'community-gardens' => [
            'category' => 'community_support',
            'media_format' => 'photo',
            'event_date' => '2026-08-20',
            'display_order' => 20,
            'cover' => 'community-garden',
            'images' => ['community-garden', 'planting', 'tree-planting'],
            'ar' => [
                'title' => 'حدائق مجتمعية ومساحات خضراء',
                'short_description' => 'صور توضيحية لحدائق مشتركة وأعمال زراعة صغيرة في الأحياء.',
            ],
            'en' => [
                'title' => 'Community gardens and green spaces',
                'short_description' => 'Illustrative photographs of shared gardens and small neighbourhood planting work.',
            ],
        ],
        'food-security' => [
            'category' => 'food_security',
            'media_format' => 'photo',
            'event_date' => '2026-10-05',
            'display_order' => 30,
            'cover' => 'food-packing',
            'images' => ['food-packing', 'food-donations', 'food-handover', 'donation-sorting'],
            'ar' => [
                'title' => 'تجهيز وتوزيع المساعدات الغذائية',
                'short_description' => 'صور توضيحية لتعبئة وتوزيع حزم غذائية في سياق مجتمعي.',
            ],
            'en' => [
                'title' => 'Preparing and distributing food assistance',
                'short_description' => 'Illustrative photographs of packing and sharing food parcels in a community setting.',
            ],
        ],
        'health-awareness' => [
            'category' => 'health',
            'media_format' => 'photo',
            'event_date' => '2026-09-28',
            'display_order' => 40,
            'cover' => 'health-check',
            'images' => ['health-check', 'handwashing', 'soap'],
            'ar' => [
                'title' => 'توعية صحية وممارسات النظافة',
                'short_description' => 'صور توضيحية لأنشطة توعية صحية وممارسات نظافة يومية.',
            ],
            'en' => [
                'title' => 'Health awareness and hygiene practices',
                'short_description' => 'Illustrative photographs of health awareness activities and everyday hygiene practices.',
            ],
        ],
        'agriculture-livelihoods' => [
            'category' => 'community_support',
            'media_format' => 'photo',
            'event_date' => '2026-07-15',
            'display_order' => 50,
            'cover' => 'farmer-harvest',
            'images' => ['farmer-harvest', 'olive-farming', 'vegetable-harvest'],
            'ar' => [
                'title' => 'الزراعة وسبل العيش الريفية',
                'short_description' => 'صور توضيحية لحصاد المحاصيل والعناية بالأراضي الزراعية.',
            ],
            'en' => [
                'title' => 'Agriculture and rural livelihoods',
                'short_description' => 'Illustrative photographs of crop harvesting and cultivated land care.',
            ],
        ],
        'water-and-sanitation' => [
            'category' => 'infrastructure',
            'media_format' => 'photo',
            'event_date' => '2026-06-30',
            'display_order' => 60,
            'cover' => 'water-well',
            'images' => ['water-well', 'handwashing', 'soap'],
            'ar' => [
                'title' => 'المياه والنظافة العامة',
                'short_description' => 'صور توضيحية لنقاط مياه وممارسات نظافة مرتبطة بالاستخدام اليومي.',
            ],
            'en' => [
                'title' => 'Water and public hygiene',
                'short_description' => 'Illustrative photographs of water points and hygiene practices for daily use.',
            ],
        ],
        'volunteer-events' => [
            'category' => 'events',
            'media_format' => 'photo',
            'event_date' => '2026-05-18',
            'display_order' => 70,
            'cover' => 'tree-planting',
            'images' => ['tree-planting', 'planting', 'community-garden'],
            'ar' => [
                'title' => 'فعاليات تطوعية ومبادرات بيئية',
                'short_description' => 'صور توضيحية لفعاليات تطوعية مشتركة حول الزراعة والعناية بالمساحات العامة.',
            ],
            'en' => [
                'title' => 'Volunteer events and environmental initiatives',
                'short_description' => 'Illustrative photographs of shared volunteer events around planting and public spaces.',
            ],
        ],
        'community-support-infographic' => [
            'category' => 'community_support',
            'media_format' => 'infographic',
            'event_date' => '2026-11-05',
            'display_order' => 80,
            'cover' => self::INFOGRAPHIC_KEY,
            'images' => [self::INFOGRAPHIC_KEY],
            'ar' => [
                'title' => 'إنفوجرافيك توضيحي لمؤشرات الدعم المجتمعي',
                'short_description' => 'رسم معلوماتي تجريبي يوضح طريقة عرض المؤشرات المجمعة في المكتبة الإعلامية.',
            ],
            'en' => [
                'title' => 'Illustrative community support indicators infographic',
                'short_description' => 'Demo infographic showing how aggregated indicators can be presented in the media library.',
            ],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        $disk = (string) config('website.uploads.public_disk', 'public');
        $ownerId = $this->resolveOwnerId($manifest);

        $mediaIds = $this->seedInfographic($manifest, $disk, $ownerId);

        foreach (self::ALBUMS as $key => $album) {
            $this->seedAlbum($manifest, $key, $album, $mediaIds);
        }

        app(HomepageService::class)->flush();
    }

    /**
     * @return array<string, int>
     */
    private function seedInfographic(DemoSeedManifest $manifest, string $disk, int|string|null $ownerId): array
    {
        $definition = self::INFOGRAPHIC;
        $sourcePath = storage_path('app/public/media/demo/maps/'.$definition['source']);

        if (! is_readable($sourcePath)) {
            throw new RuntimeException('Demo media infographic asset is not readable.');
        }

        $bytes = file_get_contents($sourcePath);

        if ($bytes === false) {
            throw new RuntimeException('Demo media infographic asset could not be read.');
        }

        $dimensions = @getimagesize($sourcePath);

        if (! is_array($dimensions) || ($dimensions['mime'] ?? null) !== 'image/png') {
            throw new RuntimeException('Demo media infographic asset is not a readable PNG.');
        }

        if (Storage::disk($disk)->put($definition['path'], $bytes, 'public') === false) {
            throw new RuntimeException("Demo media infographic could not be written to disk [{$disk}].");
        }

        $size = strlen($bytes);
        $checksum = hash('sha256', $bytes);
        $ulid = DemoSeedManifest::fixedUlid('media:'.self::INFOGRAPHIC_KEY);

        $attributes = [
            'uuid' => $ulid,
            'disk' => $disk,
            'path' => $definition['path'],
            'type' => 'image',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => $size,
            'width' => (int) ($dimensions[0] ?? 0),
            'height' => (int) ($dimensions[1] ?? 0),
            'checksum' => $checksum,
            'original_name' => $definition['source'],
            'is_restricted' => false,
            'uploaded_by' => $ownerId,
            ...DemoSeedManifest::stamps(),
        ];

        $mediaId = $manifest->ensureRow(
            'media',
            'media',
            self::INFOGRAPHIC_KEY,
            $attributes,
            ['uuid' => $ulid],
        );
        DB::table('media')->where('id', $mediaId)->update($attributes);

        foreach (['ar', 'en'] as $locale) {
            $manifest->ensureRow(
                'media_translations',
                'media_translations',
                self::INFOGRAPHIC_KEY.':'.$locale,
                [
                    'media_id' => (int) $mediaId,
                    'locale' => $locale,
                    'alt_text' => $definition[$locale]['alt_text'],
                    'caption' => $definition[$locale]['caption'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['media_id' => (int) $mediaId, 'locale' => $locale],
            );
        }

        $manifest->trackFile(self::INFOGRAPHIC_KEY, $disk, $definition['path'], [
            'checksum' => $checksum,
            'size_bytes' => $size,
            'natural_key' => self::INFOGRAPHIC_KEY,
        ]);

        return [self::INFOGRAPHIC_KEY => (int) $mediaId];
    }

    /**
     * @param  array<string, mixed>  $album
     * @param  array<string, int>  $extraMediaIds
     */
    private function seedAlbum(DemoSeedManifest $manifest, string $key, array $album, array $extraMediaIds): void
    {
        $imageSlugs = array_values(array_unique((array) $album['images']));
        $imageIds = [];

        foreach ($imageSlugs as $slug) {
            $mediaId = $extraMediaIds[$slug] ?? $this->trackedId($manifest, 'media', $slug);

            if ($mediaId === null) {
                throw new RuntimeException(
                    "Demo media [{$slug}] is missing. Run DemoMediaSeeder before DemoMediaLibrarySeeder."
                );
            }

            $imageIds[$slug] = (int) $mediaId;
        }

        $coverId = $imageIds[$album['cover']] ?? null;

        if ($coverId === null) {
            throw new RuntimeException("Demo media cover [{$album['cover']}] is missing.");
        }

        $slug = $key;

        $attributes = [
            'slug' => $slug,
            'category' => $album['category'],
            'media_format' => $album['media_format'],
            'event_date' => $album['event_date'],
            'cover_media_id' => $coverId,
            'status' => 'published',
            'display_order' => (int) $album['display_order'],
            'is_demo' => true,
            ...DemoSeedManifest::stamps(),
        ];

        $albumId = $manifest->ensureRow(
            'gallery_albums',
            'gallery_albums',
            $key,
            $attributes,
            resolver: fn (): ?int => $this->trackedAlbumId($slug),
        );
        DB::table('gallery_albums')->where('id', $albumId)->update($attributes);

        foreach (['ar', 'en'] as $locale) {
            $manifest->ensureRow(
                'gallery_album_translations',
                'gallery_album_translations',
                $key.':'.$locale,
                [
                    'album_id' => (int) $albumId,
                    'locale' => $locale,
                    'title' => $album[$locale]['title'],
                    'short_description' => $album[$locale]['short_description'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['album_id' => (int) $albumId, 'locale' => $locale],
            );
        }

        foreach ($imageSlugs as $position => $imageSlug) {
            $match = ['album_id' => (int) $albumId, 'media_id' => $imageIds[$imageSlug]];

            $manifest->ensurePivot(
                'gallery_album_images',
                $match,
                ['position' => $position + 1],
            );

            // Keep demo-owned positions deterministic on reseed while never
            // touching albums or pivots that the demo manifest does not own.
            DB::table('gallery_album_images')
                ->where($match)
                ->update(['position' => $position + 1, 'updated_at' => DemoSeedManifest::BASE_TIME]);
        }
    }

    private function trackedAlbumId(string $slug): ?int
    {
        $id = DB::table('gallery_albums')
            ->where('slug', $slug)
            ->where('is_demo', true)
            ->value('id');

        return is_int($id) || is_string($id) ? (int) $id : null;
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
