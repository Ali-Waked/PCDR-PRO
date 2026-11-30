<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\AchievementYear;
use Illuminate\Database\Seeder;

/**
 * Initial unverified 2027 targets for the annual achievements module.
 *
 * These figures are planning targets, not verified achieved results. The record
 * is seeded as a draft and must be reviewed and published by an authorized
 * administrator. Existing records are never overwritten on repeated runs.
 */
final class DemoAchievementsSeeder extends Seeder
{
    public function run(): void
    {
        $year = AchievementYear::query()->firstOrCreate(
            ['year' => 2027],
            [
                'report_type' => 'target',
                'status' => 'draft',
                'is_default' => false,
                'published_at' => null,
            ],
        );

        foreach ($this->metrics() as $metric) {
            $year->metrics()->firstOrCreate(
                ['key' => $metric['key']],
                $metric,
            );
        }
    }

    /** @return list<array<string, mixed>> */
    private function metrics(): array
    {
        return [
            [
                'key' => 'food_security_families',
                'label_ar' => 'الأسر المستفيدة من برامج الأمن الغذائي',
                'label_en' => 'Families Benefiting from Food Security Programs',
                'value' => 500,
                'sort_order' => 1,
                'is_visible' => true,
            ],
            [
                'key' => 'supported_small_businesses',
                'label_ar' => 'المشاريع الصغيرة المدعومة',
                'label_en' => 'Supported Small Businesses',
                'value' => 50,
                'sort_order' => 2,
                'is_visible' => true,
            ],
            [
                'key' => 'orphan_care_beneficiaries',
                'label_ar' => 'الأيتام المستفيدون من برامج الرعاية',
                'label_en' => 'Orphans Benefiting from Care Programs',
                'value' => 100,
                'sort_order' => 3,
                'is_visible' => true,
            ],
            [
                'key' => 'disability_support_beneficiaries',
                'label_ar' => 'الأشخاص من ذوي الإعاقة المستفيدون من برامج الدعم والتمكين',
                'label_en' => 'People with Disabilities Benefiting from Support and Empowerment Programs',
                'value' => 100,
                'sort_order' => 4,
                'is_visible' => true,
            ],
            [
                'key' => 'psychosocial_support_beneficiaries',
                'label_ar' => 'المستفيدون من برامج الدعم النفسي والاجتماعي',
                'label_en' => 'Beneficiaries of Psychosocial Support Programs',
                'value' => 200,
                'sort_order' => 5,
                'is_visible' => true,
            ],
            [
                'key' => 'training_capacity_beneficiaries',
                'label_ar' => 'الشباب والشابات المستفيدون من التدريب وبناء القدرات',
                'label_en' => 'Young Men and Women Benefiting from Training and Capacity Building',
                'value' => 500,
                'sort_order' => 6,
                'is_visible' => true,
            ],
            [
                'key' => 'active_community_committees',
                'label_ar' => 'اللجان المجتمعية النشطة',
                'label_en' => 'Active Community Committees',
                'value' => 10,
                'sort_order' => 7,
                'is_visible' => true,
            ],
        ];
    }
}
