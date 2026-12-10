<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PublicationsSeeder extends Seeder
{
    /** @var list<array<string,mixed>> */
    private const ITEMS = [
        [
            'key' => 'strategic-operational-plan-summary-template',
            'type' => 'periodic_report',
            'status' => 'published',
            'is_public' => true,
            'is_featured' => true,
            'display_order' => 10,
            'publication_date' => '2026-01-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'فريق التخطيط (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'ملخص الخطة التشغيلية 2027-2029 (نموذج)', 'summary' => 'نسخة تجريبية لعرض بنية ملخص خطة تشغيلية على الموقع.', 'body' => 'هذا محتوى تجريبي يوضح كيف يمكن عرض ملخص خطة تشغيلية. النص نموذج للعرض فقط ولا يمثل تقريرًا منشورًا نهائيًا.'],
            'en' => ['title' => 'Operational plan 2027-2029 summary (template)', 'summary' => 'Demo version for showing how an operational-plan summary appears on the website.', 'body' => 'This is demo content showing how an operational-plan summary can be presented. The text is a display template only and is not a final published report.'],
        ],
        [
            'key' => 'needs-assessment-template',
            'type' => 'needs_assessment',
            'status' => 'published',
            'is_public' => true,
            'is_featured' => false,
            'display_order' => 20,
            'publication_date' => '2026-02-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'وحدة المتابعة (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'نموذج تقييم احتياجات مجتمعية', 'summary' => 'قالب توضيحي لهيكل تقييم احتياجات مجتمعية.', 'body' => 'قالب تجريبي يوضح أقسام تقييم الاحتياجات: المنهجية، نطاق الجمع، ومحاور التحليل. لا يتضمن أرقامًا أو نتائج ميدانية.'],
            'en' => ['title' => 'Community needs-assessment template', 'summary' => 'Illustrative template for a community needs-assessment structure.', 'body' => 'A demo template showing needs-assessment sections: methodology, collection scope, and analysis themes. It contains no figures or field results.'],
        ],
        [
            'key' => 'policy-brief-template',
            'type' => 'policy_paper',
            'status' => 'published',
            'is_public' => true,
            'is_featured' => false,
            'display_order' => 30,
            'publication_date' => '2026-03-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'وحدة السياسات (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'ورقة سياسات مختصرة (نموذج)', 'summary' => 'نموذج لورقة سياسات قصيرة لعرض التنسيق والهيكل.', 'body' => 'هذه مسودة تجريبية لورقة سياسات. تُستخدم لعرض شكل المحتوى فقط، ويمكن استبدالها بنص معتمد لاحقًا.'],
            'en' => ['title' => 'Policy brief (template)', 'summary' => 'A short policy-brief template for layout and structure display.', 'body' => 'This is a demo policy-brief draft. It is used only to show content layout and can be replaced with approved text later.'],
        ],
        [
            'key' => 'humanitarian-need-overview-template',
            'type' => 'humanitarian_need',
            'status' => 'draft',
            'is_public' => false,
            'is_featured' => false,
            'display_order' => 40,
            'publication_date' => '2026-04-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'فريق الرصد (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'ملخص احتياجات إنسانية (مسودة نموذج)', 'summary' => 'مسودة تجريبية لعرض تنسيق تقرير احتياجات إنسانية.', 'body' => 'مسودة نموذجية لهيكل تقرير احتياجات إنسانية. لا تتضمن بيانات حالات أو أرقام مستفيدين.'],
            'en' => ['title' => 'Humanitarian needs overview (draft template)', 'summary' => 'Demo draft for showing humanitarian-needs report formatting.', 'body' => 'A template draft for a humanitarian-needs report structure. It includes no case data or beneficiary figures.'],
        ],
        [
            'key' => 'early-recovery-framework-template',
            'type' => 'early_recovery',
            'status' => 'published',
            'is_public' => true,
            'is_featured' => false,
            'display_order' => 50,
            'publication_date' => '2026-05-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'فريق البرامج (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'إطار تعافٍ مبكر (نموذج)', 'summary' => 'نموذج توضيحي لوثيقة إطار تعافٍ مبكر.', 'body' => 'محتوى تجريبي لعرض هيكل إطار تعافٍ مبكر، بما في ذلك الأهداف العامة ومحاور العمل.'],
            'en' => ['title' => 'Early recovery framework (template)', 'summary' => 'Illustrative template for an early-recovery framework document.', 'body' => 'Demo content showing the structure of an early-recovery framework, including general goals and work themes.'],
        ],
        [
            'key' => 'reconstruction-priorities-template',
            'type' => 'reconstruction',
            'status' => 'draft',
            'is_public' => false,
            'is_featured' => false,
            'display_order' => 60,
            'publication_date' => '2026-06-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'فريق البرامج (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'أولويات إعادة الإعمار (مسودة نموذج)', 'summary' => 'مسودة نموذجية لعرض أولويات إعادة الإعمار ضمن وثيقة عامة.', 'body' => 'مسودة تجريبية لهيكل وثيقة أولويات إعادة الإعمار. المحتوى للعرض فقط.'],
            'en' => ['title' => 'Reconstruction priorities (draft template)', 'summary' => 'Template draft for presenting reconstruction priorities in a public document.', 'body' => 'A demo draft for a reconstruction-priorities document structure. Content is for display only.'],
        ],
        [
            'key' => 'annual-report-template',
            'type' => 'annual_report',
            'status' => 'draft',
            'is_public' => false,
            'is_featured' => false,
            'display_order' => 70,
            'publication_date' => '2026-07-01',
            'source_name' => 'مسودة داخلية (نموذج)',
            'author_name' => 'وحدة التقارير (نموذج)',
            'geographic_scope' => 'محافظة غزة',
            'ar' => ['title' => 'قالب تقرير سنوي (مسودة)', 'summary' => 'قالب تجريبي لتصميم تقرير سنوي دون بيانات إنجاز.', 'body' => 'هذا قالب تقرير سنوي تجريبي. لا يحتوي على أرقام إنجاز أو حصيلة مستفيدين، ويستخدم لعرض الهيكل فقط.'],
            'en' => ['title' => 'Annual report template (draft)', 'summary' => 'Demo template for an annual report layout without achievement data.', 'body' => 'This is a demo annual-report template. It contains no achievement figures or beneficiary totals and is used for structure only.'],
        ],
    ];

    public function run(DemoSeedManifest $manifest): void
    {
        if (! $this->shouldSeed('publications', 'PCDR_PUBLICATIONS_RESEED')) {
            return;
        }

        foreach (self::ITEMS as $item) {
            $id = $manifest->ensureRow(
                'publications',
                'publications',
                $item['key'],
                [
                    'type' => $item['type'],
                    'status' => $item['status'],
                    'published_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    'publication_date' => $item['publication_date'],
                    'data_source_date' => null,
                    'source_name' => $item['source_name'],
                    'author_name' => $item['author_name'],
                    'geographic_scope' => $item['geographic_scope'],
                    'is_featured' => $item['is_featured'],
                    'is_public' => $item['is_public'],
                    'display_order' => $item['display_order'],
                    'cover_media_id' => null,
                    'file_media_id' => null,
                    'created_by' => null,
                    'updated_by' => null,
                    'reviewed_by' => null,
                    'safety_review_status' => $item['status'] === 'published' ? 'approved_for_publication' : 'pending',
                    'safety_review_notes' => 'محتوى تجريبي للعرض فقط / Demo display content only.',
                    'safety_reviewed_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    'last_reviewed_at' => $item['status'] === 'published' ? DemoSeedManifest::BASE_TIME : null,
                    ...DemoSeedManifest::stamps(),
                ],
            );

            foreach (['ar', 'en'] as $locale) {
                $tr = $item[$locale];
                $manifest->ensureRow(
                    'publication_translations',
                    'publication_translations',
                    $item['key'].':'.$locale,
                    [
                        'publication_id' => (int) $id,
                        'locale' => $locale,
                        'title' => $tr['title'],
                        'slug' => Str::slug($item['key']).'-'.$locale,
                        'summary' => $tr['summary'],
                        'body' => $tr['body'],
                        'external_url' => null,
                        'file_label' => null,
                        'meta_title' => $tr['title'],
                        'meta_description' => $tr['summary'],
                        ...DemoSeedManifest::stamps(),
                    ],
                    ['publication_id' => (int) $id, 'locale' => $locale],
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
