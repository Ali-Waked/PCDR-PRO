<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContentSlugRedirect;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\SlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CmsSlugManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_slug_service_prefers_english_and_transliterates_arabic_readably(): void
    {
        $slugs = app(SlugService::class);

        $this->assertSame('gaza-relief', $slugs->generate('Gaza Relief', 'حملة غزة'));
        $this->assertSame('hmla-ghza', $slugs->generate('', 'حملة غزة'));
        $this->assertSame('hmla-ghza', $slugs->normalize('حملة/غزة'));
        $this->assertSame('cafe', $slugs->normalize('Café'));
        $this->assertSame('2026-report', $slugs->normalize('٢٠٢٦ report'));
        $this->assertTrue($slugs->isReserved('news'));
    }

    public function test_automatic_slugs_are_shared_by_both_locales_and_generated_from_the_english_title(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'حملة غزة', 'slug' => ''],
                    'en' => ['title' => 'Gaza Campaign', 'slug' => ''],
                ],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $program = Program::query()->with('translations')->firstOrFail();

        $this->assertSame('gaza-campaign', $program->translations->firstWhere('locale', 'en')?->slug);
        $this->assertSame('gaza-campaign', $program->translations->firstWhere('locale', 'ar')?->slug);
    }

    public function test_automatic_slug_collisions_are_suffixed_instead_of_blocking_the_save(): void
    {
        $editor = $this->editor();

        foreach (range(1, 2) as $index) {
            $this->actingAs($editor)
                ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                    'translations' => [
                        'ar' => ['title' => 'برنامج مشترك', 'slug' => ''],
                        'en' => ['title' => 'Shared Program', 'slug' => ''],
                    ],
                ]))
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $slugs = Program::query()->with('translations')->get()
            ->map(fn (Program $program): string => (string) $program->translations->firstWhere('locale', 'en')?->slug)
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['shared-program', 'shared-program-2'], $slugs);
    }

    public function test_manual_duplicate_and_reserved_slugs_are_rejected(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'برنامج أول', 'slug' => 'custom-program'],
                    'en' => ['title' => 'First Program', 'slug' => 'custom-program'],
                ],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($editor)
            ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'برنامج ثان', 'slug' => 'custom-program'],
                    'en' => ['title' => 'Second Program', 'slug' => 'custom-program'],
                ],
            ]))
            ->assertSessionHasErrors(['translations.ar.slug']);

        $this->actingAs($editor)
            ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'برنامج ثالث', 'slug' => 'news'],
                    'en' => ['title' => 'Third Program', 'slug' => 'news'],
                ],
            ]))
            ->assertSessionHasErrors(['translations.ar.slug']);

        $this->assertSame(1, Program::query()->count());
    }

    public function test_changing_a_published_slug_records_a_permanent_redirect_for_each_locale(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post(route('cms.programs.store', ['locale' => 'en']), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'البرنامج القديم', 'slug' => 'old-program'],
                    'en' => ['title' => 'Old Program', 'slug' => 'old-program'],
                ],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $program = Program::query()->firstOrFail();

        $this->actingAs($editor)
            ->from(route('cms.programs.edit', ['locale' => 'en', 'content' => $program->getKey()]))
            ->put(route('cms.programs.update', ['locale' => 'en', 'content' => $program->getKey()]), $this->programPayload([
                'translations' => [
                    'ar' => ['title' => 'البرنامج الجديد', 'slug' => 'new-program'],
                    'en' => ['title' => 'New Program', 'slug' => 'new-program'],
                ],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('content_slug_redirects', [
            'content_type' => 'programs',
            'content_id' => (string) $program->getKey(),
            'locale' => 'en',
            'path' => 'en/programs/old-program',
            'target_path' => 'en/programs/new-program',
            'status_code' => 301,
        ]);

        $this->assertDatabaseHas('content_slug_redirects', [
            'locale' => 'ar',
            'path' => 'ar/programs/old-program',
            'target_path' => 'ar/programs/new-program',
        ]);

        $this->get('/en/programs/old-program?ref=newsletter')
            ->assertRedirect('/en/programs/new-program?ref=newsletter');

        $this->assertSame(1, ContentSlugRedirect::query()
            ->where('path', 'en/programs/old-program')
            ->value('hits'));
    }

    /** @return array<string, mixed> */
    private function programPayload(array $overrides = []): array
    {
        return array_merge([
            'status' => 'published',
            'display_order' => 1,
            'strategic_pillar_id' => null,
            'cover_media_id' => null,
            'is_featured' => false,
            'translations' => [
                'ar' => ['title' => 'برنامج', 'slug' => ''],
                'en' => ['title' => 'Program', 'slug' => ''],
            ],
        ], $overrides);
    }

    private function editor(): User
    {
        $role = Role::query()->create([
            'key' => 'slug-editor-'.strtolower(Str::random(8)),
            'name' => 'Slug editor',
        ]);

        foreach (['programs.view', 'programs.create', 'programs.update', 'programs.publish', 'programs.unpublish'] as $key) {
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $key,
                'module' => 'programs',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
