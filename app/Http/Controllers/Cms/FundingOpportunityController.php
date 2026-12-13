<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\FundingOpportunity;

final class FundingOpportunityController extends ManagedContentController
{
    protected string $modelClass = FundingOpportunity::class;

    protected string $permissionPrefix = 'funding_opportunities';

    protected string $routeName = 'cms.funding-opportunities';

    protected string $path = 'cms/funding-opportunities';

    protected string $viewDirectory = 'Cms/Managed';

    protected array $title = ['ar' => 'فرص التمويل والشراكة', 'en' => 'Funding & Partnership Opportunities'];

    protected string $publicSlugPath = 'funding-opportunities';

    protected function fields(): array
    {
        return [
            [
                'key' => 'category',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'التصنيف', 'en' => 'Category'],
                'options' => [
                    ['value' => 'funding', 'label' => ['ar' => 'فرصة تمويل', 'en' => 'Funding']],
                    ['value' => 'partnership', 'label' => ['ar' => 'شراكة', 'en' => 'Partnership']],
                    ['value' => 'tender', 'label' => ['ar' => 'مناقصة', 'en' => 'Tender']],
                    ['value' => 'capacity', 'label' => ['ar' => 'بناء قدرات', 'en' => 'Capacity building']],
                ],
                'default' => 'partnership',
            ],
            $this->statusField(),
            [
                'key' => 'reference_code',
                'type' => 'text',
                'label' => ['ar' => 'الرمز المرجعي', 'en' => 'Reference code'],
                'max' => 80,
            ],
            [
                'key' => 'deadline',
                'type' => 'date',
                'label' => ['ar' => 'آخر موعد', 'en' => 'Deadline'],
            ],
            [
                'key' => 'geographic_scope',
                'type' => 'text',
                'label' => ['ar' => 'النطاق الجغرافي', 'en' => 'Geographic scope'],
            ],
            [
                'key' => 'donor_name',
                'type' => 'text',
                'label' => ['ar' => 'الجهة المانحة / الشريكة', 'en' => 'Donor / partner'],
            ],
            [
                'key' => 'amount_label',
                'type' => 'text',
                'label' => ['ar' => 'قيمة التمويل (نص معتمد)', 'en' => 'Funding amount (approved label)'],
                'help' => [
                    'ar' => 'تُعرض القيمة النصية فقط بعد اعتمادها. لا تُدخل أرقاماً مالية غير معتمدة للنشر.',
                    'en' => 'Only an approved text label is shown. Do not enter unapproved financial figures.',
                ],
            ],
            [
                'key' => 'currency',
                'type' => 'text',
                'label' => ['ar' => 'العملة', 'en' => 'Currency'],
                'max' => 10,
            ],
            $this->displayOrderField(),
            $this->publicField('فرصة معتمدة للنشر العام', 'Approved for public display'),
        ];
    }

    protected function translationFields(): array
    {
        return [
            [
                'key' => 'title',
                'type' => 'text',
                'required' => ['ar'],
                'label' => ['ar' => 'العنوان', 'en' => 'Title'],
            ],
            [
                'key' => 'slug',
                'type' => 'text',
                'label' => ['ar' => 'الرابط اللطيف', 'en' => 'Slug'],
                'max' => 180,
            ],
            [
                'key' => 'summary',
                'type' => 'textarea',
                'label' => ['ar' => 'وصف مختصر', 'en' => 'Short description'],
            ],
            [
                'key' => 'description',
                'type' => 'textarea',
                'label' => ['ar' => 'الوصف التفصيلي', 'en' => 'Full description'],
            ],
            [
                'key' => 'eligibility',
                'type' => 'textarea',
                'label' => ['ar' => 'شروط الأهلية', 'en' => 'Eligibility'],
            ],
            [
                'key' => 'how_to_apply',
                'type' => 'textarea',
                'label' => ['ar' => 'آلية التقديم', 'en' => 'How to apply'],
            ],
        ];
    }
}
