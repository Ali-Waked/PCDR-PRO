<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cms;

use App\Models\VolunteerOpportunity;

final class VolunteerOpportunityController extends ManagedContentController
{
    protected string $modelClass = VolunteerOpportunity::class;

    protected string $permissionPrefix = 'volunteer_opportunities';

    protected string $routeName = 'cms.volunteer-opportunities';

    protected string $path = 'cms/volunteer-opportunities';

    protected string $viewDirectory = 'Cms/Managed';

    protected array $title = ['ar' => 'فرص التطوع', 'en' => 'Volunteer Opportunities'];

    protected string $publicSlugPath = 'participate';

    protected function fields(): array
    {
        return [
            array_merge($this->statusField(), ['section' => 'publishing']),
            [
                'key' => 'location',
                'type' => 'text',
                'label' => ['ar' => 'الموقع', 'en' => 'Location'],
                'section' => 'logistics',
            ],
            [
                'key' => 'commitment',
                'type' => 'text',
                'label' => ['ar' => 'الالتزام الزمني', 'en' => 'Commitment'],
                'section' => 'logistics',
            ],
            [
                'key' => 'deadline',
                'type' => 'date',
                'label' => ['ar' => 'آخر موعد للتقديم', 'en' => 'Application deadline'],
                'section' => 'logistics',
            ],
            [
                'key' => 'slots',
                'type' => 'number',
                'label' => ['ar' => 'عدد المقاعد', 'en' => 'Available slots'],
                'max' => 1000,
                'section' => 'logistics',
            ],
            [
                'key' => 'is_remote',
                'type' => 'checkbox',
                'label' => ['ar' => 'تطوع عن بُعد', 'en' => 'Remote volunteering'],
                'default' => false,
                'section' => 'logistics',
            ],
            array_merge($this->displayOrderField(), ['section' => 'publishing']),
            array_merge($this->publicField('فرصة تطوع معتمدة للنشر العام', 'Approved for public display'), ['section' => 'publishing']),
        ];
    }

    protected function translationFields(): array
    {
        return [
            [
                'key' => 'title',
                'type' => 'text',
                'required' => ['ar'],
                'label' => ['ar' => 'عنوان الفرصة', 'en' => 'Opportunity title'],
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
                'key' => 'requirements',
                'type' => 'textarea',
                'label' => ['ar' => 'المتطلبات', 'en' => 'Requirements'],
            ],
        ];
    }
}
