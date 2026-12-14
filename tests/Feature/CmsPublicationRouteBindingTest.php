<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Publication;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Regression coverage for the CMS publication routes: the localized route
 * group injects `{locale}` before `{publication}`, so controller actions must
 * declare it or implicit model binding never runs.
 */
final class CmsPublicationRouteBindingTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_edit_route_resolves_the_bound_publication(): void
    {
        $publication = $this->draftPublication();

        $this->actingAs($this->publicationEditor())
            ->get(route('cms.publications.edit', ['locale' => self::LOCALE, 'publication' => $publication->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/Publications/Form')
                ->where('publication.id', $publication->id)
            );
    }

    public function test_update_route_resolves_the_bound_publication(): void
    {
        $publication = $this->draftPublication();

        $this->actingAs($this->publicationEditor())
            ->put(route('cms.publications.update', ['locale' => self::LOCALE, 'publication' => $publication->id]), [
                'type' => 'annual_report',
                'status' => 'draft',
                'sourceName' => 'Updated source',
                'ar' => ['title' => 'عنوان محدث'],
            ])
            ->assertRedirect(route('cms.publications.index', ['locale' => self::LOCALE]));

        $publication->refresh();
        $this->assertSame('Updated source', $publication->source_name);
        $this->assertSame('عنوان محدث', $publication->translate(self::LOCALE)?->title);
    }

    public function test_status_route_resolves_the_bound_publication(): void
    {
        $publication = $this->draftPublication();

        $this->actingAs($this->publicationEditor())
            ->post(route('cms.publications.status', ['locale' => self::LOCALE, 'publication' => $publication->id]), [
                'status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $publication->refresh()->status->value);
    }

    private function draftPublication(): Publication
    {
        $publication = Publication::query()->create([
            'type' => 'annual_report',
            'status' => 'draft',
            'publication_date' => now()->toDateString(),
            'source_name' => 'Draft source',
            'is_public' => false,
            'display_order' => 70,
        ]);

        $publication->translations()->create([
            'locale' => self::LOCALE,
            'title' => 'مسودة تقرير',
            'slug' => 'draft-report-'.$publication->id,
            'summary' => '',
        ]);

        return $publication;
    }

    private function publicationEditor(): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'publication-editor-'.$user->id,
            'name' => 'Publication editor',
        ]);

        foreach (['publications.view', 'publications.create', 'publications.update', 'publications.publish', 'publications.unpublish', 'publications.delete'] as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'publications',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
