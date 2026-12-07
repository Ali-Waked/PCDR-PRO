<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use Inertia\Inertia;
use Inertia\Response;

final class ParticipationController extends PublicController
{
    public function index(string $locale): Response
    {
        $this->assertPageVisible('participate');

        $ar = $locale === 'ar';

        return Inertia::render('Public/Participation/Index', [
            'page' => [
                'eyebrow' => $ar ? 'المشاركة المجتمعية' : 'Community Participation',
                'title' => $ar ? 'التطوع والمشاركة' : 'Volunteering & Participation',
                'lead' => $ar
                    ? 'نرحب بمبادرات المجتمع وشركاء العمل الإنساني. للتطوع أو المشاركة المجتمعية، تواصل معنا وسنوجه طلبك للقناة المناسبة.'
                    : 'We welcome community initiatives and humanitarian partners. For volunteering or community participation, contact us and we will route your request to the appropriate channel.',
            ],
            'opportunities' => [
                [
                    'title' => $ar ? 'فرص التطوع' : 'Volunteer Opportunities',
                    'description' => $ar ? 'فرص تطوعية تُعلن عند توفرها وفق احتياجات البرامج والاستجابة الميدانية.' : 'Volunteer opportunities are announced when available based on program and field response needs.',
                ],
                [
                    'title' => $ar ? 'المبادرات المجتمعية' : 'Community Initiatives',
                    'description' => $ar ? 'ندعم المبادرات المجتمعية التي تخدم الفئات الأكثر هشاشة وتعزز الصمود.' : 'We support community initiatives that serve the most vulnerable groups and strengthen resilience.',
                ],
                [
                    'title' => $ar ? 'الشراكات والتعاون' : 'Partnerships & Collaboration',
                    'description' => $ar ? 'نرحب بالتنسيق والشراكة مع المؤسسات والجهات ذات العلاقة.' : 'We welcome coordination and partnerships with relevant institutions and actors.',
                ],
            ],
            'contactUrl' => "/{$locale}/contact",
            'meta' => $this->pageSeo(
                $locale,
                'participate',
                $ar ? 'التطوع والمشاركة' : 'Volunteering & Participation',
                $ar ? 'فرص التطوع والمشاركة المجتمعية.' : 'Volunteer and community participation opportunities.',
                "{$locale}/participate",
            ),
        ]);
    }
}
