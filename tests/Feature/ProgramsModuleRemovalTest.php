<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HomepageSectionItem;
use App\Models\StrategicPillar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use ReflectionClass;
use Tests\TestCase;

final class ProgramsModuleRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_program_routes_are_unregistered_and_project_routes_remain(): void
    {
        foreach (['index', 'create', 'store', 'edit', 'update', 'destroy', 'status'] as $action) {
            $this->assertFalse(Route::has("cms.programs.{$action}"));
        }

        foreach (['public.programs.index', 'public.programs.show'] as $name) {
            $this->assertFalse(Route::has($name));
        }

        $this->assertTrue(Route::has('public.projects.index'));
        $this->assertTrue(Route::has('cms.projects.index'));

        foreach (['ar', 'en'] as $locale) {
            $this->get("/{$locale}/cms/programs")->assertNotFound();
        }
    }

    public function test_program_permissions_and_rbac_labels_are_absent(): void
    {
        foreach (['view', 'create', 'update', 'delete', 'publish', 'unpublish'] as $action) {
            $key = "programs.{$action}";

            $this->assertArrayNotHasKey($key, (array) config('permissions', []));
            $this->assertArrayNotHasKey($key, (array) config('cms.permissions', []));
        }

        foreach ((array) config('permissions', []) as $key => $definition) {
            $label = strtolower((string) ($definition['label'] ?? ''));

            $this->assertFalse(str_starts_with((string) $key, 'programs.'), (string) $key);
            $this->assertFalse(str_contains($label, 'program'), (string) $key);
        }

        $navigationItems = collect((array) config('admin_navigation.groups', []))
            ->flatMap(static fn (array $group): array => (array) ($group['items'] ?? []));

        $this->assertFalse($navigationItems->contains(
            static fn (array $item): bool => ($item['key'] ?? null) === 'programs',
        ));
        $this->assertFalse($navigationItems->contains(
            static fn (array $item): bool => str_contains(strtolower((string) ($item['label'] ?? '')), 'program'),
        ));
    }

    public function test_cms_structure_no_longer_registers_programs_and_keeps_pillar_areas(): void
    {
        $pages = (array) config('cms_structure.pages', []);
        $sections = (array) config('cms_structure.sections', []);
        $merges = (array) config('cms_structure.presentation_merges', []);

        $this->assertArrayNotHasKey('programs', $pages);
        $this->assertArrayNotHasKey('areas_of_work', $pages);
        $this->assertArrayNotHasKey('programs', $sections);
        $this->assertArrayNotHasKey('interventions', $sections);
        $this->assertArrayNotHasKey('program', (array) config('cms_structure.link_sources', []));
        $this->assertArrayNotHasKey('programs', $merges);

        foreach ($merges as $target => $sources) {
            $this->assertNotContains('programs', array_map('strval', (array) $sources), (string) $target);
        }

        $this->assertArrayHasKey('areas', $sections);
        $this->assertSame('pillar', (string) config('cms_structure.authoritative_sections.areas_list.source'));
        $this->assertSame('pillar', (string) config('cms_structure.authoritative_sections.program_areas.source'));
        $this->assertContains(StrategicPillar::class, (array) config('cms_structure.link_sources.pillar', []));
    }

    public function test_legacy_program_paths_return_not_found_and_projects_still_renders(): void
    {
        foreach (['ar', 'en'] as $locale) {
            $this->get("/{$locale}/programs")->assertNotFound();
        }

        $this->get('/en/projects')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('Public/Editorial/Index'));
    }

    public function test_homepage_section_items_have_no_program_relation_or_type(): void
    {
        $reflection = new ReflectionClass(HomepageSectionItem::class);

        $this->assertFalse($reflection->hasMethod('program'));
        $this->assertFalse($reflection->hasMethod('programs'));

        $source = (string) File::get((string) $reflection->getFileName());

        foreach (['App\Models\Program', 'program_id', "'program'", '"program"'] as $fragment) {
            $this->assertStringNotContainsString($fragment, $source);
        }
    }

    public function test_program_files_and_classes_are_absent(): void
    {
        foreach ([
            'app/Models/Program.php',
            'app/Models/ProgramTranslation.php',
            'app/Http/Controllers/Cms/ProgramController.php',
            'app/Http/Controllers/Public/ProgramsController.php',
            'app/Http/Requests/Cms/ProgramRequest.php',
            'resources/js/Pages/Public/Programs.vue',
            'resources/js/Pages/Public/Programs/Index.vue',
        ] as $relativePath) {
            $this->assertFileDoesNotExist(base_path($relativePath), $relativePath.' still exists.');
        }

        foreach ([
            'App\Models\Program',
            'App\Models\ProgramTranslation',
            'App\Http\Controllers\Cms\ProgramController',
            'App\Http\Controllers\Public\ProgramsController',
            'App\Http\Requests\Cms\ProgramRequest',
        ] as $class) {
            $this->assertFalse(class_exists($class, false), $class.' is still loaded.');
        }
    }

    public function test_removal_migration_drops_program_tables_and_columns(): void
    {
        $this->assertFalse(Schema::hasTable('programs'));
        $this->assertFalse(Schema::hasTable('program_translations'));

        foreach ([
            'projects', 'interventions', 'grant_proposals', 'results_frameworks',
            'indicators', 'assessments', 'operational_reports',
        ] as $table) {
            if (Schema::hasTable($table)) {
                $this->assertFalse(Schema::hasColumn($table, 'program_id'), $table.'.program_id still exists.');
            }
        }

        $migration = (string) File::get(database_path('migrations/2026_11_30_130000_remove_programs_module.php'));

        $this->assertStringContainsString("Schema::dropIfExists('programs')", $migration);
        $this->assertStringContainsString("Schema::dropIfExists('program_translations')", $migration);
        $this->assertStringContainsString("dropColumn('program_id')", $migration);
    }

    public function test_operations_resources_do_not_whitelist_program_id(): void
    {
        foreach ((array) config('operations.resources', []) as $resource => $definition) {
            $this->assertArrayNotHasKey('program_id', (array) ($definition['fields'] ?? []), (string) $resource);

            foreach (['filters', 'search', 'sort', 'translation_fields'] as $key) {
                $this->assertNotContains(
                    'program_id',
                    (array) ($definition[$key] ?? []),
                    "{$resource}.{$key}",
                );
            }
        }

        $this->assertStringNotContainsString('program_id', (string) File::get(config_path('operations.php')));
    }
}
