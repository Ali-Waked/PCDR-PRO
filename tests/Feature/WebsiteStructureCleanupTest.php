<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class WebsiteStructureCleanupTest extends TestCase
{
    public function test_menu_builder_routes_and_admin_entry_are_removed(): void
    {
        $this->assertFalse(Route::has('cms.menu-builder.index'));
        $this->assertFalse(Route::has('cms.menu-builder.update'));

        $adminNavigation = config('admin_navigation.items', []);
        $allKeys = [];
        foreach ($adminNavigation as $group) {
            foreach ($group['children'] ?? [] as $item) {
                $allKeys[] = $item['key'] ?? null;
            }
        }

        $this->assertNotContains('menu_builder', array_filter($allKeys));
        $this->assertFalse(File::exists(app_path('Http/Controllers/Cms/MenuBuilderController.php')));
        $this->assertFalse(File::isDirectory(resource_path('js/Pages/Cms/MenuBuilder')));
    }

    public function test_public_navigation_seed_no_longer_contains_removed_links(): void
    {
        $source = (string) File::get(database_path('seeders/WebsiteSeeder.php'));

        foreach ([
            "'key' => 'tenders'",
            "'key' => 'jobs'",
            "'key' => 'volunteer'",
            "'key' => 'media_publications'",
            'العطاءات',
            'الوظائف',
            'تطوّع معنا',
            'الإصدارات',
        ] as $needle) {
            $this->assertStringNotContainsString($needle, $source, "WebsiteSeeder should not seed {$needle}");
        }
    }

    public function test_public_header_has_no_legacy_cta_fallback_for_removed_links(): void
    {
        $source = (string) File::get(resource_path('js/Support/headerNavigation.js'));
        $this->assertStringNotContainsString('LEGACY_ACTION_KEYS', $source);
        $this->assertStringNotContainsString('tenders', $source);
        $this->assertStringNotContainsString('jobs', $source);
        $this->assertStringNotContainsString('volunteer', $source);
    }

    public function test_partners_page_translations_use_simple_title_and_new_description(): void
    {
        $ar = (string) File::get(lang_path('ar/website.php'));
        $en = (string) File::get(lang_path('en/website.php'));

        $this->assertStringContainsString("'seo_title' => 'الشركاء'", $ar);
        $this->assertStringContainsString("'public_title' => 'الشركاء'", $ar);
        $this->assertStringContainsString("'seo_title' => 'Partners'", $en);
        $this->assertStringContainsString("'public_title' => 'Partners'", $en);
        $this->assertStringContainsString('تؤمن الجمعية بأهمية التعاون والعمل المشترك', $ar);
        $this->assertStringContainsString('The Association believes in the importance of collaboration and collective action', $en);
    }
}
