<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MediaType;
use App\Enums\ProjectStatus;
use App\Models\Article;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Project;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\SuccessStory;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
use App\Services\PublicContentService;
use App\Services\WebsiteStructureService;
use App\Support\MediaUrl;
use App\Support\ReadingTime;
use App\Support\RichText;
use Database\Seeders\CmsStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CmsContentArchitectureRefactorTest extends TestCase
{
    use RefreshDatabase;

    /** A valid 1x1 PNG generated without GD. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CmsStructureSeeder::class);
        app(HomepageService::class)->flush();
    }

    public function test_homepage_settings_exposes_only_hero_and_impact_controls(): void
    {
        $editor = $this->editor(['website_structure.view', 'website_structure.update']);

        $this->actingAs($editor)
            ->get(route('cms.homepage-settings.index', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/HomepageSettings/Index')
                ->where('sections.0.key', 'hero')
                ->where('sections.1.key', 'impact')
                ->has('sections', 2)
                ->where('can.update', true));

        $this->actingAs($editor)
            ->patch(route('cms.content-management.sections.toggle', [
                'locale' => 'en',
                'homepageSection' => 'hero',
            ]), ['enabled' => false])
            ->assertRedirect();

        $this->actingAs($editor)
            ->patch(route('cms.content-management.sections.toggle', [
                'locale' => 'en',
                'homepageSection' => 'impact',
            ]), ['enabled' => false])
            ->assertRedirect();

        $this->assertFalse($this->section('hero')->fresh()->is_enabled);
        $this->assertFalse($this->section('impact')->fresh()->is_enabled);
        $this->assertTrue($this->section('news')->fresh()->is_enabled);
        $this->assertTrue($this->section('programs')->fresh()->is_enabled);

        $this->actingAs(User::factory()->create())
            ->get(route('cms.homepage-settings.index', ['locale' => 'en']))
            ->assertForbidden();
    }

    public function test_media_picker_is_server_side_paginated_and_excludes_restricted_files(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['media.view']);
        $publicImages = collect([
            $this->publicImage('first.png'),
            $this->publicImage('second.png'),
            $this->publicImage('third.png'),
        ]);
        $restricted = $this->publicImage('restricted.png', true);

        $this->actingAs($editor)
            ->getJson(route('cms.media.picker', ['locale' => 'en']).'?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonMissing(['id' => $restricted->id]);

        $this->assertEqualsCanonicalizing(
            $publicImages->pluck('id')->all(),
            $this->actingAs($editor)
                ->getJson(route('cms.media.picker', ['locale' => 'en']).'?per_page=12')
                ->json('data.*.id'),
        );

        $this->actingAs($editor)
            ->getJson(route('cms.media.picker', ['locale' => 'en']).'?per_page=25')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->actingAs(User::factory()->create())
            ->getJson(route('cms.media.picker', ['locale' => 'en']))
            ->assertForbidden();
    }

    public function test_rich_text_video_endpoint_only_returns_server_generated_allowlisted_embeds(): void
    {
        $editor = $this->editor(['homepage.update']);
        $endpoint = route('cms.rich-text.video', ['locale' => 'en']);

        $response = $this->actingAs($editor)
            ->postJson($endpoint, ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
            ->assertOk()
            ->assertJsonPath('provider', 'youtube')
            ->assertJsonPath('embedUrl', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

        $html = (string) $response->json('html');
        $this->assertStringContainsString('<iframe', $html);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);

        $this->actingAs($editor)
            ->postJson($endpoint, ['url' => 'https://example.test/video'])
            ->assertUnprocessable();

        $this->actingAs(User::factory()->create())
            ->postJson($endpoint, ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
            ->assertForbidden();

        $clean = RichText::clean(
            '<iframe src="https://example.test">blocked</iframe>'
            .'<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe>'
            .'<script>alert(1)</script>',
        );

        $this->assertStringNotContainsString('example.test', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $clean);
    }

    public function test_public_content_derives_reading_time_and_signs_private_media_urls(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['homepage.view', 'homepage.update']);
        $image = $this->publicImage('reading.png');
        $hero = $this->section('hero');

        $hero->items()->create([
            'item_type' => 'inline',
            'item_key' => 'slide-reading',
            'media_id' => $image->id,
            'is_published' => true,
            'sort_order' => 1,
        ])->translations()->create([
            'locale' => 'en',
            'title' => 'Reading time is derived',
            'body' => str_repeat('word ', 440),
        ]);

        app(HomepageService::class)->flush();

        $section = app(HomepageService::class)->section('hero', 'en');
        $item = collect($section['items'] ?? [])->first(
            static fn (array $record): bool => ($record['key'] ?? '') === 'slide-reading',
        );

        $this->assertIsArray($item);
        $this->assertSame(ReadingTime::minutes(str_repeat('word ', 440), 'en'), $item['readingTime']);
        $this->assertSame(2, $item['readingTime']);

        $this->actingAs($editor)
            ->get(route('cms.content.index', ['locale' => 'en', 'section' => 'hero']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/ContentManagement/Section')
                ->where('section.recordLimit', 24));

        $private = Media::query()->create([
            'uuid' => (string) Str::ulid(),
            'disk' => 'private',
            'path' => 'private/example.png',
            'type' => 'image',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => 1,
            'width' => 1,
            'height' => 1,
            'checksum' => hash('sha256', 'private'),
            'original_name' => 'private.png',
            'is_restricted' => false,
        ]);

        $url = MediaUrl::for($private, 'en');
        $this->assertStringContainsString('/en/media/', $url);
        $this->assertStringContainsString('/download', $url);
        $this->assertStringContainsString('signature=', $url);
    }

    public function test_hero_slides_are_not_capped_at_four_records(): void
    {
        Storage::fake('public');

        $hero = $this->section('hero');
        foreach (range(1, 8) as $number) {
            $hero->items()->create([
                'item_type' => 'inline',
                'item_key' => 'slide-'.$number,
                'media_id' => $this->publicImage('slide-'.$number.'.png')->id,
                'is_published' => true,
                'sort_order' => $number,
            ]);
        }

        foreach (['primary', 'secondary'] as $key) {
            $hero->items()->create([
                'item_type' => 'inline',
                'item_key' => $key,
                'is_published' => true,
                'sort_order' => 20,
            ]);
        }

        app(HomepageService::class)->flush();

        $section = app(HomepageService::class)->section('hero', 'en');
        $slides = collect($section['items'] ?? [])->filter(
            static fn (array $item): bool => $item['slide'] === true,
        );

        $this->assertCount(8, $slides);

        $this->get('/en')->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->component('Public/Home')
            ->where('sections.0.key', 'hero'));
    }

    public function test_albums_link_existing_media_and_detaching_images_never_deletes_media(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['homepage.view', 'homepage.update']);
        $cover = $this->publicImage('cover.png');
        $first = $this->publicImage('first-image.png');
        $second = $this->publicImage('second-image.png');

        $this->actingAs($editor)
            ->post(route('cms.content.store', ['locale' => 'en', 'section' => 'albums']), [
                'item_type' => 'inline',
                'media_id' => $cover->id,
                'is_published' => true,
                'sort_order' => 1,
                'translations' => [
                    'en' => ['title' => 'Field album', 'caption' => 'Field visit photos'],
                ],
            ])
            ->assertRedirect();

        $album = $this->section('albums')->items()->where('media_id', $cover->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^album-[a-z0-9]+$/', (string) $album->item_key);

        $this->actingAs($editor)
            ->post(route('cms.content.album.images', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $album,
            ]), ['media_ids' => [$first->id, $second->id]])
            ->assertRedirect();

        $this->assertSame(2, $album->children()->count());

        $child = $album->children()->firstOrFail();
        $this->actingAs($editor)
            ->delete(route('cms.content.destroy', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $child,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('media', ['id' => $child->media_id]);
        $this->assertSame(1, $album->children()->count());

        $this->get('/en/media/albums/'.$album->item_key)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Album')
                ->where('album.key', $album->item_key)
                ->where('album.url', '/en/media/albums/'.$album->item_key)
                ->has('album.images', 1));
    }

    public function test_homepage_program_axes_use_authoritative_program_records_when_linked(): void
    {
        $pillar = StrategicPillar::query()->create([
            'status' => 'published',
            'published_at' => now(),
            'display_order' => 1,
        ]);
        $pillar->translations()->create([
            'locale' => 'en',
            'title' => 'Strategic goal one',
            'slug' => 'strategic-goal-one',
        ]);

        $program = Program::query()->create([
            'strategic_pillar_id' => $pillar->id,
            'status' => 'published',
            'published_at' => now(),
            'display_order' => 1,
        ]);
        $program->translations()->create([
            'locale' => 'en',
            'slug' => 'authoritative-program',
            'title' => 'Authoritative programme title',
            'summary' => 'Published programme summary from the CMS.',
        ]);

        $programs = $this->section('programs');
        $programs->items()->create([
            'item_type' => 'inline',
            'item_key' => 'axis-stale',
            'is_published' => true,
            'sort_order' => 1,
        ])->translations()->create([
            'locale' => 'en',
            'title' => 'Stale inline axis',
        ]);

        $this->section('interventions')->items()->create([
            'item_type' => 'program',
            'item_id' => $program->id,
            'is_published' => true,
            'sort_order' => 2,
        ]);

        app(HomepageService::class)->flush();

        $section = collect(app(HomepageService::class)->sections('en'))
            ->first(static fn (array $record): bool => ($record['key'] ?? '') === 'programs');
        $records = collect(is_array($section['items'] ?? null) ? $section['items'] : []);

        $this->assertTrue($records->contains(
            static fn (array $item): bool => ($item['type'] ?? '') === 'program'
                && ($item['title'] ?? '') === 'Authoritative programme title',
        ));
        $this->assertSame(
            'Published programme summary from the CMS.',
            $records->firstWhere('type', 'program')['body'] ?? null,
        );
    }

    public function test_stories_share_editorial_fields_and_keep_stable_media_markers(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['homepage.view', 'homepage.update']);
        $cover = $this->publicImage('story-cover.png');
        $body = '<p>'.str_repeat('story ', 440).'</p>'
            .'<p><img src="'.MediaUrl::for($cover, 'en').'" data-media-id="'.$cover->id.'" alt="Field work"></p>'
            .'<script>alert(1)</script>';

        $this->actingAs($editor)
            ->post(route('cms.success-stories.store', ['locale' => 'en']), [
                'status' => 'published',
                'cover_media_id' => $cover->id,
                'is_featured' => true,
                'translations' => [
                    'ar' => [
                        'title' => 'تعافٍ بقيادة المجتمع',
                        'short_description' => 'كيف أعادت الفرق المحلية الخدمات.',
                        'content' => '<p>نص عربي</p>',
                    ],
                    'en' => [
                        'slug' => 'community-led-recovery',
                        'title' => 'A community-led recovery',
                        'short_description' => 'How local teams rebuilt essential services.',
                        'content' => $body,
                    ],
                ],
            ])
            ->assertRedirect();

        $story = SuccessStory::query()->firstOrFail();
        $storedBody = (string) $story->t('content', 'en');

        $this->assertTrue($story->is_featured);
        $this->assertSame($cover->id, $story->cover_media_id);
        $this->assertStringContainsString('src="media-id:'.$cover->id.'"', $storedBody);
        $this->assertStringContainsString('data-media-id="'.$cover->id.'"', $storedBody);
        $this->assertStringNotContainsString('<script', $storedBody);

        $rendered = RichText::render($storedBody, 'en');
        $this->assertStringNotContainsString('media-id:', $rendered);
        $this->assertStringContainsString('/storage/tests/story-cover.png', $rendered);

        $public = $this->findItem(
            app(HomepageService::class)->sections('en'),
            'A community-led recovery',
        );

        $this->assertIsArray($public);
        $this->assertSame('success_story', $public['type']);
        $this->assertSame('How local teams rebuilt essential services.', $public['shortDescription']);
        $this->assertSame(2, $public['readingTime']);
        $this->assertSame($cover->id, $public['media']['id']);
        $this->assertNull($public['strategicGoal']);
        $this->assertStringContainsString('/en/success-stories/community-led-recovery', (string) $public['url']);

        $this->actingAs($editor)
            ->put(route('cms.success-stories.update', [
                'locale' => 'en',
                'content' => $story->getKey(),
            ]), [
                'status' => 'published',
                'cover_media_id' => $cover->id,
                'is_featured' => true,
                'translations' => [
                    'ar' => [
                        'title' => 'تعافٍ بقيادة المجتمع',
                        'short_description' => 'كيف أعادت الفرق المحلية الخدمات.',
                        'content' => '<p>نص عربي</p>',
                    ],
                    'en' => [
                        'slug' => 'community-led-recovery',
                        'title' => 'A revised community recovery',
                        'short_description' => 'A revised account of the same work.',
                        'content' => '<p>'.str_repeat('revised ', 220).'</p>',
                    ],
                ],
            ])
            ->assertRedirect();

        $revisedBody = (string) $story->fresh()->t('content', 'en');
        $this->assertStringNotContainsString('<img', $revisedBody);

        $revised = $this->findItem(
            app(HomepageService::class)->sections('en'),
            'A revised community recovery',
        );
        $this->assertIsArray($revised);
        $this->assertSame(1, $revised['readingTime']);
        $this->assertSame('A revised account of the same work.', $revised['shortDescription']);
    }

    public function test_news_and_projects_are_hydrated_from_authoritative_modules_and_invalidate_cache(): void
    {
        $editor = $this->editor([
            'news.view', 'news.update', 'news.publish',
            'projects.view', 'programs.view', 'programs.publish',
        ]);
        $article = $this->article('Authoritative news headline');
        $project = $this->project('Authoritative project headline');

        $before = app(HomepageService::class)->sections('en');
        $this->assertNull($this->findItem($before, 'Authoritative news headline'));
        $this->assertNull($this->findItem($before, 'Authoritative project headline'));

        $this->actingAs($editor)
            ->post(route('cms.news.status', ['locale' => 'en', 'content' => $article]), ['status' => 'published'])
            ->assertRedirect();
        $this->actingAs($editor)
            ->post(route('cms.projects.status', ['locale' => 'en', 'content' => $project]), ['status' => 'published'])
            ->assertRedirect();

        $after = app(HomepageService::class)->sections('en');
        $news = $this->findItem($after, 'Authoritative news headline');
        $publishedProject = $this->findItem($after, 'Authoritative project headline');

        $this->assertIsArray($news);
        $this->assertSame('article', $news['type']);
        $this->assertSame('Authoritative news summary.', $news['shortDescription']);
        $this->assertSame(2, $news['readingTime']);
        $this->assertNotNull($news['publishedAt']);

        $this->assertIsArray($publishedProject);
        $this->assertSame('project', $publishedProject['type']);
        $this->assertSame('Authoritative project summary.', $publishedProject['shortDescription']);
        $this->assertNotNull($publishedProject['publishedAt']);
    }

    public function test_authoritative_sections_point_to_their_own_cms_modules(): void
    {
        $sections = collect(app(WebsiteStructureService::class)->structure('en')['sections'])
            ->keyBy(static fn (array $section): string => (string) $section['key']);

        $this->assertSame(
            route('cms.content.index', ['locale' => 'en', 'section' => 'hero']),
            $sections['hero']['manageUrl'],
        );
        $this->assertSame(
            route('cms.content.index', ['locale' => 'en', 'section' => 'impact']),
            $sections['impact']['manageUrl'],
        );
        $this->assertSame(route('cms.news.index', ['locale' => 'en']), $sections['news']['manageUrl']);
        $this->assertSame(route('cms.projects.index', ['locale' => 'en']), $sections['latest_projects']['manageUrl']);
        $this->assertSame(route('cms.pillars.index', ['locale' => 'en']), $sections['program_areas']['manageUrl']);
        $this->assertSame(route('cms.programs.index', ['locale' => 'en']), $sections['interventions']['manageUrl']);
        $this->assertSame(
            route('cms.success-stories.index', ['locale' => 'en']),
            $sections['stories']['manageUrl'],
        );
        $this->assertSame(
            route('cms.editorial.index', ['locale' => 'en', 'section' => 'albums']),
            $sections['albums']['manageUrl'],
        );
    }

    public function test_strategic_goals_and_programs_use_authoritative_records_and_invalidate_caches(): void
    {
        $editor = $this->editor(['pillars.view', 'pillars.unpublish', 'programs.view']);
        $goal = $this->strategicGoal('Food security goal');
        $program = Program::query()->create([
            'strategic_pillar_id' => $goal->id,
            'status' => 'published',
            'published_at' => now(),
            'display_order' => 2,
        ]);
        $program->translations()->create([
            'locale' => 'en',
            'slug' => 'food-security-program',
            'title' => 'Food security programme',
            'summary' => 'A published programme summary.',
        ]);

        $before = app(HomepageService::class)->sections('en');
        $programItems = collect($this->sectionItems($before, 'programs'));
        $this->assertNotNull($programItems->firstWhere('title', 'Food security programme'));
        $this->assertNotNull($programItems->firstWhere('title', 'Food security goal'));
        $this->assertContains(
            'Food security goal',
            array_column(app(PublicContentService::class)->aboutObjectives('en')['goals'], 'title'),
        );

        $this->actingAs($editor)
            ->post(route('cms.pillars.status', ['locale' => 'en', 'content' => $goal]), ['status' => 'draft'])
            ->assertRedirect();

        $after = app(HomepageService::class)->sections('en');
        $programItems = collect($this->sectionItems($after, 'programs'));
        $this->assertNull($programItems->firstWhere('title', 'Food security goal'));
        $this->assertNotNull($programItems->firstWhere('title', 'Food security programme'));
        $this->assertNotContains(
            'Food security goal',
            array_column(app(PublicContentService::class)->aboutObjectives('en')['goals'], 'title'),
        );
    }

    public function test_gallery_editorial_operations_reorder_publish_unpublish_delete_and_preserve_media(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['homepage.view', 'homepage.update']);
        $cover = $this->publicImage('album-cover.png');
        $first = $this->publicImage('album-one.png');
        $second = $this->publicImage('album-two.png');

        $this->actingAs($editor)
            ->post(route('cms.editorial.store', ['locale' => 'en', 'section' => 'albums']), [
                'item_type' => 'inline',
                'media_id' => $cover->id,
                'event_date' => '2026-11-29',
                'album_status' => 'ongoing',
                'is_published' => true,
                'sort_order' => 1,
                'translations' => [
                    'en' => [
                        'title' => 'Field visit album',
                        'summary' => 'Photos from the field visit.',
                    ],
                ],
            ])
            ->assertRedirect();

        $album = $this->section('albums')->items()->whereNull('parent_item_id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^album-[a-z0-9]+$/', (string) $album->item_key);
        $this->assertSame('2026-11-29', $album->event_date?->toDateString());
        $this->assertSame('ongoing', $album->album_status);

        $this->actingAs($editor)
            ->post(route('cms.editorial.album.images', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $album,
            ]), ['media_ids' => [$first->id, $second->id]])
            ->assertRedirect();

        $images = $album->children()->orderBy('sort_order')->get();
        $this->assertCount(2, $images);

        $this->actingAs($editor)
            ->post(route('cms.editorial.reorder', ['locale' => 'en', 'section' => 'albums']), [
                'order' => [
                    ['id' => $images[0]->id, 'sort_order' => 2],
                    ['id' => $images[1]->id, 'sort_order' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, $images[0]->fresh()->sort_order);
        $this->assertSame(1, $images[1]->fresh()->sort_order);

        $this->actingAs($editor)
            ->patch(route('cms.editorial.toggle', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $images[0],
            ]), ['enabled' => false])
            ->assertRedirect();

        $publicAlbum = collect(app(HomepageService::class)->visibleSection('albums', 'en')['items'])
            ->firstWhere('key', $album->item_key);
        $this->assertIsArray($publicAlbum);
        $this->assertSame('2026-11-29', $publicAlbum['eventDate']);
        $this->assertSame('ongoing', $publicAlbum['albumStatus']);
        $this->assertSame('Photos from the field visit.', $publicAlbum['shortDescription']);
        $this->assertCount(1, $publicAlbum['images']);
        $this->assertSame($images[1]->id, $publicAlbum['images'][0]['id']);

        $this->actingAs($editor)
            ->patch(route('cms.editorial.toggle', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $album,
            ]), ['enabled' => false])
            ->assertRedirect();

        $this->assertNull(collect(app(HomepageService::class)->visibleSection('albums', 'en')['items'])
            ->firstWhere('key', $album->item_key));

        $this->actingAs($editor)
            ->delete(route('cms.editorial.destroy', [
                'locale' => 'en',
                'section' => 'albums',
                'sectionItem' => $album,
            ]))
            ->assertRedirect();

        $this->assertSame(0, $album->children()->count());
        $this->assertDatabaseHas('media', ['id' => $cover->id]);
        $this->assertDatabaseHas('media', ['id' => $first->id]);
        $this->assertDatabaseHas('media', ['id' => $second->id]);
    }

    public function test_media_picker_search_sort_type_and_album_filters_are_server_side(): void
    {
        Storage::fake('public');

        $editor = $this->editor(['media.view', 'homepage.view', 'homepage.update']);
        $alpha = $this->publicImage('alpha.png');
        $beta = $this->publicImage('beta.png');
        $gamma = $this->publicImage('gamma.png');
        $restricted = $this->publicImage('restricted.png', true);
        $alpha->translations()->create([
            'locale' => 'en',
            'caption' => 'Alpha caption',
            'alt_text' => 'Alpha alt text',
        ]);

        $document = Media::query()->create([
            'uuid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => 'tests/policy.pdf',
            'type' => MediaType::Document->value,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 1,
            'checksum' => hash('sha256', 'policy.pdf'),
            'original_name' => 'policy.pdf',
            'is_restricted' => false,
        ]);

        $album = $this->section('albums')->items()->create([
            'item_type' => 'inline',
            'item_key' => 'album-picker',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $this->section('albums')->items()->create([
            'item_type' => 'inline',
            'media_id' => $alpha->id,
            'parent_item_id' => $album->id,
            'item_key' => 'image-picker',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $picker = route('cms.media.picker', ['locale' => 'en']);

        $this->actingAs($editor)
            ->getJson($picker.'?q=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alpha->id);

        $this->actingAs($editor)
            ->getJson($picker.'?sort=oldest')
            ->assertOk()
            ->assertJsonPath('data.0.id', $alpha->id)
            ->assertJsonMissing(['id' => $restricted->id]);

        $this->actingAs($editor)
            ->getJson($picker.'?sort=name')
            ->assertOk()
            ->assertJsonPath('data.0.fileName', 'alpha.png');

        $this->actingAs($editor)
            ->getJson($picker.'?type=document')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $document->id);

        $this->actingAs($editor)
            ->getJson($picker.'?album_id='.$album->id.'&album_filter=attached')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $alpha->id);

        $available = $this->actingAs($editor)
            ->getJson($picker.'?album_id='.$album->id.'&album_filter=available')
            ->assertOk()
            ->json('data.*.id');
        $this->assertEqualsCanonicalizing([$beta->id, $gamma->id, $document->id], $available);
    }

    public function test_public_homepage_api_emits_the_derived_field_contract(): void
    {
        Storage::fake('public');

        $goal = $this->strategicGoal('Climate goal');
        $cover = $this->publicImage('api-cover.png');
        $article = $this->article('API news item', 'published', $goal);
        $story = SuccessStory::factory()->published()->create([
            'cover_media_id' => $cover->id,
            'is_featured' => true,
            'display_order' => 1,
        ]);
        $story->translations()->create([
            'locale' => 'en',
            'slug' => 'api-story-item',
            'title' => 'API story item',
            'short_description' => 'API story summary.',
            'content' => '<p>'.str_repeat('story ', 220).'</p>',
        ]);
        $album = $this->section('albums')->items()->create([
            'item_type' => 'inline',
            'media_id' => $cover->id,
            'event_date' => '2026-11-29',
            'album_status' => 'completed',
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $album->translations()->create([
            'locale' => 'en',
            'title' => 'API album item',
            'summary' => 'API album summary.',
        ]);

        app(HomepageService::class)->flush();

        $items = collect($this->getJson(route('api.public.homepage', ['locale' => 'en']))
            ->assertOk()
            ->json('data.sections'))
            ->flatMap(static fn (array $section): array => $section['items'] ?? [])
            ->values();

        $news = $items->firstWhere('title', 'API news item');
        $publicStory = $items->firstWhere('title', 'API story item');
        $publicAlbum = $items->firstWhere('title', 'API album item');

        $this->assertIsArray($news);
        $this->assertSame('Authoritative news summary.', $news['shortDescription']);
        $this->assertSame(2, $news['readingTime']);
        $this->assertNotNull($news['publishedAt']);
        $this->assertSame('Climate goal', $news['strategicGoal']['title']);
        $this->assertArrayNotHasKey('short_description', $news);
        $this->assertArrayNotHasKey('reading_time', $news);

        $this->assertIsArray($publicStory);
        $this->assertSame('success_story', $publicStory['type']);
        $this->assertSame('API story summary.', $publicStory['shortDescription']);
        $this->assertSame(1, $publicStory['readingTime']);
        $this->assertNull($publicStory['strategicGoal']);

        $this->assertIsArray($publicAlbum);
        $this->assertSame('API album summary.', $publicAlbum['shortDescription']);
        $this->assertSame('2026-11-29', $publicAlbum['eventDate']);
        $this->assertSame('completed', $publicAlbum['albumStatus']);
    }

    /** @param list<string> $permissions */
    private function editor(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create([
            'key' => 'content-refactor-'.Str::lower(Str::random(10)),
            'name' => 'Content refactor tester',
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

    private function publicImage(string $name, bool $restricted = false): Media
    {
        Storage::fake('public');
        $bytes = base64_decode(self::PNG_BASE64, true);
        $this->assertNotFalse($bytes);

        $path = 'tests/'.$name;
        Storage::disk('public')->put($path, $bytes, 'public');

        return Media::query()->create([
            'uuid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => $path,
            'type' => 'image',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => strlen($bytes),
            'width' => 1,
            'height' => 1,
            'checksum' => hash('sha256', $name.($restricted ? '-restricted' : '')),
            'original_name' => $name,
            'is_restricted' => $restricted,
        ]);
    }

    private function section(string $key): HomepageSection
    {
        return HomepageSection::query()->where('key', $key)->firstOrFail();
    }

    private function strategicGoal(string $title, string $status = 'published'): StrategicPillar
    {
        $goal = StrategicPillar::query()->create([
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'display_order' => 1,
        ]);
        $goal->translations()->create([
            'locale' => 'en',
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'description' => 'A published strategic goal.',
        ]);

        return $goal;
    }

    private function article(string $title, string $status = 'approved', ?StrategicPillar $goal = null): Article
    {
        $article = Article::query()->create([
            'strategic_pillar_id' => $goal?->id,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'display_order' => 1,
        ]);
        $article->translations()->create([
            'locale' => 'en',
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'excerpt' => 'Authoritative news summary.',
            'body' => '<p>'.str_repeat('word ', 440).'</p>',
        ]);

        return $article;
    }

    private function project(string $title, string $status = 'approved'): Project
    {
        $project = Project::query()->create([
            'status' => ProjectStatus::Ongoing->value,
            'workflow_status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'display_order' => 1,
        ]);
        $project->translations()->create([
            'locale' => 'en',
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'summary' => 'Authoritative project summary.',
            'description' => '<p>'.str_repeat('word ', 220).'</p>',
        ]);

        return $project;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function sectionItems(array $sections, string $key): array
    {
        foreach ($sections as $section) {
            if (($section['key'] ?? null) === $key) {
                return is_array($section['items'] ?? null) ? $section['items'] : [];
            }
        }

        return [];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>|null
     */
    private function findItem(array $sections, string $title): ?array
    {
        foreach ($sections as $section) {
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (($item['title'] ?? null) === $title) {
                    return $item;
                }
            }
        }

        return null;
    }
}
