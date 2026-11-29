<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\HomepageSectionItemTranslation;
use App\Models\Media;
use App\Services\HomepageService;
use App\Services\PhotoGalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PhotoGalleryPublicIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_index_lists_only_published_albums_in_the_requested_locale(): void
    {
        $cover = $this->image('public-cover.png');
        $second = $this->image('public-second.png');
        $published = $this->album('community-field-report', 'published', $cover->id, [$cover->id, $second->id]);
        $this->album('unpublished-field-report', 'draft', $cover->id, [$cover->id]);

        $this->get(route('public.media.albums', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/Albums')
                ->where('meta.locale', 'en')
                ->where('pagination.total', 1)
                ->has('albums', 1)
                ->where('albums.0.id', $published->id)
                ->where('albums.0.slug', 'community-field-report')
                ->where('albums.0.title', 'Community field report')
                ->where('albums.0.description', 'Documentation of field and community activities.')
                ->where('albums.0.eventDate', '2026-05-12')
                ->where('albums.0.imageCount', 2)
                ->where('albums.0.cover.url', $cover->url()));

        $this->get(route('public.media.albums', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('albums.0.title', 'مسح ميداني للمجتمع')
                ->where('albums.0.url', '/ar/media/albums/community-field-report'));
    }

    public function test_public_detail_exposes_ordered_images_and_hides_drafts(): void
    {
        $cover = $this->image('detail-cover.png');
        $second = $this->image('detail-second.png');
        $album = $this->album('community-field-report', 'published', $cover->id, [$cover->id, $second->id]);
        $draft = $this->album('secret-field-report', 'draft', $cover->id, [$cover->id]);

        $this->get(route('public.album.show', ['locale' => 'en', 'album' => $album->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Album')
                ->where('album.slug', 'community-field-report')
                ->where('album.eventDate', '2026-05-12')
                ->has('album.images', 2)
                ->where('album.images.0.mediaId', $cover->id)
                ->where('album.images.0.media.url', $cover->url())
                ->where('album.images.1.mediaId', $second->id));

        $this->get(route('public.album.show', ['locale' => 'en', 'album' => $draft->slug]))
            ->assertNotFound();
    }

    public function test_homepage_gallery_uses_published_albums_respects_visibility_and_invalidates_cache(): void
    {
        $section = $this->albumsSection();
        $cover = $this->image('homepage-cover.png');
        $published = $this->album('published-album', 'published', $cover->id, [$cover->id]);
        $draft = $this->album('draft-album', 'draft', $cover->id, [$cover->id]);

        $homepage = app(HomepageService::class);
        $homepage->flush();

        $items = $this->sectionItems($homepage->sections('en'));
        $this->assertContains('published-album', $items);
        $this->assertNotContains('draft-album', $items);

        app(PhotoGalleryService::class)->updateStatus($draft, 'published');

        $items = $this->sectionItems(app(HomepageService::class)->sections('en'));
        $this->assertContains('draft-album', $items);

        $section->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();

        $this->assertNull(collect(app(HomepageService::class)->sections('en'))
            ->firstWhere('key', 'albums'));
        $this->assertSame('published', $published->fresh()->status);
    }

    public function test_legacy_gallery_album_route_still_resolves(): void
    {
        $this->albumsSection();
        $cover = $this->image('legacy-cover.png');
        $item = HomepageSectionItem::create([
            'homepage_section_id' => HomepageSection::query()->where('key', 'albums')->value('id'),
            'item_type' => 'inline',
            'item_key' => 'legacy-gallery-album',
            'media_id' => $cover->id,
            'event_date' => '2026-03-08',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        foreach (['ar' => 'ألبوم قديم', 'en' => 'Legacy gallery album'] as $locale => $title) {
            HomepageSectionItemTranslation::create([
                'homepage_section_item_id' => $item->id,
                'locale' => $locale,
                'title' => $title,
                'caption' => $title,
                'summary' => 'Legacy summary '.$locale,
            ]);
        }

        app(HomepageService::class)->flush();

        $this->get(route('public.album.show', ['locale' => 'en', 'album' => 'legacy-gallery-album']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Album')
                ->where('album.key', 'legacy-gallery-album')
                ->where('album.caption', 'Legacy gallery album'));
    }

    private function albumsSection(): HomepageSection
    {
        return HomepageSection::create([
            'key' => 'albums',
            'page_key' => 'home',
            'type' => 'albums',
            'status' => 'published',
            'published_at' => now(),
            'is_enabled' => true,
            'display_order' => 6,
        ]);
    }

    private function album(
        string $slug,
        string $status,
        int $coverId,
        array $imageIds,
    ): GalleryAlbum {
        $album = GalleryAlbum::factory()->create([
            'slug' => $slug,
            'status' => $status,
            'event_date' => '2026-05-12',
            'cover_media_id' => $coverId,
        ]);

        foreach (['ar' => 'مسح ميداني للمجتمع', 'en' => 'Community field report'] as $locale => $title) {
            $album->translations()->create([
                'locale' => $locale,
                'title' => $title,
                'short_description' => $locale === 'ar'
                    ? 'توثيق أنشطة الميدان والمجتمع.'
                    : 'Documentation of field and community activities.',
            ]);
        }

        foreach ($imageIds as $position => $mediaId) {
            $album->images()->create(['media_id' => $mediaId, 'position' => $position + 1]);
        }

        return $album;
    }

    private function image(string $name): Media
    {
        return Media::factory()->publicImage()->create(['original_name' => $name]);
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<string>
     */
    private function sectionItems(array $sections): array
    {
        $items = collect($sections)->firstWhere('key', 'albums')['items'] ?? [];

        return collect($items)->pluck('key')->values()->all();
    }
}
