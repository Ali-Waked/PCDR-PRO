<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use Database\Seeders\CmsStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class HomepageFirstSwiperImageTest extends TestCase
{
    use RefreshDatabase;

    /** A valid 1x1 PNG generated without GD. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public', ['url' => 'http://localhost:8000/storage']);
        $this->seed(CmsStructureSeeder::class);
        app(HomepageService::class)->flush();
    }

    public function test_cms_media_selection_reaches_anonymous_public_homepage_without_manual_cache_clear(): void
    {
        $image = $this->image('selected-hero.png');

        // Warm the public homepage cache before the CMS write so the request
        // below can only see the new image if the save invalidates that cache.
        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Home')
                ->where('sections.0.key', 'hero'));

        $editor = $this->editor();

        $this->actingAs($editor)
            ->get($this->contentRoute('index', 'hero'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/ContentManagement/Section')
                ->where('section.key', 'hero')
                ->where('can.update', true)
                ->has('media'));

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($image, 1, 'slide-selected'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item = $this->section('hero')->items()->where('item_key', 'slide-selected')->firstOrFail();
        $this->assertSame($image->id, (int) $item->media_id);
        $this->assertTrue($item->isHeroSlide());
        $this->assertSame('Hero title', $item->t('title', 'en'));

        $this->actingAs($editor)
            ->get($this->contentRoute('index', 'hero'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('items.0.itemKey', 'slide-selected')
                ->where('items.0.mediaId', $image->id)
                ->where('items.0.mediaUrl', $image->url())
                ->where('items.0.isSlide', true));

        $this->app['auth']->forgetGuards();

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Home')
                ->where('sections.0.key', 'hero')
                ->where('sections.0.items.0.key', 'slide-selected')
                ->where('sections.0.items.0.slide', true)
                ->where('sections.0.items.0.title', 'Hero title')
                ->where('sections.0.items.0.media.id', $image->id)
                ->where('sections.0.items.0.media.url', $image->url())
                ->where('sections.0.items.0.media.alt', 'Hero alt'));

        $this->assertStringStartsWith('http://', $image->url());
    }

    public function test_saved_hero_slide_order_and_reordering_are_visible_on_the_public_homepage(): void
    {
        $first = $this->image('first-slide.png');
        $second = $this->image('second-slide.png');
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($first, 1, 'slide-first', [
                'translations' => $this->translations('First slide'),
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($second, 2, 'slide-second', [
                'translations' => $this->translations('Second slide'),
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame([$first->url(), $second->url()], $this->slideMediaUrls());

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('sections.0.items.0.media.url', $first->url())
                ->where('sections.0.items.1.media.url', $second->url()));

        $firstItem = $this->section('hero')->items()->where('item_key', 'slide-first')->firstOrFail();
        $secondItem = $this->section('hero')->items()->where('item_key', 'slide-second')->firstOrFail();

        $this->actingAs($editor)
            ->post($this->contentRoute('reorder', 'hero'), [
                'order' => [
                    ['id' => $secondItem->id, 'sort_order' => 1],
                    ['id' => $firstItem->id, 'sort_order' => 2],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame([$second->url(), $first->url()], $this->slideMediaUrls());

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('sections.0.items.0.media.url', $second->url())
                ->where('sections.0.items.1.media.url', $first->url()));
    }

    public function test_removing_a_hero_slide_hides_it_publicly_without_deleting_the_media_library_file(): void
    {
        $image = $this->image('removed-slide.png');
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($image, 1, 'slide-removed'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('sections.0.items.0.media.url', $image->url()));

        $item = $this->section('hero')->items()->where('item_key', 'slide-removed')->firstOrFail();

        $this->actingAs($editor)
            ->delete($this->contentRoute('destroy', 'hero', ['sectionItem' => $item->id]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull($item->fresh());
        $this->assertNotNull(Media::query()->find($image->id));
        Storage::disk('public')->assertExists($image->path);
        $this->assertSame([], $this->slideMediaUrls());

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Home')
                ->where('sections.0.key', 'hero')
                ->has('sections.0.items', 0));
    }

    public function test_hero_content_writes_require_permission_and_accept_only_public_images(): void
    {
        $user = User::factory()->create();
        $payload = $this->slidePayload($this->image('unauthorized.png'), 1, 'slide-unauthorized');

        $this->actingAs($user)
            ->get($this->contentRoute('index', 'hero'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post($this->contentRoute('store', 'hero'), $payload)
            ->assertForbidden();

        $editor = $this->editor();
        $restricted = $this->image('restricted.png', ['is_restricted' => true]);
        $document = $this->image('document.pdf', [
            'type' => MediaType::Document->value,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'original_name' => 'document.pdf',
        ]);

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload(null, 1, 'slide-missing-media', ['media_id' => 999999]))
            ->assertSessionHasErrors('media_id');

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($restricted, 1, 'slide-restricted'))
            ->assertSessionHasErrors('media_id');

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload($document, 1, 'slide-document'))
            ->assertSessionHasErrors('media_id');

        $this->assertSame(0, $this->section('hero')->items()->count());
    }

    public function test_a_hero_slide_without_media_stays_in_the_public_payload_without_inventing_an_image(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)
            ->post($this->contentRoute('store', 'hero'), $this->slidePayload(null, 1, 'slide-without-media'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get('/en')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Home')
                ->where('sections.0.items.0.key', 'slide-without-media')
                ->where('sections.0.items.0.slide', true)
                ->where('sections.0.items.0.media', null));
    }

    /** @param list<string> $permissions */
    private function editor(array $permissions = ['homepage.view', 'homepage.update']): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'first-swiper-'.Str::lower(Str::random(10)),
            'name' => 'First swiper tester',
        ]);

        foreach ($permissions as $permission) {
            $record = Permission::query()->firstOrCreate(
                ['key' => $permission],
                ['name' => $permission, 'module' => 'website'],
            );
            $role->permissions()->attach($record);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->id]);

        return $user;
    }

    /** @param array<string, mixed> $overrides */
    private function image(string $name, array $overrides = []): Media
    {
        $bytes = base64_decode(self::PNG_BASE64, true);
        $this->assertNotFalse($bytes);

        $path = 'media/cms/'.$name;
        Storage::disk('public')->put($path, $bytes, 'public');

        $media = Media::query()->create(array_merge([
            'uuid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => $path,
            'type' => MediaType::Image->value,
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => strlen((string) $bytes),
            'width' => 1,
            'height' => 1,
            'checksum' => hash('sha256', $name),
            'original_name' => $name,
            'is_restricted' => false,
        ], $overrides));

        foreach (config('website.locales', ['ar', 'en']) as $locale) {
            $media->translations()->create([
                'locale' => $locale,
                'alt_text' => 'Hero alt',
                'caption' => $name,
            ]);
        }

        return $media;
    }

    /** @return array<string, array<string, string>> */
    private function translations(string $title): array
    {
        return [
            'ar' => [
                'label' => 'شريحة',
                'title' => $title,
                'alt_text' => 'نص بديل',
                'body' => 'وصف البطل',
            ],
            'en' => [
                'label' => 'Slide',
                'title' => $title,
                'alt_text' => 'Hero alt',
                'body' => 'Hero body',
            ],
        ];
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function slidePayload(?Media $media, int $sortOrder, string $key, array $overrides = []): array
    {
        return array_merge([
            'item_key' => $key,
            'item_type' => 'inline',
            'is_published' => true,
            'sort_order' => $sortOrder,
            'media_id' => $media?->id,
            'motif_key' => 'm-sun',
            'translations' => $this->translations('Hero title'),
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function contentRoute(string $name, string $section, array $parameters = []): string
    {
        return route('cms.content.'.$name, array_merge([
            'locale' => 'en',
            'section' => $section,
        ], $parameters));
    }

    private function section(string $key): HomepageSection
    {
        return HomepageSection::query()->where('key', $key)->firstOrFail();
    }

    /** @return list<string> */
    private function slideMediaUrls(): array
    {
        $hero = collect(app(HomepageService::class)->sections('en'))->firstWhere('key', 'hero');

        return collect($hero['items'] ?? [])
            ->filter(static fn (array $item): bool => $item['slide'] === true)
            ->pluck('media.url')
            ->filter()
            ->values()
            ->all();
    }
}
