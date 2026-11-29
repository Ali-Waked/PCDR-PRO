<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\MediaType;
use App\Models\DirectoryPartner;
use App\Models\DirectoryPartnerCategory;
use App\Models\DirectoryPartnerCategoryTranslation;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PartnerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'en';

    private const BOOTSTRAP_EMAIL = 'partner-directory-editor@example.test';

    private const LOGO_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAUAAAAB4CAIAAAAMrLyJAAABdUlEQVR4nO3TMQ0AMAzAsPIn3XLYM0WyEeTJLJA1vwOAdwaGMANDmIEhzMAQZmAIMzCEGRjCDAxhBoYwA0OYgSHMwBBmYAgzMIQZGMIMDGEGhjADQ5iBIczAEGZgCDMwhBkYwgwMYQaGMANDmIEhzMAQZmAIMzCEGRjCDAxhBoYwA0OYgSHMwBBmYAgzMIQZGMIMDGEGhjADQ5iBIczAEGZgCDMwhBkYwgwMYQaGMANDmIEhzMAQZmAIMzCEGRjCDAxhBoYwA0OYgSHMwBBmYAgzMIQZGMIMDGEGhjADQ5iBIczAEGZgCDMwhBkYwgwMYQaGMANDmIEhzMAQZmAIMzCEGRjCDAxhBoYwA0OYgSHMwBBmYAgzMIQZGMIMDGEGhjADQ5iBIczAEGZgCDMwhB0+fVhBMsS3NwAAAABJRU5ErkJggg==';

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cms.bootstrap.email', self::BOOTSTRAP_EMAIL);
        config()->set('cms.local_auth_enabled', true);
        Storage::fake('public');
        Storage::fake('private');
        $this->withoutVite();
    }

    public function test_cms_directory_routes_require_the_distinct_directory_permissions(): void
    {
        $outsider = $this->userWith([]);
        $viewer = $this->userWith(['directory_partners.view']);

        $this->actingAs($outsider)->get($this->cmsRoute('index'))->assertForbidden();
        $this->actingAs($viewer)->get($this->cmsRoute('index'))->assertOk();
        $this->actingAs($viewer)->get($this->cmsRoute('partners.create'))->assertForbidden();
        $this->actingAs($viewer)->get($this->cmsRoute('categories.index'))->assertOk();
        $this->actingAs($viewer)->get($this->cmsRoute('categories.create'))->assertForbidden();

        $category = $this->category('restricted', true, 0, 'Restricted', 'مقيد');
        $partner = $this->partner($category, 'existing', 0);

        $this->actingAs($viewer)->post($this->cmsRoute('partners.store'), $this->partnerPayload())->assertForbidden();
        $this->actingAs($viewer)->put($this->cmsRoute('partners.update', $partner->id), $this->partnerPayload())->assertForbidden();
        $this->actingAs($viewer)->delete($this->cmsRoute('partners.destroy', $partner->id))->assertForbidden();
        $this->actingAs($viewer)->post($this->cmsRoute('categories.store'), $this->categoryPayload())->assertForbidden();
        $this->actingAs($viewer)->delete($this->cmsRoute('categories.destroy', $category->id))->assertForbidden();

        $this->assertSame(1, DirectoryPartner::query()->count());
        $this->assertSame(1, DirectoryPartnerCategory::query()->count());
    }

    public function test_cms_partner_crud_replaces_logos_audits_changes_and_soft_deletes(): void
    {
        $editor = $this->bootstrapUser();
        $category = $this->category('ngos', true, 1, 'NGOs', 'المنظمات الأهلية');

        $this->actingAs($editor)->get($this->cmsRoute('partners.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/PartnerDirectory/Index')
                ->where('view', 'partners')
                ->where('editing', 'new')
                ->where('can.create', true)
                ->where('can.uploadMedia', true)
                ->has('categories'));

        $payload = $this->partnerPayload([
            'directory_partner_category_id' => $category->id,
            'logo' => $this->logo('first-logo.png'),
            'display_order' => 7,
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $payload)->assertRedirect();

        $partner = DirectoryPartner::query()->firstOrFail();
        $firstLogoId = $partner->logo_media_id;
        $this->assertNotNull($firstLogoId);
        $this->assertSame($category->id, $partner->directory_partner_category_id);
        $this->assertSame(7, $partner->display_order);
        $this->assertSame('draft', $partner->status);
        $this->assertNull($partner->website_url);
        $this->assertNull($partner->partnership_year);
        $this->assertDatabaseHas('media', ['id' => $firstLogoId, 'original_name' => 'first-logo.png', 'is_restricted' => 0]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.created',
            'subject_type' => 'directory_partners',
            'subject_id' => (string) $partner->id,
        ]);

        $update = $payload;
        $update['logo'] = $this->logo('replacement-logo.png');
        $update['status'] = 'published';
        $update['published_at'] = now()->subDay()->toDateString();
        $this->actingAs($editor)->put($this->cmsRoute('partners.update', $partner->id), $update)->assertRedirect();

        $partner->refresh();
        $this->assertSame('published', $partner->status);
        $this->assertNotSame($firstLogoId, $partner->logo_media_id);
        $this->assertDatabaseHas('media', ['id' => $partner->logo_media_id, 'original_name' => 'replacement-logo.png']);
        $this->assertDatabaseHas('media', ['id' => $firstLogoId]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.updated',
            'subject_id' => (string) $partner->id,
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'draft'])->assertRedirect();
        $this->assertSame('draft', $partner->fresh()->status);
        $this->assertNull($partner->fresh()->published_at);

        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'published'])->assertRedirect();
        $this->assertSame('published', $partner->fresh()->status);
        $this->assertNotNull($partner->fresh()->published_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.status_updated',
            'subject_id' => (string) $partner->id,
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('partners.reorder'), [
            'id' => $partner->id,
            'display_order' => 2,
        ])->assertRedirect();
        $this->assertSame(2, $partner->fresh()->display_order);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.reordered',
            'subject_id' => (string) $partner->id,
        ]);

        $logoIdBeforeDelete = $partner->logo_media_id;
        $this->actingAs($editor)->delete($this->cmsRoute('partners.destroy', $partner->id))->assertRedirect();
        $this->assertSoftDeleted('directory_partners', ['id' => $partner->id]);
        $this->assertDatabaseHas('media', ['id' => $logoIdBeforeDelete]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.deleted',
            'subject_id' => (string) $partner->id,
        ]);
    }

    public function test_cms_partner_validation_rejects_missing_invalid_oversized_and_tiny_logos(): void
    {
        $editor = $this->bootstrapUser();

        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $this->partnerPayload())
            ->assertSessionHasErrors(['logo' => 'Upload a logo image for this partner.']);

        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'logo' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
        ]))->assertSessionHasErrors(['logo' => 'The partner logo must be an image.']);

        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'logo' => UploadedFile::fake()->createWithContent('tiny.png', base64_decode(self::TINY_PNG, true)),
        ]))->assertSessionHasErrors(['logo' => 'The partner logo must be between 64×32 and 4096×4096 pixels.']);

        config()->set('website.uploads.max_file_size_kb', 1);
        $png = base64_decode(self::LOGO_PNG, true);
        $this->assertNotFalse($png);
        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'logo' => UploadedFile::fake()->createWithContent('oversized.png', $png.str_repeat('x', 2048)),
        ]))->assertSessionHasErrors(['logo' => 'The partner logo must not be larger than 1 KB.']);

        $this->assertSame(0, DirectoryPartner::query()->count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_cms_logo_upload_requires_media_upload_permission(): void
    {
        $limited = $this->userWith(['directory_partners.create', 'directory_partners.update']);

        $this->actingAs($limited)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'logo' => $this->logo('forbidden.png'),
        ]))->assertForbidden();

        $this->assertSame(0, DirectoryPartner::query()->count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_cms_partner_update_without_a_new_logo_retains_the_current_logo(): void
    {
        $editor = $this->bootstrapUser();
        $partner = $this->partner(null, 'unchanged', 3);

        $this->actingAs($editor)->put($this->cmsRoute('partners.update', $partner->id), $this->partnerPayload([
            'status' => 'draft',
            'display_order' => 4,
        ]))->assertRedirect();

        $partner->refresh();
        $this->assertNotNull($partner->logo_media_id);
        $this->assertSame(4, $partner->display_order);
        $this->assertSame(1, Media::query()->count());
    }

    public function test_cms_partner_index_supports_search_status_category_filters_and_pagination(): void
    {
        $editor = $this->bootstrapUser();
        $first = $this->category('first-category', true, 1, 'First', 'الأولى');
        $second = $this->category('second-category', true, 2, 'Second', 'الثانية');

        for ($index = 1; $index <= 21; $index++) {
            $partner = $this->partner(
                $index <= 11 ? $first : $second,
                'partner-'.$index,
                $index,
                $this->media('partner-'.$index.'.png')->id,
            );
            if ($index === 21) {
                $partner->forceFill(['status' => ContentStatus::Draft])->save();
            }
        }

        $this->actingAs($editor)->get($this->cmsRoute('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('view', 'partners')
                ->where('pagination.total', 21)
                ->where('pagination.perPage', 20)
                ->where('counts.all', 21)
                ->where('counts.published', 20)
                ->has('items', 20));

        $this->actingAs($editor)->get($this->cmsRoute('index', [
            'search' => 'partner-21.png',
            'status' => 'draft',
            'category' => 'second-category',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'partner-21.png')
                ->where('filters.status', 'draft')
                ->where('filters.category', 'second-category')
                ->where('pagination.total', 1)
                ->where('items.0.logoName', 'partner-21.png'));
    }

    public function test_cms_partner_index_supports_sorting_per_page_and_query_preserving_redirects(): void
    {
        $editor = $this->bootstrapUser();
        $category = $this->category('sorted-category', true, 1, 'Sorted', 'مرتب');

        $early = $this->partner($category, 'early', 5);
        $late = $this->partner($category, 'late', 9);
        $middle = $this->partner($category, 'middle', 1);
        $early->forceFill(['updated_at' => now()->subDays(3)])->saveQuietly();
        $middle->forceFill(['updated_at' => now()->subDays(2)])->saveQuietly();
        $late->forceFill(['updated_at' => now()->subDay()])->saveQuietly();

        $sortQuery = ['sort' => 'updated_at', 'direction' => 'desc', 'per_page' => 10];
        $this->actingAs($editor)->get($this->cmsRoute('index', $sortQuery))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'updated_at')
                ->where('filters.direction', 'desc')
                ->where('filters.per_page', 10)
                ->where('pagination.perPage', 10)
                ->where('items.0.displayOrder', 9)
                ->where('items.1.displayOrder', 1)
                ->where('items.2.displayOrder', 5));

        $this->actingAs($editor)->get($this->cmsRoute('index', ['sort' => 'display_order', 'direction' => 'desc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.0.displayOrder', 9)
                ->where('items.2.displayOrder', 1));

        $partnerQuery = [
            'search' => 'sorted-category',
            'status' => 'published',
            'category' => 'sorted-category',
            'sort' => 'updated_at',
            'direction' => 'desc',
            'per_page' => 10,
            'page' => 1,
        ];
        $this->actingAs($editor)->put(
            $this->cmsRoute('partners.update', $late->id, $partnerQuery),
            $this->partnerPayload(['status' => 'published', 'display_order' => 9]),
        )->assertRedirect($this->cmsRoute('index', $partnerQuery));
    }

    public function test_cms_categories_can_be_created_updated_reordered_deactivated_and_safely_deleted(): void
    {
        $editor = $this->bootstrapUser();

        $this->actingAs($editor)->get($this->cmsRoute('categories.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/PartnerDirectory/Index')
                ->where('view', 'categories')
                ->where('editing', 'new'));

        $payload = $this->categoryPayload([
            'slug' => 'local-ngos',
            'is_active' => true,
            'display_order' => 4,
            'translations' => [
                'ar' => ['name' => 'المنظمات المحلية', 'description' => 'وصف عربي'],
                'en' => ['name' => 'Local NGOs', 'description' => 'English description'],
            ],
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('categories.store'), $payload)->assertRedirect();

        $category = DirectoryPartnerCategory::query()->firstOrFail();
        $this->assertSame('local-ngos', $category->slug);
        $this->assertSame(4, $category->display_order);
        $this->assertTrue($category->is_active);
        $this->assertSame('Local NGOs', $category->t('name', 'en'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.category_created',
            'subject_type' => 'directory_partner_categories',
            'subject_id' => (string) $category->id,
        ]);

        $update = $payload;
        $update['translations']['en']['name'] = 'Updated NGOs';
        $this->actingAs($editor)->put($this->cmsRoute('categories.update', $category->id), $update)->assertRedirect();
        $this->assertSame('Updated NGOs', $category->fresh()->t('name', 'en'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.category_updated',
            'subject_id' => (string) $category->id,
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('categories.reorder'), [
            'id' => $category->id,
            'display_order' => 9,
        ])->assertRedirect();
        $this->assertSame(9, $category->fresh()->display_order);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.category_reordered',
            'subject_id' => (string) $category->id,
        ]);

        $partner = $this->partner($category, 'protected', 1);
        $this->actingAs($editor)->delete($this->cmsRoute('categories.destroy', $category->id))->assertRedirect();
        $this->assertNotSoftDeleted('directory_partner_categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'directory_partners.category_deleted',
            'subject_id' => (string) $category->id,
        ]);

        $this->actingAs($editor)->post($this->cmsRoute('categories.status', $category->id), ['is_active' => false])->assertRedirect();
        $this->assertFalse($category->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.category_status_updated',
            'subject_id' => (string) $category->id,
        ]);

        $partner->delete();
        $this->actingAs($editor)->delete($this->cmsRoute('categories.destroy', $category->id))->assertRedirect();
        $this->assertSoftDeleted('directory_partner_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory_partners.category_deleted',
            'subject_id' => (string) $category->id,
        ]);
    }

    public function test_cms_category_validation_rejects_duplicate_slugs_and_incomplete_translations(): void
    {
        $editor = $this->bootstrapUser();
        $existing = $this->category('unique-category', true, 0, 'Unique', 'فريدة');

        $this->actingAs($editor)->post($this->cmsRoute('categories.store'), $this->categoryPayload([
            'slug' => $existing->slug,
        ]))->assertSessionHasErrors(['slug']);

        $this->actingAs($editor)->post($this->cmsRoute('categories.store'), $this->categoryPayload([
            'slug' => 'missing-names',
            'translations' => [
                'ar' => ['name' => ''],
                'en' => ['name' => '   '],
            ],
        ]))->assertSessionHasErrors([
            'translations.ar.name',
            'translations.en.name',
        ]);

        $this->assertSame(1, DirectoryPartnerCategory::query()->count());
    }

    public function test_public_directory_only_exposes_published_logos_from_active_categories(): void
    {
        $active = $this->category('active-category', true, 1, 'Active category', 'فئة نشطة');
        $inactive = $this->category('inactive-category', false, 2, 'Inactive category', 'فئة غير نشطة');

        $this->partner($active, 'first-public', 5, $this->media('public-logo.png')->id);
        $this->partner($active, 'second-public', 2, $this->media('second-logo.png')->id);
        $this->partner(null, 'other-public', 1, $this->media('other-logo.png')->id);
        $this->partner($active, 'private-logo', 8, $this->media('private-logo.png', true)->id);

        foreach (['Draft partner', 'Archived partner', 'Future partner', 'Hidden category partner', 'Deleted partner'] as $name) {
            $hidden = $this->partner(
                $name === 'Hidden category partner' ? $inactive : $active,
                Str::slug($name),
                0,
                $this->media(Str::slug($name).'.png')->id,
            );
            $status = match ($name) {
                'Draft partner' => ContentStatus::Draft,
                'Archived partner' => ContentStatus::Archived,
                default => ContentStatus::Published,
            };
            $hidden->forceFill([
                'status' => $status,
                'published_at' => $name === 'Future partner' ? now()->addDay() : now()->subDay(),
            ])->save();
            if ($name === 'Deleted partner') {
                $hidden->delete();
            }
        }

        $directory = (array) ($this->inertiaProps($this->get('/en/partners'))['directory'] ?? []);

        $this->assertSame(3, $directory['total'] ?? null);
        $this->assertTrue($directory['hasPartners'] ?? false);
        $this->assertSame('all', $directory['activeCategory'] ?? null);

        $partners = $this->flattenPublicPartners($directory);
        $this->assertCount(3, $partners);
        $urls = array_column(array_column($partners, 'logo'), 'url');
        $this->assertStringContainsString('public-logo.png', implode(' ', $urls));
        $this->assertStringNotContainsString('private-logo.png', implode(' ', $urls));
        foreach (['draft-partner.png', 'archived-partner.png', 'future-partner.png', 'hidden-category-partner.png', 'deleted-partner.png'] as $hiddenLogo) {
            $this->assertStringNotContainsString($hiddenLogo, implode(' ', $urls));
        }

        foreach ($partners as $partner) {
            $this->assertSame(['logo'], array_keys($partner));
            $this->assertSame(['url', 'alt', 'width', 'height'], array_keys($partner['logo']));
            $this->assertSame('Partner logo', $partner['logo']['alt']);
        }

        $serialized = json_encode($directory, JSON_THROW_ON_ERROR);
        foreach (['description', 'website', 'partnership_year', 'status', 'published_at', 'logo_media_id'] as $forbiddenKey) {
            $this->assertStringNotContainsString('"'.$forbiddenKey.'"', $serialized);
        }
    }

    public function test_public_directory_groups_logos_by_display_order_and_honours_other_filter_in_both_locales(): void
    {
        $active = $this->category('active-category', true, 1, 'Active category', 'فئة نشطة');
        $this->partner($active, 'later', 9, $this->media('later-logo.png')->id);
        $this->partner($active, 'earlier', 1, $this->media('earlier-logo.png')->id);
        $this->partner(null, 'other', 2, $this->media('other-logo.png')->id);

        $allProps = $this->inertiaProps($this->get('/ar/partners'));
        $all = (array) ($allProps['directory'] ?? []);
        $activeGroup = collect($all['groups'] ?? [])->firstWhere('slug', 'active-category');
        $this->assertIsArray($activeGroup);
        $activeUrls = array_column(array_column($activeGroup['partners'], 'logo'), 'url');
        $this->assertCount(2, $activeUrls);
        $this->assertStringContainsString('earlier-logo.png', (string) $activeUrls[0]);
        $this->assertStringContainsString('later-logo.png', (string) $activeUrls[1]);
        $this->assertSame('شعار الشريك', $activeGroup['partners'][0]['logo']['alt']);

        foreach (['/ar/partners?category=other', '/en/partners?category=other'] as $url) {
            $filtered = (array) ($this->inertiaProps($this->get($url))['directory'] ?? []);
            $this->assertSame('other', $filtered['activeCategory'] ?? null);
            $this->assertSame(['other'], array_column($filtered['groups'] ?? [], 'slug'));
            $this->assertStringContainsString('other-logo.png', (string) $filtered['groups'][0]['partners'][0]['logo']['url']);
        }

        $invalidProps = $this->inertiaProps($this->get('/ar/partners?category=does-not-exist'));
        $this->assertSame('all', ((array) ($invalidProps['directory'] ?? []))['activeCategory'] ?? null);

        $props = $this->inertiaProps($this->get('/en/partners'));
        $this->assertSame('Institutional Partners Directory', $props['meta']['title'] ?? null);
    }

    public function test_public_directory_tracks_the_cms_publication_workflow(): void
    {
        $editor = $this->bootstrapUser();
        $this->actingAs($editor)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'logo' => $this->logo('workflow-logo.png'),
        ]))->assertRedirect();

        $partner = DirectoryPartner::query()->firstOrFail();
        $this->assertSame(0, $this->publicDirectoryTotal());

        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'published'])->assertRedirect();
        $this->assertSame(1, $this->publicDirectoryTotal());
        $this->assertSame('workflow-logo.png', Media::query()->findOrFail($partner->logo_media_id)->original_name);
        $this->assertStringContainsString('.png', (string) $this->publicDirectoryPartners()[0]['logo']['url']);

        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'draft'])->assertRedirect();
        $this->assertSame(0, $this->publicDirectoryTotal());

        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'published'])->assertRedirect();
        $this->actingAs($editor)->post($this->cmsRoute('partners.status', $partner->id), ['status' => 'archived'])->assertRedirect();
        $this->assertSame(0, $this->publicDirectoryTotal());

        $this->actingAs($editor)->delete($this->cmsRoute('partners.destroy', $partner->id))->assertRedirect();
        $this->assertSoftDeleted('directory_partners', ['id' => $partner->id]);
    }

    public function test_publication_cannot_be_granted_through_a_create_or_update_payload(): void
    {
        $limited = $this->userWith(['directory_partners.create', 'directory_partners.update', 'media.upload']);
        $published = $this->partner(null, 'published', 1);

        $this->actingAs($limited)->post($this->cmsRoute('partners.store'), $this->partnerPayload([
            'status' => 'published',
            'logo' => $this->logo('publish-attempt.png'),
        ]))->assertForbidden();
        $this->assertSame(1, DirectoryPartner::query()->count());

        $draft = $this->partner(null, 'draft-bypass', 2);
        $draft->forceFill(['status' => ContentStatus::Draft, 'published_at' => null])->save();
        $this->actingAs($limited)->put($this->cmsRoute('partners.update', $draft->id), $this->partnerPayload([
            'status' => 'published',
        ]))->assertForbidden();
        $this->assertSame(ContentStatus::Draft->value, ContentStatus::valueOf($draft->fresh()->status));

        $this->actingAs($limited)->put($this->cmsRoute('partners.update', $published->id), $this->partnerPayload([
            'status' => 'draft',
        ]))->assertForbidden();
        $this->assertSame(ContentStatus::Published->value, ContentStatus::valueOf($published->fresh()->status));
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function partnerPayload(array $overrides = []): array
    {
        return array_merge([
            'directory_partner_category_id' => null,
            'status' => 'draft',
            'published_at' => null,
            'display_order' => 0,
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function categoryPayload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'generated-category',
            'is_active' => true,
            'display_order' => 0,
            'translations' => [
                'ar' => ['name' => 'فئة', 'description' => null],
                'en' => ['name' => 'Category', 'description' => null],
            ],
        ], $overrides);
    }

    private function category(
        string $slug,
        bool $active,
        int $order,
        string $englishName,
        string $arabicName,
    ): DirectoryPartnerCategory {
        $category = DirectoryPartnerCategory::factory()->create([
            'slug' => $slug,
            'is_active' => $active,
            'display_order' => $order,
        ]);

        DirectoryPartnerCategoryTranslation::query()->updateOrCreate(
            ['directory_partner_category_id' => $category->id, 'locale' => 'en'],
            ['name' => $englishName, 'description' => 'English category description'],
        );
        DirectoryPartnerCategoryTranslation::query()->updateOrCreate(
            ['directory_partner_category_id' => $category->id, 'locale' => 'ar'],
            ['name' => $arabicName, 'description' => 'وصف الفئة'],
        );

        return $category;
    }

    private function partner(
        ?DirectoryPartnerCategory $category,
        string $slugPrefix,
        int $order,
        ?int $logoMediaId = null,
    ): DirectoryPartner {
        return DirectoryPartner::factory()->create([
            'directory_partner_category_id' => $category?->id,
            'logo_media_id' => $logoMediaId ?? $this->media($slugPrefix.'-logo.png')->id,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'display_order' => $order,
        ]);
    }

    /** @return array<string, mixed> */
    private function inertiaProps(TestResponse $response): array
    {
        $html = (string) $response->getContent();
        $this->assertSame(
            1,
            preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $html, $matches),
            'Inertia page payload was not found in the HTML response.',
        );

        $page = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($page);

        return (array) ($page['props'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    private function flattenPublicPartners(array $directory): array
    {
        $partners = [];
        foreach (($directory['groups'] ?? []) as $group) {
            foreach (($group['partners'] ?? []) as $partner) {
                $partners[] = (array) $partner;
            }
        }

        return $partners;
    }

    private function publicDirectoryTotal(): int
    {
        return (int) (((array) ($this->inertiaProps($this->get('/en/partners'))['directory'] ?? []))['total'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    private function publicDirectoryPartners(): array
    {
        return $this->flattenPublicPartners((array) ($this->inertiaProps($this->get('/en/partners'))['directory'] ?? []));
    }

    private function media(string $name, bool $restricted = false): Media
    {
        return Media::query()->create([
            'uuid' => (string) Str::ulid(),
            'disk' => $restricted ? 'private' : 'public',
            'path' => 'partner-directory/'.$name,
            'type' => MediaType::Image->value,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => 1024,
            'width' => 320,
            'height' => 120,
            'checksum' => str_repeat('a', 64),
            'original_name' => $name,
            'is_restricted' => $restricted,
        ]);
    }

    private function logo(string $name): UploadedFile
    {
        $png = base64_decode(self::LOGO_PNG, true);
        $this->assertNotFalse($png);

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function cmsRoute(string $name, int|string|array|null $parameterOrQuery = null, array $query = []): string
    {
        $parameters = ['locale' => self::LOCALE];

        if (is_array($parameterOrQuery)) {
            $query = $parameterOrQuery + $query;
        } elseif ($parameterOrQuery !== null) {
            $parameters[match (true) {
                str_contains($name, 'categories') => 'category',
                default => 'partner',
            }] = $parameterOrQuery;
        }

        return route('cms.partner-directory.'.$name, $parameters + $query);
    }

    private function bootstrapUser(): User
    {
        return User::factory()->create([
            'name' => 'Partner Directory Editor',
            'email' => self::BOOTSTRAP_EMAIL,
            'password' => Hash::make('password'),
        ]);
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'partner-directory-'.($keys === [] ? 'none' : implode('-', $keys)).'-'.$user->id,
            'name' => 'Partner directory limited user',
        ]);

        foreach ($keys as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'website',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
