<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\HomepageSectionItemTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent seeder for institutional principles (القيم المؤسسية) from the
 * strategic plan. Creates missing value-* records only; never overwrites
 * existing records or translations edited by administrators.
 *
 * Run manually when needed:
 *   php artisan db:seed --class=Database\\Seeders\\PrinciplesSeeder
 */
final class PrinciplesSeeder extends Seeder
{
    public function run(): void
    {
        $section = HomepageSection::query()->firstOrCreate(
            ['key' => 'about'],
            [
                'page_key' => 'home',
                'type' => 'about',
                'status' => 'published',
                'published_at' => now(),
                'is_enabled' => true,
                'display_order' => 3,
            ],
        );

        $principles = $this->principles();

        DB::transaction(function () use ($section, $principles): void {
            foreach ($principles as $index => $principle) {
                $item = HomepageSectionItem::query()->firstOrCreate(
                    [
                        'homepage_section_id' => $section->id,
                        'item_key' => $principle['key'],
                    ],
                    [
                        'item_type' => 'inline',
                        'sort_order' => $index + 1,
                        'is_published' => true,
                        'tab' => 'mission',
                    ],
                );

                foreach (['ar', 'en'] as $locale) {
                    HomepageSectionItemTranslation::query()->firstOrCreate(
                        [
                            'homepage_section_item_id' => $item->id,
                            'locale' => $locale,
                        ],
                        [
                            'title' => $principle[$locale],
                            'label' => $principle[$locale],
                        ],
                    );
                }
            }
        });
    }

    /**
     * @return list<array{key:string,ar:string,en:string}>
     */
    private function principles(): array
    {
        return [
            [
                'key' => 'value-humanity-dignity',
                'ar' => 'الإنسانية وصون الكرامة',
                'en' => 'Humanity and upholding dignity',
            ],
            [
                'key' => 'value-justice-equality',
                'ar' => 'العدالة وعدم التمييز وتكافؤ الفرص',
                'en' => 'Justice, non-discrimination, and equal opportunity',
            ],
            [
                'key' => 'value-integrity-transparency',
                'ar' => 'النزاهة والشفافية والمساءلة',
                'en' => 'Integrity, transparency, and accountability',
            ],
            [
                'key' => 'value-participation-volunteering',
                'ar' => 'المشاركة المجتمعية والعمل التطوعي',
                'en' => 'Community participation and volunteer work',
            ],
            [
                'key' => 'value-professionalism-sustainability',
                'ar' => 'المهنية والكفاءة والاستدامة',
                'en' => 'Professionalism, efficiency, and sustainability',
            ],
            [
                'key' => 'value-partnership-integration',
                'ar' => 'الشراكة والتكامل وعدم الازدواجية',
                'en' => 'Partnership, integration, and avoiding duplication',
            ],
            [
                'key' => 'value-rapid-response-flexibility',
                'ar' => 'الاستجابة السريعة والمرونة في إدارة الأزمات',
                'en' => 'Rapid response and flexibility in crisis management',
            ],
            [
                'key' => 'value-protecting-vulnerable',
                'ar' => 'حماية الفئات الأكثر هشاشة',
                'en' => 'Protection of the most vulnerable groups',
            ],
            [
                'key' => 'value-privacy-data-protection',
                'ar' => 'احترام الخصوصية وحماية البيانات',
                'en' => 'Respect for privacy and data protection',
            ],
            [
                'key' => 'value-learning-improvement',
                'ar' => 'التعلم والتطوير والتحسين المستمر',
                'en' => 'Learning, development, and continuous improvement',
            ],
        ];
    }
}
