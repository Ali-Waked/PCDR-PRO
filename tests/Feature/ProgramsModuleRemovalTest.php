<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ProgramsModuleRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_program_routes_and_public_pages_are_registered(): void
    {
        foreach (['index', 'create', 'store', 'edit', 'update', 'destroy', 'status', 'reorder'] as $action) {
            $this->assertTrue(Route::has("cms.programs.{$action}"), "cms.programs.{$action} missing");
        }

        foreach (['public.programs.index', 'public.programs.show'] as $name) {
            $this->assertTrue(Route::has($name), $name.' missing');
        }

        $this->get('/ar/programs')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->component('Public/Programs/Index'));
        $this->get('/en/programs')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->component('Public/Programs/Index'));
    }

    public function test_program_permissions_and_navigation_are_registered(): void
    {
        foreach (['view', 'create', 'update', 'delete', 'publish', 'unpublish'] as $action) {
            $this->assertArrayHasKey("programs.{$action}", (array) config('permissions', []));
        }

        $navigationItems = collect((array) config('admin_navigation.groups', []))
            ->flatMap(static fn (array $group): array => (array) ($group['items'] ?? []));

        $this->assertTrue($navigationItems->contains(
            static fn (array $item): bool => ($item['key'] ?? null) === 'programs',
        ));
    }

    public function test_program_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('programs'));
        $this->assertTrue(Schema::hasTable('program_translations'));
    }
}
