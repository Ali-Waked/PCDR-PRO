<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Administrative navigation contract
|--------------------------------------------------------------------------
|
| Navigation visibility is resolved on the server from RbacService. The Vue
| shell renders this list only; it never decides which capability is allowed.
| The optional `feature` field keeps each group tied to the existing registry
| in config/dashboard_features.php after the information-architecture change.
| Institutional approval entries are intentionally absent.
|
*/

return [
    'groups' => [
        [
            'key' => 'overview',
            'label' => 'overview',
            'feature' => 'overview',
            'items' => [
                ['key' => 'dashboard', 'label' => 'dashboard', 'path' => '/dashboard', 'permission' => null],
            ],
        ],
        [
            'key' => 'content',
            'label' => 'content_website',
            'feature' => 'content',
            'items' => [
                ['key' => 'cms_dashboard', 'label' => 'cms_dashboard', 'path' => '/cms', 'permission' => 'pillars.view'],
                ['key' => 'content_management', 'label' => 'content_management', 'path' => '/cms/content-management', 'permission' => 'website_structure.view'],
                ['key' => 'homepage_settings', 'label' => 'homepage_settings', 'path' => '/cms/homepage-settings', 'permission' => 'website_structure.view'],
                ['key' => 'vision_mission', 'label' => 'vision_mission', 'path' => '/cms/vision-mission', 'permission' => 'homepage.update'],
                ['key' => 'pillars', 'label' => 'pillars', 'path' => '/cms/pillars', 'permission' => 'pillars.view'],
                [
                    'key' => 'board_terms',
                    'label' => 'board_terms',
                    'path' => '/admin/board/terms',
                    'permission' => 'board.view',
                    'active_paths' => ['/admin/board/terms', '/admin/board/members'],
                    'fallback' => [
                        'key' => 'board_members',
                        'label' => 'board_members',
                        'path' => '/admin/board/members',
                        'permission' => 'board.view',
                    ],
                    'search_aliases' => [
                        ['label' => 'board_members_in_terms', 'path' => '/admin/board/members'],
                    ],
                ],
                ['key' => 'achievements', 'label' => 'achievements', 'path' => '/admin/achievements', 'permission' => 'achievements.view'],
                ['key' => 'programs', 'label' => 'programs', 'path' => '/cms/programs', 'permission' => 'programs.view'],
                ['key' => 'projects', 'label' => 'projects', 'path' => '/cms/projects', 'permission' => 'projects.view'],
                ['key' => 'news', 'label' => 'news', 'path' => '/cms/news', 'permission' => 'news.view'],
                ['key' => 'publications', 'label' => 'publications', 'path' => '/cms/publications', 'permission' => 'publications.view'],
                ['key' => 'indicators', 'label' => 'indicators', 'path' => '/cms/indicators', 'permission' => 'indicators.view'],
                ['key' => 'map_layers', 'label' => 'map_layers', 'path' => '/cms/map-layers', 'permission' => 'map_layers.view'],
                ['key' => 'funding_opportunities', 'label' => 'funding_opportunities', 'path' => '/cms/funding-opportunities', 'permission' => 'funding_opportunities.view'],
                ['key' => 'volunteer_opportunities', 'label' => 'volunteer_opportunities', 'path' => '/cms/volunteer-opportunities', 'permission' => 'volunteer_opportunities.view'],
                ['key' => 'volunteer_applications', 'label' => 'volunteer_applications', 'path' => '/cms/volunteer-applications', 'permission' => 'volunteer_applications.view'],
                ['key' => 'success_stories', 'label' => 'success_stories', 'path' => '/cms/success-stories', 'permission' => 'homepage.view'],
                ['key' => 'partner_directory', 'label' => 'partner_directory', 'path' => '/cms/partner-directory', 'permission' => 'directory_partners.view'],
                ['key' => 'gallery', 'label' => 'gallery', 'path' => '/cms/gallery', 'permission' => 'homepage.view'],
                ['key' => 'media', 'label' => 'media', 'path' => '/cms/media', 'permission' => 'media.view'],
                ['key' => 'cms_settings', 'label' => 'cms_settings', 'path' => '/cms/settings', 'permission' => 'settings.view'],
            ],
        ],
        [
            'key' => 'communications',
            'label' => 'communications',
            'feature' => 'engagement',
            'items' => [
                ['key' => 'inquiries', 'label' => 'inquiries', 'path' => '/cms/inquiries', 'permission' => 'inquiries.view'],
                ['key' => 'notifications', 'label' => 'notifications', 'path' => '/operations/phase5/notifications', 'permission' => 'notifications.view'],
                ['key' => 'email_templates', 'label' => 'email_templates', 'path' => '/cms/email-templates', 'permission' => 'email_templates.view'],
            ],
        ],
        [
            'key' => 'identity',
            'label' => 'identity_security',
            'feature' => 'access',
            'items' => [
                ['key' => 'roles', 'label' => 'roles_permissions', 'path' => '/admin/access', 'permission' => 'roles.view'],
                ['key' => 'users', 'label' => 'users', 'path' => '/admin/users', 'permission' => 'users.view'],
                ['key' => 'audit_logs', 'label' => 'audit_logs', 'path' => '/admin/audit-logs', 'permission' => 'audit_logs.view'],
                ['key' => 'audit_archives', 'label' => 'audit_archives', 'path' => '/admin/audit-archives', 'permission' => 'audit_archives.view'],
            ],
        ],
        [
            'key' => 'system',
            'label' => 'system',
            'feature' => 'access',
            'items' => [
                ['key' => 'platform_settings', 'label' => 'platform_settings', 'path' => '/admin/settings', 'permission' => 'settings.view'],
            ],
        ],
    ],
];
