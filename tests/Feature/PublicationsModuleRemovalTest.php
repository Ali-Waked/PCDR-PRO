<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_publications_routes_and_public_pages_are_registered(): void
    {
        foreach (['index', 'create', 'store', 'edit', 'update', 'destroy', 'status'] as $action) {
            $this->assertTrue(Route::has("cms.publications.{$action}"), "cms.publications.{$action} missing");
        }

        $this->assertTrue(Route::has('public.reports.index'));
        $this->assertTrue(Route::has('public.reports.show'));
        $this->assertTrue(Route::has('public.indicators'));
        $this->assertFalse(Route::has('public.information-center'));

        $this->get('/ar/reports')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->component('Public/Reports/Index'));
        $this->get('/ar/indicators')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->component('Public/Indicators/Index'));
        $this->get('/ar/information-center')->assertNotFound();
    }

    public function test_publication_permissions_and_navigation_are_registered(): void
    {
        foreach (['view', 'create', 'update', 'delete', 'publish', 'unpublish'] as $action) {
            $this->assertArrayHasKey("publications.{$action}", (array) config('permissions', []));
        }

        $navigationKeys = [];
        foreach ((array) config('admin_navigation.groups', []) as $group) {
            foreach ((array) ($group['items'] ?? []) as $item) {
                $navigationKeys[] = $item['key'] ?? null;
            }
        }
        $this->assertContains('publications', $navigationKeys);
    }

    public function test_publication_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('publications'));
        $this->assertTrue(Schema::hasTable('publication_translations'));
    }

    public function test_legacy_public_publication_paths_remain_removed(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (['publications', 'publications/report', 'publications/report/download'] as $path) {
                $this->get("/{$locale}/{$path}")->assertNotFound();
            }
        }
    }

    public function test_shared_cms_modules_remain_accessible_with_publications_navigation(): void
    {
        $user = $this->userWith(['pillars.view', 'news.view', 'projects.view', 'media.view']);

        foreach (['cms.dashboard', 'cms.pillars.index', 'cms.news.index', 'cms.projects.index', 'cms.media.index'] as $route) {
            $response = $this->actingAs($user)->get(route($route, ['locale' => 'ar']));
            $response->assertOk();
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
