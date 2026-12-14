<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\HumanitarianIndicator;

final class IndicatorController extends ManagedContentController
{
    protected string $modelClass = HumanitarianIndicator::class;

    protected string $permissionPrefix = 'indicators';

    protected string $routeName = 'cms.indicators';

    protected string $path = 'cms/indicators';

    protected string $viewDirectory = 'Cms/Managed';

    protected array $title = ['ar' => 'المؤشرات الإنسانية', 'en' => 'Humanitarian Indicators'];

    protected function fields(): array
    {
        return [
            [
                'key' => 'category',
                'type' => 'select',
                'required' => true,
                'label' => ['ar' => 'التصنيف', 'en' => 'Category'],
                'options' => [
                    ['value' => 'social_protection', 'label' => ['ar' => 'الحماية الاجتماعية', 'en' => 'Social protection']],
                    ['value' => 'needs', 'label' => ['ar' => 'الاحتياجات', 'en' => 'Needs']],
                    ['value' => 'recovery', 'label' => ['ar' => 'التعافي', 'en' => 'Recovery']],
                    ['value' => 'protection', 'label' => ['ar' => 'الحماية', 'en' => 'Protection']],
                    ['value' => 'coordination', 'label' => ['ar' => 'التنسيق', 'en' => 'Coordination']],
                ],
                'default' => 'social_protection',
                'section' => 'details',
            ],
            array_merge($this->statusField(), ['section' => 'publishing']),
            [
                'key' => 'value',
                'type' => 'text',
                'label' => ['ar' => 'القيمة', 'en' => 'Value'],
                'max' => 120,
                'section' => 'measurement',
            ],
            [
                'key' => 'unit',
                'type' => 'text',
                'label' => ['ar' => 'الوحدة', 'en' => 'Unit'],
                'max' => 60,
                'section' => 'measurement',
            ],
            [
                'key' => 'period',
                'type' => 'text',
                'label' => ['ar' => 'الفترة الزمنية', 'en' => 'Period'],
                'max' => 60,
                'section' => 'measurement',
            ],
            [
                'key' => 'geographic_scope',
                'type' => 'text',
                'label' => ['ar' => 'النطاق الجغرافي', 'en' => 'Geographic scope'],
                'section' => 'measurement',
            ],
            [
                'key' => 'as_of_date',
                'type' => 'date',
                'label' => ['ar' => 'تاريخ القياس', 'en' => 'As-of date'],
                'section' => 'measurement',
            ],
            [
                'key' => 'source_name',
                'type' => 'text',
                'label' => ['ar' => 'اسم المصدر', 'en' => 'Source name'],
                'section' => 'source',
            ],
            [
                'key' => 'source_url',
                'type' => 'url',
                'label' => ['ar' => 'رابط المصدر', 'en' => 'Source URL'],
                'section' => 'source',
            ],
            array_merge($this->displayOrderField(), ['section' => 'publishing']),
            array_merge($this->publicField(), ['section' => 'publishing']),
        ];
    }

    protected function translationFields(): array
    {
        return [
            [
                'key' => 'title',
                'type' => 'text',
                'required' => ['ar'],
                'label' => ['ar' => 'عنوان المؤشر', 'en' => 'Indicator title'],
            ],
            [
                'key' => 'summary',
                'type' => 'textarea',
                'label' => ['ar' => 'وصف مختصر', 'en' => 'Short description'],
            ],
            [
                'key' => 'methodology_note',
                'type' => 'textarea',
                'label' => ['ar' => 'ملاحظة المنهجية', 'en' => 'Methodology note'],
            ],
        ];
    }
}
