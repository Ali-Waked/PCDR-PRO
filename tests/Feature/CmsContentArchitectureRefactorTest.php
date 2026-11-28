<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\StrategicPillar;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\HomepageService;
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

    public function test_homepage_settings_exposes_seven_independent_section_switches(): void
    {
        $editor = $this->editor(['website_structure.view', 'website_structure.update']);

        $this->actingAs($editor)
            ->get(route('cms.homepage-settings.index', ['locale' => 'en']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Cms/HomepageSettings/Index')
                ->where('sections.0.key', 'hero')
                ->where('sections.6.key', 'programs')
                ->has('sections', 7)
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
                'homepageSection' => 'albums',
            ]), ['enabled' => false])
            ->assertRedirect();

        $this->assertFalse($this->section('hero')->fresh()->is_enabled);
        $this->assertFalse($this->section('albums')->fresh()->is_enabled);
        $this->assertTrue($this->section('impact')->fresh()->is_enabled);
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
}
