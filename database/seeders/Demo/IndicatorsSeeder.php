<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class IndicatorsSeeder extends Seeder
{
    /** @var list<array<string,mixed>> */
    private const ITEMS = [
        [
            'key' => 'families-benefiting-target',
            'category' => 'social_protection',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 10,
            'value' => '3000',
            'unit' => 'أسرة / families',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الأسر المستفيدة (مستهدف 2027)', 'summary' => 'قيمة مستهدفة ضمن الخطة التشغيلية، وليست قيمة إنجاز.', 'methodology_note' => 'يُحسب بعدد الأسر المسجلة ضمن interventions معتمدة.'],
            'en' => ['title' => 'Families benefiting (2027 target)', 'summary' => 'Target value from the operational plan; not an achievement figure.', 'methodology_note' => 'Counted as families registered under approved interventions.'],
        ],
        [
            'key' => 'food-security-families-target',
            'category' => 'needs',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 20,
            'value' => '1500',
            'unit' => 'أسرة / families',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'أسر الأمن الغذائي (مستهدف 2027)', 'summary' => 'قيمة مستهدفة للأسر ضمن مكوّن الأمن الغذائي.', 'methodology_note' => 'عدد الأسر المستهدفة بخدمات الأمن الغذائي.'],
            'en' => ['title' => 'Food-security families (2027 target)', 'summary' => 'Target value for families under the food-security component.', 'methodology_note' => 'Number of families targeted by food-security services.'],
        ],
        [
            'key' => 'small-projects-target',
            'category' => 'recovery',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 30,
            'value' => '50',
            'unit' => 'مشروع / projects',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'المشاريع الصغيرة المدعومة (مستهدف 2027)', 'summary' => 'هدف خطة تشغيلية لدعم مشاريع صغيرة.', 'methodology_note' => 'يُحتسب المشروع عند اكتمال الدعم والتوثيق.'],
            'en' => ['title' => 'Small projects supported (2027 target)', 'summary' => 'Operational-plan target for supporting small projects.', 'methodology_note' => 'Counted when support and documentation are completed.'],
        ],
        [
            'key' => 'orphans-supported-target',
            'category' => 'social_protection',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 40,
            'value' => '100',
            'unit' => 'طفل/طفلة / children',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الأيتام المستهدفون بالدعم (مستهدف 2027)', 'summary' => 'قيمة مستهدفة للرعاية والدعم، وليست رقم إنجاز.', 'methodology_note' => 'عدد الأطفال المستهدفين ضمن برامج الرعاية.'],
            'en' => ['title' => 'Orphans targeted for support (2027 target)', 'summary' => 'Target value for care and support; not an achievement figure.', 'methodology_note' => 'Number of children targeted under care programs.'],
        ],
        [
            'key' => 'persons-with-disabilities-target',
            'category' => 'social_protection',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 50,
            'value' => '100',
            'unit' => 'شخص / persons',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الأشخاص ذوو الإعاقة المستهدفون (مستهدف 2027)', 'summary' => 'هدف تشغيلي للفئات ذات الأولوية.', 'methodology_note' => 'عدد المستفيدين المستهدفين من خدمات ميسّرة.'],
            'en' => ['title' => 'Persons with disabilities targeted (2027 target)', 'summary' => 'Operational target for priority groups.', 'methodology_note' => 'Number of targeted beneficiaries receiving accessible services.'],
        ],
        [
            'key' => 'psychosocial-beneficiaries-target',
            'category' => 'protection',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 60,
            'value' => '500',
            'unit' => 'مستفيد/ة / beneficiaries',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'مستفيدو الدعم النفسي الاجتماعي (مستهدف 2027)', 'summary' => 'قيمة مستهدفة لخدمات الدعم النفسي الاجتماعي.', 'methodology_note' => 'عدد المشاركين المستهدفين في أنشطة دعم نفسي اجتماعي.'],
            'en' => ['title' => 'Psychosocial support beneficiaries (2027 target)', 'summary' => 'Target value for psychosocial support services.', 'methodology_note' => 'Number of participants targeted for psychosocial support activities.'],
        ],
        [
            'key' => 'youth-trained-target',
            'category' => 'recovery',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 70,
            'value' => '200',
            'unit' => 'شاب/ة / youth',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الشباب المستهدفون بالتدريب (مستهدف 2027)', 'summary' => 'هدف تدريبي ضمن الخطة التشغيلية.', 'methodology_note' => 'عدد الشباب المستهدفين في برامج تدريب مهارات.'],
            'en' => ['title' => 'Youth targeted for training (2027 target)', 'summary' => 'Training target within the operational plan.', 'methodology_note' => 'Number of youth targeted in skills-training programs.'],
        ],
        [
            'key' => 'volunteers-registered-target',
            'category' => 'coordination',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 80,
            'value' => '100',
            'unit' => 'متطوع/ة / volunteers',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'المتطوعون المسجلون (مستهدف 2027)', 'summary' => 'هدف تسجيل متطوعين، وليس عددًا محققًا.', 'methodology_note' => 'عدد المتطوعين المستهدف تسجيلهم ضمن نظام التطوع.'],
            'en' => ['title' => 'Volunteers registered (2027 target)', 'summary' => 'Volunteer registration target, not an achieved count.', 'methodology_note' => 'Number of volunteers targeted for registration in the volunteer system.'],
        ],
        [
            'key' => 'community-committees-target',
            'category' => 'coordination',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 90,
            'value' => '10',
            'unit' => 'لجنة / committees',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'اللجان المجتمعية الفاعلة (مستهدف 2027)', 'summary' => 'هدف تشغيلي لعدد اللجان المجتمعية.', 'methodology_note' => 'عدد اللجان المستهدف تفعيلها ومتابعتها.'],
            'en' => ['title' => 'Active community committees (2027 target)', 'summary' => 'Operational target for community committees.', 'methodology_note' => 'Number of committees targeted for activation and follow-up.'],
        ],
        [
            'key' => 'partnerships-target',
            'category' => 'coordination',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 100,
            'value' => '10',
            'unit' => 'شراكة / partnerships',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الشراكات المستهدفة (مستهدف 2027)', 'summary' => 'هدف لخطة الشراكات، دون ذكر جهات أو إنجازات.', 'methodology_note' => 'عدد اتفاقيات/شراكات مستهدفة ضمن خطة الشراكات.'],
            'en' => ['title' => 'Partnerships targeted (2027 target)', 'summary' => 'Partnership-plan target, without naming entities or achievements.', 'methodology_note' => 'Number of partnership agreements targeted under the partnership plan.'],
        ],
        [
            'key' => 'studies-produced-target',
            'category' => 'needs',
            'status' => 'draft',
            'is_public' => false,
            'display_order' => 110,
            'value' => '4',
            'unit' => 'دراسة / studies',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'الدراسات والتقارير المستهدفة (مستهدف 2027)', 'summary' => 'هدف إنتاج معرفي مستهدف، وليس تقارير منجزة.', 'methodology_note' => 'عدد الدراسات/التقارير المستهدفة ضمن خطة المعرفة.'],
            'en' => ['title' => 'Studies and reports targeted (2027 target)', 'summary' => 'Targeted knowledge-production goal, not completed reports.', 'methodology_note' => 'Number of studies/reports targeted under the knowledge plan.'],
        ],
        [
            'key' => 'awareness-campaigns-target',
            'category' => 'protection',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 120,
            'value' => '8',
            'unit' => 'حملة / campaigns',
            'period' => '2027 (مستهدف / Target)',
            'geographic_scope' => 'محافظة غزة',
            'source_name' => 'الخطة التشغيلية 2027-2029 (هدف)',
            'ar' => ['title' => 'حملات التوعية المستهدفة (مستهدف 2027)', 'summary' => 'هدف لعدد حملات التوعية المجتمعية.', 'methodology_note' => 'عدد الحملات المستهدفة ضمن خطة التوعية.'],
            'en' => ['title' => 'Awareness campaigns targeted (2027 target)', 'summary' => 'Target for the number of community awareness campaigns.', 'methodology_note' => 'Number of campaigns targeted under the awareness plan.'],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        if (! $this->shouldSeed('humanitarian_indicators', 'PCDR_INDICATORS_RESEED')) {
            return;
        }

        foreach (self::ITEMS as $item) {
            $id = $manifest->ensureRow(
                'humanitarian_indicators',
                'humanitarian_indicators',
                $item['key'],
                [
                    'category' => $item['category'],
                    'status' => $item['status'],
                    'published_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    'value' => $item['value'],
                    'unit' => $item['unit'],
                    'period' => $item['period'],
                    'geographic_scope' => $item['geographic_scope'],
                    'source_name' => $item['source_name'],
                    'source_url' => null,
                    'as_of_date' => null,
                    'display_order' => $item['display_order'],
                    'is_public' => $item['is_public'],
                    'created_by' => null,
                    'updated_by' => null,
                    ...DemoSeedManifest::stamps(),
                ],
            );

            foreach (['ar', 'en'] as $locale) {
                $tr = $item[$locale];
                $manifest->ensureRow(
                    'humanitarian_indicator_translations',
                    'humanitarian_indicator_translations',
                    $item['key'].':'.$locale,
                    [
                        'humanitarian_indicator_id' => (int) $id,
                        'locale' => $locale,
                        'title' => $tr['title'],
                        'summary' => $tr['summary'],
                        'methodology_note' => $tr['methodology_note'],
                        ...DemoSeedManifest::stamps(),
                    ],
                    ['humanitarian_indicator_id' => (int) $id, 'locale' => $locale],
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
