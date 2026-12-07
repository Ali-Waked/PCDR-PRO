<?php

declare(strict_types=1);

/**
 * Phase 3 public website configuration.
 *
 * Content in this file is limited to wording supplied by the approved
 * strategic plan or by the project brief. Nothing here is operational data.
 */
return [
    'name' => [
        'ar' => 'جمعية العمل التشاركي في الأزمات والكوارث',
        'en' => 'The Association for Collaborative Action in Crises and Disasters',
    ],

    'short_name' => [
        'ar' => 'PCDR',
        'en' => 'PCDR',
    ],

    'region' => [
        'ar' => 'قطاع غزة',
        'en' => 'Gaza Strip',
    ],

    'slogan' => [
        'ar' => 'معاً من أجل استجابة إنسانية أكثر فاعلية ومجتمع أكثر صموداً',
        'en' => 'Together for a More Effective Humanitarian Response and a More Resilient Community',
    ],

    'footer_video' => [
        'ar' => 'الفيلم التعريفي بالجمعية',
        'en' => 'Association Introduction Film',
    ],

    'locales' => ['ar', 'en'],
    'default_locale' => 'ar',
    'fallback_locale' => 'en',

    /*
     * Static navigation suggestions for the localized 404 page. Labels are
     * resolved from lang/{locale}/website.php so the error page never needs a
     * database-backed navigation menu.
     */
    'not_found_suggestions' => [
        ['label' => 'home', 'route' => 'public.home'],
    ],

    'description' => [
        'ar' => 'مؤسسة أهلية فلسطينية تعمل على تعزيز الاستجابة الإنسانية والتنسيق والعمل التشاركي في مواجهة الأزمات والكوارث، ودعم المجتمعات المتضررة وتعزيز صمودها.',
        'en' => 'A Palestinian civil society institution working to strengthen humanitarian response, coordination, and collaborative action in crises and disasters, supporting affected communities and enhancing their resilience.',
    ],

    /*
     * The eleven strategic goals are transcribed from the strategic plan. The
     * English labels are working translations supplied by the project brief;
     * they are not represented as formally approved translations. The `code`
     * value is retained only as a stable seed mapping; it is not stored on the
     * CMS goal record and is never shown on the public page.
     */
    'pillars' => [
        ['code' => '01', 'ar' => 'الاستجابة الإنسانية وإدارة الأزمات والكوارث', 'en' => 'Humanitarian Response and Crisis & Disaster Management'],
        ['code' => '02', 'ar' => 'الأمن الغذائي وتحسين الظروف المعيشية', 'en' => 'Food Security and Improved Living Conditions'],
        ['code' => '03', 'ar' => 'التنمية الاقتصادية وسبل العيش ومكافحة الفقر', 'en' => 'Economic Development, Livelihoods and Poverty Reduction'],
        ['code' => '04', 'ar' => 'الحماية الاجتماعية والرعاية النفسية والاجتماعية', 'en' => 'Social Protection and Psychosocial Care'],
        ['code' => '05', 'ar' => 'الصحة العامة والمياه والإصحاح البيئي', 'en' => 'Public Health, Water and Environmental Sanitation'],
        ['code' => '06', 'ar' => 'التعليم وتنمية قدرات الأطفال والشباب', 'en' => 'Education and Child & Youth Capacity Development'],
        ['code' => '07', 'ar' => 'الإسكان والتعافي المبكر وإعادة تأهيل المرافق', 'en' => 'Housing, Early Recovery and Facility Rehabilitation'],
        ['code' => '08', 'ar' => 'المشاركة المجتمعية والتطوع والعمل التشاركي', 'en' => 'Community Participation, Volunteering and Participatory Action'],
        ['code' => '09', 'ar' => 'الشراكات المحلية والدولية واستقطاب التمويل', 'en' => 'Local and International Partnerships and Resource Mobilisation'],
        ['code' => '10', 'ar' => 'الإعلام والاتصال والمناصرة', 'en' => 'Media, Communication and Advocacy'],
        ['code' => '11', 'ar' => 'البحث والدراسات وتقييم الاحتياجات وقياس الأثر', 'en' => 'Research, Studies, Needs Assessment and Impact Measurement'],
    ],

    'impact_framework' => [
        ['key' => 'response', 'ar' => 'الاستجابة الإنسانية', 'en' => 'Emergency Response'],
        ['key' => 'recovery', 'ar' => 'التعافي', 'en' => 'Recovery'],
        ['key' => 'empowerment', 'ar' => 'التمكين', 'en' => 'Empowerment'],
        ['key' => 'development', 'ar' => 'التنمية المستدامة', 'en' => 'Sustainable Development'],
    ],

    'values' => [
        ['ar' => 'الكرامة الإنسانية', 'en' => 'Human dignity'],
        ['ar' => 'النزاهة والشفافية', 'en' => 'Integrity and transparency'],
        ['ar' => 'المساءلة', 'en' => 'Accountability'],
        ['ar' => 'الشراكة', 'en' => 'Partnership'],
        ['ar' => 'الاستقلالية', 'en' => 'Independence'],
        ['ar' => 'عدم التمييز', 'en' => 'Non-discrimination'],
        ['ar' => 'احترام القانون', 'en' => 'Respect for the law'],
        ['ar' => 'الاستجابة القائمة على الاحتياج', 'en' => 'Needs-based response'],
    ],

    'vision' => [
        'ar' => 'مجتمع آمن وقادر على الصمود والتعافي، تتوافر فيه منظومة إنسانية وتنموية تشاركية تستجيب للاحتياجات وتحفظ الكرامة الإنسانية وتعزز العدالة والفرص.',
        'en' => 'A safe and resilient society capable of recovery, with a participatory humanitarian and development system that responds to needs, preserves human dignity, and promotes justice and opportunity.',
    ],

    'mission' => [
        'ar' => 'العمل بالشراكة والتنسيق مع المؤسسات والجهات ذات العلاقة لتطوير استجابات إنسانية وتنموية فعالة ومستدامة، وتعزيز حماية الفئات الأكثر هشاشة، ودعم التعافي وإعادة بناء المجتمعات المتضررة من الأزمات والكوارث.',
        'en' => 'To work in partnership and coordination with relevant institutions and actors to develop effective and sustainable humanitarian and development responses, strengthen protection for the most vulnerable groups, and support recovery and the rebuilding of communities affected by crises and disasters.',
    ],

    'about' => [
        'target_groups' => [
            ['ar' => 'الأسر النازحة والفقيرة والمتضررة من الأزمات', 'en' => 'Displaced, poor and crisis-affected families'],
            ['ar' => 'الأسر التي فقدت مصدر دخلها أو معيلها', 'en' => 'Families that lost their income or breadwinner'],
            ['ar' => 'الأطفال والأيتام والنساء المعيلات', 'en' => 'Children, orphans and female-headed households'],
            ['ar' => 'الأشخاص ذوو الإعاقة وكبار السن والمرضى', 'en' => 'Persons with disabilities, older persons and people with illness'],
            ['ar' => 'الشباب والخريجون والباحثون عن عمل', 'en' => 'Youth, graduates and job seekers'],
            ['ar' => 'الأسر في مراكز الإيواء والمخيمات', 'en' => 'Families in shelters and camps'],
            ['ar' => 'المبادرات واللجان المجتمعية والتعاونيات', 'en' => 'Community initiatives, committees and cooperatives'],
        ],
        'approach' => [
            ['ar' => 'تقييم الاحتياجات وتحديد الأولويات وفق معايير معلنة وغير تمييزية', 'en' => 'Needs assessment and prioritisation against published, non-discriminatory criteria'],
            ['ar' => 'تنسيق الجهود مع الفاعلين المحليين والدوليين لتجنب الازدواجية', 'en' => 'Coordination with local and international actors to avoid duplication'],
            ['ar' => 'تصميم مشاريع مهنية قابلة للاستدامة وقابلة للقياس', 'en' => 'Designing professional, sustainable and measurable projects'],
            ['ar' => 'إشراك المجتمع في التخطيط والتنفيذ والتقييم', 'en' => 'Engaging communities in planning, implementation and evaluation'],
            ['ar' => 'الشفافية والمساءلة وحماية البيانات الشخصية', 'en' => 'Transparency, accountability and protection of personal data'],
        ],
    ],

    'pagination' => 12,

    'uploads' => [
        'max_file_size_kb' => 10240,
        'allowed_image_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
        'allowed_document_mimes' => ['application/pdf', 'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'video/mp4',
            'video/webm',
            'audio/mpeg',
            'audio/wav',
        ],
        'mime_extensions' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'text/plain' => 'txt',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'audio/mpeg' => 'mp3',
            'audio/wav' => 'wav',
        ],
        'private_disk' => 'private',
        'public_disk' => 'public',
    ],

    'inquiry' => [
        'rate_limit' => 5,
        'ip_rate_limit' => 20,
        'rate_decay_minutes' => 10,
    ],
];
