<?php

declare(strict_types=1);
use App\Models\Article;
use App\Models\DirectoryPartner;
use App\Models\Project;
use App\Models\StrategicPillar;

/*
|--------------------------------------------------------------------------
| Centralized website structure registry
|--------------------------------------------------------------------------
|
| Pages and sections are predefined by the application. The CMS manages only
| their content and visibility; it can never create a page or a section. This
| registry is the single source of truth used by the seeder, the CMS, public
| route guards and navigation filtering.
|
*/

return [
    'pages' => [
        'home' => [
            'path' => '/',
            'route' => 'public.home',
            'label' => ['ar' => 'الرئيسية', 'en' => 'Home'],
            'order' => 0,
        ],
        'about' => [
            'path' => '/about',
            'route' => 'public.about',
            'label' => ['ar' => 'من نحن', 'en' => 'About us'],
            'order' => 1,
        ],
        'about_vision' => [
            'path' => '/about/vision',
            'route' => 'public.about.vision',
            'label' => ['ar' => 'رؤيتنا', 'en' => 'Our vision'],
            'order' => 2,
        ],
        'about_objectives' => [
            'path' => '/about/objectives',
            'route' => 'public.about.objectives',
            'label' => ['ar' => 'الأهداف الاستراتيجية', 'en' => 'Strategic Goals'],
            'order' => 3,
        ],
        'about_achievements' => [
            'path' => '/about/achievements',
            'route' => 'public.about.achievements',
            'label' => ['ar' => 'إنجازاتنا بالأرقام', 'en' => 'Our achievements in numbers'],
            'order' => 4,
        ],
        'about_board' => [
            'path' => '/about/board',
            'route' => 'public.about.board',
            'label' => ['ar' => 'مجلس الإدارة', 'en' => 'Board of directors'],
            'order' => 5,
        ],
        'work_areas' => [
            'path' => '/work-areas',
            'route' => 'public.work-areas',
            'label' => ['ar' => 'مجالات العمل', 'en' => 'Work Areas'],
            'order' => 6,
        ],
        'programs' => [
            'path' => '/programs',
            'route' => 'public.programs.index',
            'label' => ['ar' => 'برامجنا', 'en' => 'Our Programs'],
            'order' => 7,
        ],
        'projects' => [
            'path' => '/projects',
            'route' => 'public.projects.index',
            'label' => ['ar' => 'مشروعاتنا', 'en' => 'Our Projects'],
            'order' => 8,
        ],
        'partners' => [
            'path' => '/partners',
            'route' => 'public.partners',
            'label' => ['ar' => 'الشراكات والتمويل', 'en' => 'Partnerships & Funding'],
            'order' => 9,
        ],
        'reports' => [
            'path' => '/reports',
            'route' => 'public.reports.index',
            'label' => ['ar' => 'الدراسات والتقارير', 'en' => 'Studies & Reports'],
            'order' => 10,
        ],
        'information_center' => [
            'path' => '/information-center',
            'route' => 'public.information-center',
            'label' => ['ar' => 'مركز المعلومات والتنسيق الإنساني', 'en' => 'Humanitarian Information Center'],
            'order' => 11,
        ],
        'maps' => [
            'path' => '/maps',
            'route' => 'public.maps.index',
            'label' => ['ar' => 'الخرائط والبيانات المكانية', 'en' => 'Maps & Spatial Data'],
            'order' => 12,
        ],
        'media_center' => [
            'path' => '/media',
            'route' => 'public.media.center',
            'label' => ['ar' => 'المكتبة الإعلامية', 'en' => 'Media Library'],
            'order' => 13,
        ],
        'media_news' => [
            'path' => '/media/news',
            'route' => 'public.media.news',
            'label' => ['ar' => 'الأخبار والأنشطة', 'en' => 'News and Activities'],
            'order' => 14,
        ],
        'media_albums' => [
            'path' => '/media/albums',
            'route' => 'public.media.albums',
            'label' => ['ar' => 'المكتبة الإعلامية', 'en' => 'Media Library'],
            'order' => 15,
        ],
        'media_stories' => [
            'path' => '/media/stories',
            'route' => 'public.media.stories',
            'label' => ['ar' => 'قصص النجاح والأثر', 'en' => 'Success Stories & Impact'],
            'order' => 16,
        ],
        'participate' => [
            'path' => '/participate',
            'route' => 'public.participate',
            'label' => ['ar' => 'التطوع والمشاركة', 'en' => 'Volunteering & Participation'],
            'order' => 17,
        ],
        'contact' => [
            'path' => '/contact',
            'route' => 'public.contact',
            'label' => ['ar' => 'اتصل بنا', 'en' => 'Contact Us'],
            'order' => 18,
        ],
        'complaints' => [
            'path' => '/complaints',
            'route' => 'public.complaints',
            'label' => ['ar' => 'الشكاوى والمقترحات', 'en' => 'Complaints & Suggestions'],
            'order' => 19,
        ],
    ],

    'sections' => [
        'hero' => [
            'page' => 'home',
            'order' => 0,
            'label' => ['ar' => 'شريط الصور الرئيسي', 'en' => 'Hero slider'],
            'content' => 'slides',
        ],
        'ticker' => [
            'page' => 'home',
            'order' => 1,
            'label' => ['ar' => 'شريط الإعلانات', 'en' => 'Announcement ticker'],
            // The public ticker renders standalone announcements (title + URL)
            // and may also reference a published article. It has no tabs,
            // icons, images or statistics of its own.
            'content' => 'announcements',
            'source' => 'article',
        ],
        'stories' => [
            'page' => 'home',
            'order' => 2,
            'label' => ['ar' => 'قصص النجاح', 'en' => 'Success stories'],
            'content' => 'stories',
        ],
        'about' => [
            'page' => 'home',
            'order' => 3,
            'label' => ['ar' => 'من نحن', 'en' => 'About us'],
            'content' => 'organization',
        ],
        'vision' => [
            'page' => 'home',
            'order' => 4,
            'label' => ['ar' => 'رؤيتنا', 'en' => 'Our Vision'],
            'content' => 'organization',
            'presentation' => 'about',
        ],
        'objectives' => [
            'page' => 'home',
            'order' => 5,
            'label' => ['ar' => 'أهدافنا', 'en' => 'Our Goals'],
            'content' => 'objectives',
            'presentation' => 'about',
        ],
        'mission' => [
            'page' => 'home',
            'order' => 6,
            'label' => ['ar' => 'رسالتنا', 'en' => 'Our Mission'],
            'content' => 'organization',
            'presentation' => 'about',
        ],
        'vision_mission' => [
            'page' => 'home',
            'order' => 6,
            'label' => ['ar' => 'الرؤية والرسالة', 'en' => 'Vision and mission'],
            'content' => 'organization',
            'presentation' => 'about',
        ],
        'albums' => [
            'page' => 'home',
            'order' => 7,
            'label' => ['ar' => 'المكتبة الإعلامية', 'en' => 'Media Library'],
            'content' => 'albums',
        ],
        'news' => [
            'page' => 'home',
            'order' => 8,
            'label' => ['ar' => 'آخر الأخبار', 'en' => 'Latest news'],
            'content' => 'links',
            'source' => 'article',
        ],
        'latest_projects' => [
            'page' => 'home',
            'order' => 9,
            'label' => ['ar' => 'آخر المشاريع', 'en' => 'Latest projects'],
            'content' => 'links',
            'source' => 'project',
            'tab' => 'projects',
            'presentation' => 'news',
        ],
        'program_areas' => [
            'page' => 'home',
            'order' => 9,
            'label' => ['ar' => 'مجالات العمل المقترحة', 'en' => 'Suggested areas of work'],
            'content' => 'links',
            'source' => 'pillar',
            'presentation' => 'areas',
        ],

        'about_intro' => [
            'page' => 'about',
            'order' => 11,
            'label' => ['ar' => 'مقدمة من نحن', 'en' => 'About introduction'],
            'content' => 'organization',
        ],
        'about_identity' => [
            'page' => 'about',
            'order' => 12,
            'label' => ['ar' => 'الرؤية والرسالة والأهداف', 'en' => 'Vision, mission and objectives'],
            'content' => 'organization',
        ],
        'areas_intro' => [
            'page' => 'projects',
            'order' => 13,
            'label' => ['ar' => 'مقدمة مجالات العمل', 'en' => 'Areas of work introduction'],
            'content' => 'organization',
        ],
        'areas_list' => [
            'page' => 'projects',
            'order' => 14,
            'label' => ['ar' => 'قائمة مجالات العمل', 'en' => 'Areas of work listing'],
            'content' => 'links',
            'source' => 'pillar',
        ],
        'projects_list' => [
            'page' => 'projects',
            'order' => 15,
            'label' => ['ar' => 'قائمة المشاريع', 'en' => 'Projects listing'],
            'content' => 'links',
            'source' => 'project',
        ],
        'partners_list' => [
            'page' => 'partners',
            'order' => 16,
            'label' => ['ar' => 'قائمة الشركاء', 'en' => 'Partners listing'],
            'content' => 'links',
            'source' => 'partner',
        ],
        'media_news' => [
            'page' => 'media_center',
            'order' => 17,
            'label' => ['ar' => 'الأخبار', 'en' => 'News'],
            'content' => 'links',
            'source' => 'article',
        ],
        'media_albums' => [
            'page' => 'media_center',
            'order' => 18,
            'label' => ['ar' => 'المكتبة الإعلامية', 'en' => 'Media Library'],
            'content' => 'albums',
        ],
        'contact_form' => [
            'page' => 'contact',
            'order' => 19,
            'label' => ['ar' => 'نموذج التواصل', 'en' => 'Contact form'],
            'content' => 'organization',
        ],
        'knowledge_center' => [
            'page' => 'home',
            'order' => 10,
            'label' => ['ar' => 'مركز المعرفة الإنسانية', 'en' => 'Humanitarian Knowledge Center'],
            'content' => 'knowledge_center',
            'source' => 'publication',
        ],
        'footer' => [
            'page' => 'home',
            'order' => 20,
            'label' => ['ar' => 'تذييل الموقع', 'en' => 'Site footer'],
            'content' => 'footer',
        ],

        /*
         * Legacy prototype sections are still present in the database and some
         * are publicly enabled. They must stay in the registry so their
         * management destinations, visibility controls and existing records are
         * reachable. They are edited as inline records because their stored
         * items are inline, not links to another CMS module.
         */
        'intro' => [
            'page' => 'home',
            'order' => 1,
            'label' => ['ar' => 'المقدمة', 'en' => 'Introduction'],
            'content' => 'inline',
        ],
        'areas' => [
            'page' => 'home',
            'order' => 2,
            'label' => ['ar' => 'مجالات العمل', 'en' => 'Areas of work'],
            'content' => 'inline',
        ],
        'impact' => [
            'page' => 'home',
            'order' => 2,
            'label' => ['ar' => 'الأثر والأرقام', 'en' => 'Impact and figures'],
            'content' => 'inline',
        ],
        'programs' => [
            'page' => 'home',
            'order' => 3,
            'label' => ['ar' => 'برامجنا', 'en' => 'Our Programs'],
            'content' => 'programs',
            'source' => 'program',
        ],
        'framework' => [
            'page' => 'home',
            'order' => 3,
            'label' => ['ar' => 'الإطار الاستراتيجي', 'en' => 'Strategic framework'],
            'content' => 'inline',
        ],
        'targets' => [
            'page' => 'home',
            'order' => 5,
            'label' => ['ar' => 'المستهدفات', 'en' => 'Targets'],
            'content' => 'inline',
        ],
        'community' => [
            'page' => 'home',
            'order' => 6,
            'label' => ['ar' => 'المجتمع المحلي', 'en' => 'Local community'],
            'content' => 'inline',
        ],
        'partners' => [
            'page' => 'home',
            'order' => 7,
            'label' => ['ar' => 'الشركاء', 'en' => 'Partners'],
            'content' => 'inline',
        ],
        'knowledge' => [
            'page' => 'home',
            'order' => 8,
            'label' => ['ar' => 'المعرفة والموارد', 'en' => 'Knowledge and resources'],
            'content' => 'inline',
        ],
        'cta' => [
            'page' => 'home',
            'order' => 9,
            'label' => ['ar' => 'دعوة للعمل', 'en' => 'Call to action'],
            'content' => 'inline',
        ],
    ],

    /**
     * Hero keys that are presentation controls (CTA buttons), not slides.
     * Slide membership is decided by this registry and by the ticker prefixes
     * below, never by the outdated `slide-` naming convention.
     */
    'hero_non_slide_keys' => ['primary', 'secondary'],

    /**
     * Item prefixes owned by each typed section. Legacy rows keep their keys
     * so historical content remains identifiable after a section move.
     */
    'item_prefixes' => [
        'hero' => ['slide-', 'hero-'],
        'ticker' => ['ticker-'],
        'stories' => ['story-'],
        'vision' => ['vision'],
        'mission' => ['mission'],
        'objectives' => ['objective-', 'value-'],
        'vision_mission' => ['mission', 'vision'],
        'albums' => ['album-'],
        'footer' => ['footer-', 'social-', 'value-'],
    ],

    'link_sources' => [
        'article' => [Article::class],
        'project' => [Project::class],
        'pillar' => [StrategicPillar::class],
        'partner' => [DirectoryPartner::class],
    ],

    /**
     * Only the two sections that are edited as inline homepage content expose a
     * dedicated content control. Every other section is managed in its own
     * authoritative CMS module and keeps only a centralized visibility switch.
     */
    'homepage_settings' => [
        'hero' => ['ar' => 'شريط الصور الرئيسي', 'en' => 'Hero slider', 'content' => 'slides'],
        'impact' => ['ar' => 'بصمتنا في المجتمع', 'en' => 'Our impact', 'content' => 'inline'],
        'programs' => ['ar' => 'برامجنا', 'en' => 'Our Programs', 'content' => 'programs'],
    ],

    /** Sections whose items may be edited through the shared content routes. */
    'editable_sections' => ['hero', 'impact'],

    /** Dedicated editorial surfaces backed by predefined section records. */
    'editorial_sections' => [
        'stories' => ['permission' => 'homepage'],
        'albums' => ['permission' => 'homepage'],
    ],

    /**
     * Public sections whose records are owned by an authoritative CMS module.
     * Explicit homepage links may curate order, but they can never replace the
     * published records that these sections are derived from.
     */
    'authoritative_sections' => [
        'news' => ['source' => 'article', 'limit' => 12],
        'media_news' => ['source' => 'article', 'limit' => 24],
        'latest_projects' => ['source' => 'project', 'limit' => 12],
        'projects' => ['source' => 'project', 'limit' => 24],
        'projects_list' => ['source' => 'project', 'limit' => 24],
        'stories' => ['source' => 'success_story', 'limit' => 12],
        'program_areas' => ['source' => 'pillar', 'limit' => 24],
        'areas_list' => ['source' => 'pillar', 'limit' => 24],
        'objectives' => ['source' => 'pillar', 'limit' => 24],
        'partners_list' => ['source' => 'partner', 'limit' => 24],
        'programs' => ['source' => 'program', 'limit' => 8],
    ],

    'presentation_merges' => [
        'about' => ['vision_mission', 'vision', 'objectives', 'mission'],
        'news' => ['latest_projects'],
    ],
];
