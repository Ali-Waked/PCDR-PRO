<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PhotoGalleryManagementTest extends TestCase
{
    use RefreshDatabase;

    private const BOOTSTRAP_EMAIL = 'gallery-admin@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config()->set('cms.bootstrap.email', self::BOOTSTRAP_EMAIL);
        config()->set('cms.local_auth_enabled', true);
    }

    public function test_gallery_management_requires_cms_view_permission(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'outsider@example.test']))
            ->get(route('cms.gallery.index', ['locale' => 'en']))
            ->assertForbidden();
    }

    public function test_authorized_editor_can_create_update_publish_and_delete_albums_without_touching_media(): void
    {
        $this->loginAsBootstrap();

        $first = $this->image('first-field-photo.png');
        $second = $this->image('second-field-photo.png');
        $third = $this->image('third-field-photo.png');

        $this->post(route('cms.gallery.store', ['locale' => 'en']), $this->payload(
            images: [$first->id, $second->id],
            cover: $first->id,
        ))->assertRedirect();

        $album = GalleryAlbum::query()->where('slug', 'community-field-report')->firstOrFail();

        $this->assertSame('draft', $album->status);
        $this->assertSame('2026-05-12', $album->event_date?->toDateString());
        $this->assertSame($first->id, (int) $album->cover_media_id);
        $this->assertSame(
            ['مسح ميداني للمجتمع', 'Community field report'],
            [$album->t('title', 'ar'), $album->t('title', 'en')],
        );
        $this->assertSame([1, 2], $album->images()->pluck('position')->all());
        $this->assertSame([$first->id, $second->id], $album->images()->pluck('media_id')->all());

        $this->put(route('cms.gallery.update', ['locale' => 'en', 'album' => $album]), $this->payload(
            images: [$third->id, $second->id],
            cover: $second->id,
            status: 'published',
            englishTitle: 'Community field report updated',
        ))->assertRedirect();

        $album->refresh();
        $this->assertSame('published', $album->status);
        $this->assertSame($second->id, (int) $album->cover_media_id);
        $this->assertSame([$third->id, $second->id], $album->images()->pluck('media_id')->all());
        $this->assertSame([1, 2], $album->images()->pluck('position')->all());
        $this->assertDatabaseHas('media', ['id' => $first->id]);

        $this->patch(route('cms.gallery.status', ['locale' => 'en', 'album' => $album]), ['status' => 'draft'])
            ->assertRedirect();
        $this->assertSame('draft', $album->fresh()->status);

        $this->delete(route('cms.gallery.destroy', ['locale' => 'en', 'album' => $album]))
            ->assertRedirect();

        $this->assertDatabaseMissing('gallery_albums', ['id' => $album->id]);
        $this->assertDatabaseMissing('gallery_album_images', ['album_id' => $album->id]);
        $this->assertDatabaseHas('media', ['id' => $second->id]);
        $this->assertDatabaseHas('media', ['id' => $third->id]);
    }

    public function test_admin_index_supports_search_and_pagination(): void
    {
        $this->loginAsBootstrap();

        for ($index = 1; $index <= 13; $index++) {
            $cover = $this->image('cover-'.$index.'.png');
            $album = GalleryAlbum::factory()->create([
                'slug' => 'field-visit-'.$index,
                'event_date' => sprintf('2026-04-%02d', $index),
                'cover_media_id' => $cover->id,
                'status' => 'published',
            ]);

            foreach (['ar' => 'زيارة ميدانية '.$index, 'en' => 'Field visit '.$index] as $locale => $title) {
                $album->translations()->create([
                    'locale' => $locale,
                    'title' => $title,
                    'short_description' => 'Album description '.$index,
                ]);
            }

            $album->images()->create(['media_id' => $cover->id, 'position' => 1]);
        }

        $route = route('cms.gallery.index', ['locale' => 'en', 'q' => 'Field visit']);

        $this->get($route)->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Cms/Gallery/Index')
            ->where('filters.search', 'Field visit')
            ->where('pagination.total', 13)
            ->has('albums', 12)
            ->where('albums.0.translations.en.short_description', 'Album description 13'));

        $this->get($route.'&page=2')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('pagination.currentPage', 2)
            ->has('albums', 1));
    }

    public function test_store_validates_bilingual_copy_status_dates_images_and_cover(): void
    {
        $this->loginAsBootstrap();

        $first = $this->image('valid-one.png');
        $second = $this->image('valid-two.png');
        $document = Media::factory()->create();
        $restricted = Media::factory()->create([
            'disk' => 'public',
            'path' => 'media/restricted.png',
            'type' => 'image',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'is_restricted' => true,
        ]);
        $route = route('cms.gallery.store', ['locale' => 'en']);

        $this->post($route, [...$this->payload([$first->id], $first->id), 'status' => 'archived'])
            ->assertSessionHasErrors(['status']);

        $this->post($route, [...$this->payload([$first->id], $first->id), 'event_date' => 'not-a-date'])
            ->assertSessionHasErrors(['event_date']);

        $this->post($route, $this->payload([$first->id, $first->id], $first->id))
            ->assertSessionHasErrors(['images.1']);

        $this->post($route, $this->payload([$first->id], $second->id))
            ->assertSessionHasErrors(['cover_media_id']);

        $this->post($route, $this->payload([$document->id], $document->id))
            ->assertSessionHasErrors(['images']);

        $this->post($route, $this->payload([$restricted->id], $restricted->id))
            ->assertSessionHasErrors(['images']);

        $incomplete = $this->payload([$first->id], $first->id);
        unset($incomplete['translations']['ar']['title']);
        $this->post($route, $incomplete)->assertSessionHasErrors(['translations.ar.title']);

        $this->assertSame(0, GalleryAlbum::query()->count());
    }

    public function test_media_picker_is_server_side_filtered_for_gallery_albums(): void
    {
        $this->loginAsBootstrap();

        $attached = $this->image('attached.png');
        $available = $this->image('available.png');
        $document = Media::factory()->create();

        $album = GalleryAlbum::factory()->create(['cover_media_id' => $attached->id]);
        $album->images()->create(['media_id' => $attached->id, 'position' => 1]);

        $base = ['locale' => 'en', 'gallery_album_id' => $album->id];

        $this->get(route('cms.media.picker', [...$base, 'album_filter' => 'attached']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attached->id)
            ->assertJsonPath('meta.galleryAlbumId', $album->id);

        $this->get(route('cms.media.picker', [...$base, 'album_filter' => 'available']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->id);

        $response = $this->get(route('cms.media.picker', [...$base, 'type' => 'document']))
            ->assertOk()
            ->assertJsonPath('meta.type', 'image');

        $visibleIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertNotContains($document->id, $visibleIds);
        $this->assertDatabaseHas('media', ['id' => $document->id]);
    }

    public function test_media_picker_requires_media_view_permission(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'outsider@example.test']))
            ->get(route('cms.media.picker', ['locale' => 'en']))
            ->assertForbidden();
    }

    private function loginAsBootstrap(): User
    {
        $user = User::factory()->create(['email' => self::BOOTSTRAP_EMAIL]);
        $this->actingAs($user);

        return $user;
    }

    private function image(string $name): Media
    {
        return Media::factory()->publicImage()->create(['original_name' => $name]);
    }

    /**
     * @param  list<int>  $images
     * @return array<string, mixed>
     */
    private function payload(
        array $images,
        int $cover,
        string $status = 'draft',
        string $englishTitle = 'Community field report',
    ): array {
        return [
            'translations' => [
                'ar' => [
                    'title' => 'مسح ميداني للمجتمع',
                    'short_description' => 'توثيق أنشطة الميدان والمجتمع.',
                ],
                'en' => [
                    'title' => $englishTitle,
                    'short_description' => 'Documentation of field and community activities.',
                ],
            ],
            'event_date' => '2026-05-12',
            'status' => $status,
            'images' => $images,
            'cover_media_id' => $cover,
        ];
    }
}
