<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MediaLibraryPublicIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_index_filters_by_category_and_format(): void
    {
        $educationPhoto = $this->album('education-photo', [
            'category' => 'education',
            'media_format' => 'photo',
            'display_order' => 10,
        ]);
        $educationInfographic = $this->album('education-infographic', [
            'category' => 'education',
            'media_format' => 'infographic',
            'display_order' => 20,
        ]);
        $healthPhoto = $this->album('health-photo', [
            'category' => 'health',
            'media_format' => 'photo',
            'display_order' => 30,
        ]);

        $this->get(route('public.media.albums', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Media/Albums')
                ->where('pagination.total', 3)
                ->has('albums', 3)
                ->where('albums.0.id', $educationPhoto->id)
                ->where('albums.1.id', $educationInfographic->id)
                ->where('albums.2.id', $healthPhoto->id));

        $this->get(route('public.media.albums', ['locale' => 'en', 'category' => 'education']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.category', 'education')
                ->where('pagination.total', 2)
                ->has('albums', 2)
                ->where('albums.0.categoryLabel', 'Education'));

        $this->get(route('public.media.albums', ['locale' => 'en', 'format' => 'infographic']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.format', 'infographic')
                ->where('pagination.total', 1)
                ->where('albums.0.id', $educationInfographic->id));

        $this->get(route('public.media.albums', [
            'locale' => 'en',
            'category' => 'education',
            'format' => 'infographic',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('pagination.total', 1)
                ->where('albums.0.id', $educationInfographic->id));

        $this->get(route('public.media.albums', ['locale' => 'en', 'category' => 'not-a-category']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.category', '')
                ->where('pagination.total', 3));
    }

    public function test_public_index_search_matches_translated_title(): void
    {
        $target = $this->album('water-and-sanitation', [
            'category' => 'infrastructure',
            'media_format' => 'photo',
            'titles' => ['ar' => 'المياه والنظافة العامة', 'en' => 'Water and sanitation'],
        ]);
        $this->album('education-classrooms', [
            'category' => 'education',
            'media_format' => 'photo',
            'titles' => ['ar' => 'بيئات تعلّم', 'en' => 'Learning spaces'],
        ]);

        $this->get(route('public.media.albums', ['locale' => 'en', 'q' => 'sanitation']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.search', 'sanitation')
                ->where('pagination.total', 1)
                ->where('albums.0.id', $target->id));
    }

    public function test_public_detail_exposes_category_format_and_demo_metadata(): void
    {
        $album = $this->album('community-support-infographic', [
            'category' => 'community_support',
            'media_format' => 'infographic',
            'is_demo' => true,
            'titles' => ['ar' => 'إنفوجرافيك توضيحي', 'en' => 'Illustrative infographic'],
        ]);

        $this->get(route('public.album.show', ['locale' => 'en', 'album' => $album->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Album')
                ->where('album.category', 'community_support')
                ->where('album.categoryLabel', 'Community support')
                ->where('album.format', 'infographic')
                ->where('album.formatLabel', 'Infographic')
                ->where('album.isDemo', true)
                ->has('album.images', 1));
    }

    public function test_public_index_hides_draft_albums(): void
    {
        $this->album('published-album', ['status' => 'published']);
        $this->album('draft-album', ['status' => 'draft']);

        $this->get(route('public.media.albums', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('pagination.total', 1)
                ->where('albums.0.slug', 'published-album'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function album(string $slug, array $overrides = []): GalleryAlbum
    {
        $titles = $overrides['titles'] ?? ['ar' => 'ألبوم توضيحي', 'en' => 'Illustrative album'];
        unset($overrides['titles']);

        $cover = Media::factory()->publicImage()->create(['original_name' => $slug.'.jpg']);

        $album = GalleryAlbum::factory()->create([
            'slug' => $slug,
            'status' => 'published',
            'event_date' => '2026-10-05',
            'cover_media_id' => $cover->id,
            'category' => 'community_support',
            'media_format' => 'photo',
            'display_order' => 0,
            'is_demo' => false,
            ...$overrides,
        ]);

        $album->translations()->create([
            'locale' => 'ar',
            'title' => $titles['ar'],
            'short_description' => 'وصف توضيحي للمكتبة الإعلامية.',
        ]);
        $album->translations()->create([
            'locale' => 'en',
            'title' => $titles['en'],
            'short_description' => 'Illustrative media library description.',
        ]);

        $album->images()->create(['media_id' => $cover->id, 'position' => 1]);

        return $album;
    }
}
