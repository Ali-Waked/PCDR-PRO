<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fictional public partner directory for the preview dataset.
 *
 * Each partner is represented only by a public logo from the Media Library.
 * Ownership of the records is recorded in the private demo manifest, never in
 * public-facing partner content.
 */
final class DemoDirectorySeeder extends Seeder
{
    /** @var list<array{slug: string, order: int, ar: array{name: string, description: string}, en: array{name: string, description: string}}> */
    private const CATEGORIES = [
        [
            'slug' => 'community-foundations',
            'order' => 10,
            'ar' => [
                'name' => 'المؤسسات المجتمعية المحلية',
                'description' => 'مؤسسات أهلية تنسّق المبادرات المحلية وتدعم أنشطة الأسر في الأحياء.',
            ],
            'en' => [
                'name' => 'Local community foundations',
                'description' => 'Local foundations that coordinate neighbourhood initiatives and support family activities.',
            ],
        ],
        [
            'slug' => 'local-cooperatives',
            'order' => 20,
            'ar' => [
                'name' => 'التعاونيات المحلية',
                'description' => 'تعاونيات يملكها أفراد المجتمع وتعمل في الزراعة والحرف والتخزين الجماعي.',
            ],
            'en' => [
                'name' => 'Local cooperatives',
                'description' => 'Member-owned cooperatives working in farming, crafts and shared storage.',
            ],
        ],
        [
            'slug' => 'education-and-training',
            'order' => 30,
            'ar' => [
                'name' => 'التعليم والتدريب',
                'description' => 'جهات تقدّم دروساً وورشاً عملية للبالغين والشباب في مهارات يومية مفيدة.',
            ],
            'en' => [
                'name' => 'Education and training',
                'description' => 'Groups offering practical lessons and workshops for adults and young people in useful everyday skills.',
            ],
        ],
        [
            'slug' => 'water-and-health',
            'order' => 40,
            'ar' => [
                'name' => 'المياه والصحة',
                'description' => 'مبادرات محلية تعنى بنقاط الماء والتوعية الصحية وممارسات النظافة.',
            ],
            'en' => [
                'name' => 'Water and health',
                'description' => 'Local initiatives focused on water points, health awareness and hygiene practices.',
            ],
        ],
    ];

    /** @var list<array{slug: string, category: string, logo: string, order: int}> */
    private const PARTNERS = [
        ['slug' => 'wadi-spring-foundation', 'category' => 'community-foundations', 'logo' => 'community-garden', 'order' => 10],
        ['slug' => 'rural-orchard-cooperative', 'category' => 'local-cooperatives', 'logo' => 'olive-farming', 'order' => 20],
        ['slug' => 'family-circle-association', 'category' => 'community-foundations', 'logo' => 'adult-education', 'order' => 30],
        ['slug' => 'echo-water-initiative', 'category' => 'water-and-health', 'logo' => 'water-well', 'order' => 40],
        ['slug' => 'community-storehouse-cooperative', 'category' => 'local-cooperatives', 'logo' => 'food-packing', 'order' => 50],
        ['slug' => 'learning-circle-centre', 'category' => 'education-and-training', 'logo' => 'classroom', 'order' => 60],
        ['slug' => 'clean-hands-neighbours', 'category' => 'water-and-health', 'logo' => 'handwashing', 'order' => 70],
        ['slug' => 'field-knowledge-forum', 'category' => 'education-and-training', 'logo' => 'lecture', 'order' => 80],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        $categoryIds = $this->seedCategories($manifest);

        foreach (self::PARTNERS as $partner) {
            $manifest->ensureRow(
                'directory_partners',
                'directory_partners',
                $partner['slug'],
                [
                    'directory_partner_category_id' => $categoryIds[$partner['category']],
                    'logo_media_id' => $this->resolveMediaId($manifest, $partner['logo']),
                    'status' => 'published',
                    'published_at' => DemoSeedManifest::BASE_TIME,
                    'display_order' => $partner['order'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['display_order' => $partner['order']],
            );
        }
    }

    /**
     * @return array<string, int|string>
     */
    private function seedCategories(DemoSeedManifest $manifest): array
    {
        $categoryIds = [];

        foreach (self::CATEGORIES as $category) {
            $categoryId = $manifest->ensureRow(
                'directory_partner_categories',
                'directory_partner_categories',
                $category['slug'],
                [
                    'slug' => $category['slug'],
                    'is_active' => true,
                    'display_order' => $category['order'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['slug' => $category['slug']],
            );

            $categoryIds[$category['slug']] = $categoryId;

            foreach (['ar', 'en'] as $locale) {
                $manifest->ensureRow(
                    'directory_partner_category_translations',
                    'directory_partner_category_translations',
                    $category['slug'].':'.$locale,
                    [
                        'directory_partner_category_id' => $categoryId,
                        'locale' => $locale,
                        'name' => $category[$locale]['name'],
                        'description' => $category[$locale]['description'],
                        ...DemoSeedManifest::stamps(),
                    ],
                    ['directory_partner_category_id' => $categoryId, 'locale' => $locale],
                );
            }
        }

        return $categoryIds;
    }

    private function resolveMediaId(DemoSeedManifest $manifest, string $slug): int|string|null
    {
        $trackedId = $manifest->settingValue(DemoSeedManifest::GROUP, 'key:media:'.$slug);

        if ($trackedId !== null && $trackedId !== '' && ctype_digit($trackedId)) {
            return (int) $trackedId;
        }

        $mediaId = DB::table('media')
            ->where('uuid', DemoSeedManifest::fixedUlid('media:'.$slug))
            ->value('id');

        return is_int($mediaId) || is_string($mediaId) ? $mediaId : null;
    }
}
