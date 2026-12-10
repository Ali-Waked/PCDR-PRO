<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class VolunteerOpportunitiesSeeder extends Seeder
{
    /** @var list<array<string,mixed>> */
    private const ITEMS = [
        [
            'key' => 'community-kitchen-support',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 10,
            'location' => 'محافظة غزة',
            'commitment' => '4 ساعات أسبوعياً',
            'deadline' => '+45 days',
            'slots' => 12,
            'is_remote' => false,
            'ar' => ['title' => 'دعم تجهيز الوجبات في مطبخ مجتمعي (نموذج)', 'summary' => 'مساعدة في إعداد وتجهيز الوجبات ضمن فريق منظم.', 'description' => 'فرصة تطوعية تجريبية لدعم أنشطة إعداد الوجبات في مطبخ مجتمعي. المهام تشمل المساعدة في التجهيز والترتيب العام ضمن تعليمات الفريق المشرف.', 'requirements' => 'الالتزام بالمواعيد، القدرة على العمل ضمن فريق، واتباع إرشادات السلامة.'],
            'en' => ['title' => 'Community kitchen meal-preparation support (demo)', 'summary' => 'Help prepare and organize meals with a structured team.', 'description' => 'Demo volunteer opportunity to support meal-preparation activities in a community kitchen. Tasks include preparation assistance and general organization under supervising team guidance.', 'requirements' => 'Commitment to schedule, ability to work in a team, and following safety guidance.'],
        ],
        [
            'key' => 'child-psychosocial-activities',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 20,
            'location' => 'محافظة غزة',
            'commitment' => '6 ساعات أسبوعياً',
            'deadline' => '+60 days',
            'slots' => 8,
            'is_remote' => false,
            'ar' => ['title' => 'مرافقة أنشطة دعم نفسي واجتماعي للأطفال (نموذج)', 'summary' => 'المساعدة في تنظيم أنشطة آمنة وداعمة للأطفال.', 'description' => 'فرصة تطوعية تجريبية للمساعدة في تنظيم أنشطة دعم نفسي واجتماعي للأطفال ضمن مساحة آمنة وبإشراف مختصين.', 'requirements' => 'خبرة أساسية في العمل مع الأطفال أو الاستعداد للتدريب، والالتزام بسلوك مهني يحفظ الخصوصية.'],
            'en' => ['title' => 'Child psychosocial activity support (demo)', 'summary' => 'Help organize safe, supportive activities for children.', 'description' => 'Demo volunteer opportunity to assist with organizing psychosocial support activities for children in a safe space under specialist supervision.', 'requirements' => 'Basic experience with children or willingness to train, and a professional commitment to privacy.'],
        ],
        [
            'key' => 'health-environment-awareness',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 30,
            'location' => 'محافظة غزة',
            'commitment' => 'يومان شهرياً',
            'deadline' => '+75 days',
            'slots' => 15,
            'is_remote' => false,
            'ar' => ['title' => 'حملات توعية صحية وبيئية مجتمعية (نموذج)', 'summary' => 'المشاركة في حملات توعية ميدانية برسائل صحية وبيئية.', 'description' => 'فرصة تطوعية تجريبية للمشاركة في حملات توعية مجتمعية حول النظافة العامة والممارسات الصحية والبيئية.', 'requirements' => 'مهارات تواصل بسيطة، والقدرة على الالتزام بخطة الحملة وتعليماتها.'],
            'en' => ['title' => 'Community health and environmental awareness campaigns (demo)', 'summary' => 'Join field awareness campaigns with health and environmental messages.', 'description' => 'Demo volunteer opportunity to participate in community awareness campaigns on hygiene and healthy environmental practices.', 'requirements' => 'Basic communication skills and ability to follow the campaign plan and instructions.'],
        ],
        [
            'key' => 'needs-assessment-data-collection',
            'status' => 'draft',
            'is_public' => false,
            'display_order' => 40,
            'location' => 'محافظة غزة',
            'commitment' => '8 ساعات أسبوعياً',
            'deadline' => '+90 days',
            'slots' => 10,
            'is_remote' => false,
            'ar' => ['title' => 'جمع بيانات لتقييمات احتياجات مجتمعية (نموذج)', 'summary' => 'دعم جمع بيانات ميدانية وفق نموذج تقييم احتياجات.', 'description' => 'فرصة تطوعية تجريبية لدعم جمع بيانات ميدانية لأغراض تقييم احتياجات مجتمعية، باستخدام أدوات منظمة وبحماية كاملة لخصوصية المشاركين.', 'requirements' => 'دقة في إدخال البيانات، احترام الخصوصية، والالتزام بتعليمات جمع البيانات.'],
            'en' => ['title' => 'Community needs-assessment data collection (demo)', 'summary' => 'Support field data collection using a needs-assessment template.', 'description' => 'Demo volunteer opportunity to support field data collection for community needs assessment using structured tools and full participant-privacy safeguards.', 'requirements' => 'Careful data entry, respect for privacy, and adherence to data-collection instructions.'],
        ],
        [
            'key' => 'distribution-support',
            'status' => 'published',
            'is_public' => true,
            'display_order' => 50,
            'location' => 'محافظة غزة',
            'commitment' => 'حسب جدول التوزيع',
            'deadline' => '+30 days',
            'slots' => 20,
            'is_remote' => false,
            'ar' => ['title' => 'دعم تنظيم نقاط توزيع مساعدات (نموذج)', 'summary' => 'المساعدة في تنظيم الصفوف واستقبال المستفيدين بمحترفية.', 'description' => 'فرصة تطوعية تجريبية للمساعدة في تنظيم نقاط توزيع، بما يشمل ترتيب الاستقبال وتوجيه المستفيدين وفق إجراءات واضحة.', 'requirements' => 'القدرة على العمل الميداني، الهدوء في التعامل مع الجمهور، والالتزام بالتعليمات.'],
            'en' => ['title' => 'Distribution point organization support (demo)', 'summary' => 'Help organize queues and reception at distribution points.', 'description' => 'Demo volunteer opportunity to help organize distribution points, including reception flow and guiding beneficiaries according to clear procedures.', 'requirements' => 'Field readiness, calm public interaction, and commitment to instructions.'],
        ],
        [
            'key' => 'remote-content-support',
            'status' => 'draft',
            'is_public' => false,
            'display_order' => 60,
            'location' => 'عن بُعد',
            'commitment' => '3 ساعات أسبوعياً',
            'deadline' => '+120 days',
            'slots' => 5,
            'is_remote' => true,
            'ar' => ['title' => 'دعم توثيق وأنشطة محتوى عن بُعد (نموذج)', 'summary' => 'مساندة في تنظيم مواد توثيقية ومحتوى مجتمعي.', 'description' => 'فرصة تطوعية تجريبية عن بُعد لدعم ترتيب المواد التوثيقية وصياغة مسودات محتوى مجتمعي غير شخصي.', 'requirements' => 'مهارات كتابة أساسية، التزام بالدقة، وعدم استخدام أي بيانات شخصية.'],
            'en' => ['title' => 'Remote documentation and content support (demo)', 'summary' => 'Assist with organizing documentation materials and community content.', 'description' => 'Demo remote volunteer opportunity to help organize documentation materials and draft non-personal community content.', 'requirements' => 'Basic writing skills, attention to accuracy, and no use of personal data.'],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        if (! $this->shouldSeed('volunteer_opportunities', 'PCDR_VOLUNTEER_OPPORTUNITIES_RESEED')) {
            return;
        }

        foreach (self::ITEMS as $item) {
            $id = $manifest->ensureRow(
                'volunteer_opportunities',
                'volunteer_opportunities',
                $item['key'],
                [
                    'status' => $item['status'],
                    'published_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    'display_order' => $item['display_order'],
                    'location' => $item['location'],
                    'commitment' => $item['commitment'],
                    'deadline' => now()->addDays((int) filter_var($item['deadline'], FILTER_SANITIZE_NUMBER_INT))->toDateString(),
                    'slots' => $item['slots'],
                    'is_remote' => $item['is_remote'],
                    'is_public' => $item['is_public'],
                    'created_by' => null,
                    'updated_by' => null,
                    ...DemoSeedManifest::stamps(),
                ],
                ['location' => $item['location'], 'display_order' => $item['display_order']],
            );

            $this->syncTranslations($manifest, 'volunteer_opportunity_translations', 'volunteer_opportunity_id', $item['key'], (int) $id, $item);
        }
    }

    /**
     * @param  array<string,mixed>  $item
     */
    private function syncTranslations(DemoSeedManifest $manifest, string $table, string $foreignKey, string $key, int $id, array $item): void
    {
        foreach (['ar', 'en'] as $locale) {
            $tr = $item[$locale];
            $manifest->ensureRow(
                $table,
                $table,
                $key.':'.$locale,
                [
                    $foreignKey => $id,
                    'locale' => $locale,
                    'title' => $tr['title'],
                    'slug' => Str::slug($tr['title']).'-'.$locale,
                    'summary' => $tr['summary'],
                    'description' => $tr['description'],
                    'requirements' => $tr['requirements'],
                    ...DemoSeedManifest::stamps(),
                ],
                [$foreignKey => $id, 'locale' => $locale],
            );
        }
    }

    private function shouldSeed(string $table, string $reseedEnv): bool
    {
        if (config('preview.demo_seed') !== true) {
            return false;
        }
        if (filter_var(env($reseedEnv, false), FILTER_VALIDATE_BOOL)) {
            return true;
        }

        return ! DB::table($table)->exists();
    }
}
