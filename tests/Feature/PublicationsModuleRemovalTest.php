<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PublicationsModuleRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_cms_publication_routes_and_classes_are_removed(): void
    {
        foreach (['index', 'create', 'store', 'edit', 'update', 'destroy', 'status'] as $action) {
            $this->assertFalse(Route::has("cms.publications.{$action}"));
        }

        foreach (['ar', 'en'] as $locale) {
            $this->get("/{$locale}/cms/publications")->assertNotFound();
            $this->get("/{$locale}/cms/publications/create")->assertNotFound();
            $this->post("/{$locale}/cms/publications")->assertNotFound();
            $this->get("/{$locale}/cms/publications/1/edit")->assertNotFound();
            $this->put("/{$locale}/cms/publications/1")->assertNotFound();
            $this->delete("/{$locale}/cms/publications/1")->assertNotFound();
            $this->post("/{$locale}/cms/publications/1/status")->assertNotFound();
        }

        $this->assertFileDoesNotExist(app_path('Http/Controllers/Cms/PublicationController.php'));
        $this->assertFileDoesNotExist(app_path('Http/Requests/Cms/PublicationRequest.php'));
        $this->assertFileDoesNotExist(app_path('Models/Publication.php'));
        $this->assertFileDoesNotExist(app_path('Models/PublicationTranslation.php'));
        $this->assertFalse(class_exists('App\\Http\\Controllers\\Cms\\PublicationController', false));
        $this->assertFalse(class_exists('App\\Models\\Publication', false));
        $this->assertFalse(class_exists('App\\Models\\PublicationTranslation', false));
    }

    public function test_publication_permissions_navigation_and_translations_are_removed(): void
    {
        foreach (['view', 'create', 'update', 'delete', 'publish', 'unpublish'] as $action) {
            $key = "publications.{$action}";

            $this->assertArrayNotHasKey($key, (array) config('permissions', []));
            $this->assertArrayNotHasKey($key, (array) config('cms.permissions', []));
        }

        $navigationKeys = [];
        foreach ((array) config('admin_navigation.groups', []) as $group) {
            foreach ((array) ($group['items'] ?? []) as $item) {
                $navigationKeys[] = $item['key'] ?? null;
            }
        }
        $this->assertNotContains('publications', $navigationKeys);

        foreach ([
            'ui.publications',
            'ui.kpis.publications',
            'ui.content.publications',
            'website.navigation.descriptions.publications',
            'website.publication',
            'website.ui.cms_publications',
            'website.ui.key_publications',
            'website.ui.cms_publications_page',
        ] as $key) {
            $this->assertFalse(Lang::has($key), "Translation key {$key} should be removed");
        }
    }

    public function test_legacy_public_publication_paths_remain_removed(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (['publications', 'publications/report', 'publications/report/download'] as $path) {
                $this->get("/{$locale}/{$path}")->assertNotFound();
            }
        }
    }

    public function test_legacy_tables_are_preserved_while_seeders_stop_creating_publication_content(): void
    {
        foreach (['publications', 'publication_translations', 'publication_media'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Legacy table {$table} must remain for historical data");
        }

        $seeder = (string) File::get(database_path('seeders/Demo/DemoContentSeeder.php'));
        $this->assertStringNotContainsString('seedPublications', $seeder);
        $this->assertStringNotContainsString('seedPublicationMedia', $seeder);
        $this->assertStringNotContainsString("'publications'", $seeder);

        $prototypeSeeder = (string) File::get(database_path('seeders/HomepagePrototypeContentSeeder.php'));
        $this->assertStringNotContainsString("'tab' => 'publications'", $prototypeSeeder);
    }

    public function test_shared_cms_modules_remain_accessible_without_publications_navigation(): void
    {
        $user = $this->userWith([
            'pillars.view', 'news.view', 'projects.view', 'media.view',
        ]);

        foreach (['cms.dashboard', 'cms.pillars.index', 'cms.news.index', 'cms.projects.index', 'cms.media.index'] as $route) {
            $response = $this->actingAs($user)->get(route($route, ['locale' => 'ar']));
            $response->assertOk();
            $response->assertInertia(fn (Assert $page) => $page
                ->where('adminNavigation', function ($groups): bool {
                    foreach ($groups as $group) {
                        foreach ((array) ($group['items'] ?? []) as $item) {
                            if (($item['key'] ?? null) === 'publications') {
                                return false;
                            }
                        }
                    }

                    return true;
                }));
        }
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'cms-removal-test-'.$user->id,
            'name' => 'CMS removal test user',
        ]);

        foreach ($keys as $key) {
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $key,
                'module' => 'website',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
