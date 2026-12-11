<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\HomepageSection;
use App\Models\Program;
use App\Models\SuccessStory;
use App\Services\HomepageService;
use App\Services\WebsiteStructureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class HomepageCmsMappingAndContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_management_structure_maps_real_home_sections_to_real_management_routes(): void
    {
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        /** @var WebsiteStructureService $service */
        $service = app(WebsiteStructureService::class);
        $structure = $service->structure('ar');

        $sections = collect($structure['sections']);
        $keys = $sections->pluck('key')->all();

        foreach (['knowledge_center', 'about', 'impact', 'programs', 'stories', 'news', 'albums', 'footer'] as $expected) {
            $this->assertContains($expected, $keys, "Expected section [$expected] to be present in Content Management structure.");
        }

        foreach (['intro', 'framework', 'targets', 'community', 'knowledge', 'cta', 'program_areas', 'partners', 'vision_mission', 'vision', 'mission', 'areas'] as $hidden) {
            $this->assertNotContains($hidden, $keys, "Legacy/duplicate section [$hidden] should not appear in Content Management.");
        }

        $this->assertSame(count($keys), count(array_unique($keys)), 'Section keys must be unique.');

        $expectedRouteNames = [
            'impact' => 'cms.content.index',
            'programs' => 'cms.programs.index',
            'stories' => 'cms.success-stories.index',
            'news' => 'cms.news.index',
            'albums' => 'cms.editorial.index',
            'about' => 'cms.vision-mission.edit',
            'knowledge_center' => 'cms.publications.index',
            'footer' => 'cms.settings.index',
        ];

        foreach ($expectedRouteNames as $key => $routeName) {
            $section = $sections->firstWhere('key', $key);
            $this->assertNotNull($section, "Missing section [$key].");
            $this->assertNotEmpty($section['manageUrl'] ?? null, "Section [$key] must have a manage URL.");
            $this->assertStringContainsString(
                route($routeName, $routeName === 'cms.content.index'
                    ? ['locale' => 'ar', 'section' => $key]
                    : ($routeName === 'cms.editorial.index' ? ['locale' => 'ar', 'section' => 'albums'] : ['locale' => 'ar'])),
                $section['manageUrl'],
                "Section [$key] should point to [$routeName]."
            );
        }
    }

    public function test_homepage_programs_payload_is_published_only_ordered_and_limited(): void
    {
        Cache::flush();

        $section = HomepageSection::query()->create([
            'key' => 'programs',
            'page_key' => 'home',
            'type' => 'programs',
            'status' => ContentStatus::Published,
            'is_enabled' => true,
            'display_order' => 3,
        ]);
        $section->translations()->create(['locale' => 'ar', 'eyebrow' => 'محاور عملنا', 'title' => 'برامجنا']);
        $section->translations()->create(['locale' => 'en', 'eyebrow' => 'Our Work Axes', 'title' => 'Our Programs']);

        $p2 = Program::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 2]);
        $p2->translations()->create(['locale' => 'ar', 'title' => 'البرنامج الثاني', 'slug' => 'program-2', 'summary' => 'ملخص 2']);
        $p2->translations()->create(['locale' => 'en', 'title' => 'Program 2', 'slug' => 'program-2-en', 'summary' => 'Summary 2']);

        $p1 = Program::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 1]);
        $p1->translations()->create(['locale' => 'ar', 'title' => 'البرنامج الأول', 'slug' => 'program-1', 'summary' => 'ملخص 1']);
        $p1->translations()->create(['locale' => 'en', 'title' => 'Program 1', 'slug' => 'program-1-en', 'summary' => 'Summary 1']);

        $draft = Program::query()->create(['status' => ContentStatus::Draft, 'published_at' => null, 'display_order' => 0]);
        $draft->translations()->create(['locale' => 'ar', 'title' => 'مسودة', 'slug' => 'draft-program', 'summary' => 'مسودة']);
        $draft->translations()->create(['locale' => 'en', 'title' => 'Draft', 'slug' => 'draft-program-en', 'summary' => 'Draft']);

        $payload = app(HomepageService::class)->section('programs', 'ar');
        $this->assertNotNull($payload);

        $items = collect($payload['items'] ?? []);
        $this->assertCount(2, $items);
        $this->assertSame('البرنامج الأول', $items[0]['title']);
        $this->assertSame('البرنامج الثاني', $items[1]['title']);
        $this->assertFalse($items->pluck('title')->contains('مسودة'));
        $this->assertSame('/ar/programs/program-1', $items[0]['url']);
    }

    public function test_homepage_stories_payload_is_published_only_and_public_listing_route_resolves(): void
    {
        Cache::flush();

        $section = HomepageSection::query()->create([
            'key' => 'stories',
            'page_key' => 'home',
            'type' => 'stories',
            'status' => ContentStatus::Published,
            'is_enabled' => true,
            'display_order' => 2,
        ]);
        $section->translations()->create(['locale' => 'ar', 'title' => 'قصص النجاح']);
        $section->translations()->create(['locale' => 'en', 'title' => 'Success Stories']);

        $published = SuccessStory::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 1]);
        $published->translations()->create(['locale' => 'ar', 'title' => 'قصة منشورة', 'slug' => 'published-story', 'summary' => 'ملخص']);
        $published->translations()->create(['locale' => 'en', 'title' => 'Published story', 'slug' => 'published-story-en', 'summary' => 'Summary']);

        $draft = SuccessStory::query()->create(['status' => ContentStatus::Draft, 'published_at' => null, 'display_order' => 0]);
        $draft->translations()->create(['locale' => 'ar', 'title' => 'قصة مسودة', 'slug' => 'draft-story', 'summary' => 'مسودة']);
        $draft->translations()->create(['locale' => 'en', 'title' => 'Draft story', 'slug' => 'draft-story-en', 'summary' => 'Draft']);

        $payload = app(HomepageService::class)->section('stories', 'ar');
        $this->assertNotNull($payload);

        $items = collect($payload['items'] ?? []);
        $this->assertCount(1, $items);
        $this->assertSame('قصة منشورة', $items[0]['title']);

        $this->assertSame('/ar/media/stories', route('public.media.stories', ['locale' => 'ar'], false));
        $this->assertSame('/en/media/stories', route('public.media.stories', ['locale' => 'en'], false));
    }

    public function test_disabled_knowledge_center_home_section_is_hidden_from_homepage_payload_and_restored_when_enabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $section = HomepageSection::query()->where('key', 'knowledge_center')->firstOrFail();
        $section->update(['is_enabled' => true, 'status' => ContentStatus::Published]);

        /** @var HomepageService $service */
        $service = app(HomepageService::class);

        $enabledKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertContains('knowledge_center', $enabledKeys);

        $section->update(['is_enabled' => false]);
        Cache::flush();

        $disabledKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertNotContains('knowledge_center', $disabledKeys);

        $response = $this->get(route('public.home', ['locale' => 'ar']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Home')
            ->where('knowledgeCenter', null)
            ->where('sections', fn ($sections) => collect($sections)->pluck('key')->doesntContain('knowledge_center'))
        );

        $section->update(['is_enabled' => true, 'status' => ContentStatus::Published]);
        Cache::flush();

        $restoredKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertContains('knowledge_center', $restoredKeys);
    }

    public function test_information_center_page_remains_accessible_when_home_section_is_disabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $section = HomepageSection::query()->where('key', 'knowledge_center')->firstOrFail();
        $section->update(['is_enabled' => false, 'status' => ContentStatus::Published]);
        Cache::flush();

        $this->get(route('public.information-center', ['locale' => 'ar']))->assertOk();
        $this->get(route('public.information-center', ['locale' => 'en']))->assertOk();
    }

    public function test_homepage_visible_section_order_keeps_numbering_stable_when_a_section_is_disabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        HomepageSection::query()->whereIn('key', ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'])->update([
            'is_enabled' => true,
            'status' => ContentStatus::Published,
        ]);
        Cache::flush();

        /** @var HomepageService $service */
        $service = app(HomepageService::class);
        $keys = collect($service->sections('ar'))
            ->pluck('key')
            ->filter(fn ($key) => in_array($key, ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], true))
            ->values()
            ->all();

        $this->assertSame(['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], $keys);

        HomepageSection::query()->where('key', 'programs')->update(['is_enabled' => false]);
        Cache::flush();

        $keysWithoutPrograms = collect($service->sections('ar'))
            ->pluck('key')
            ->filter(fn ($key) => in_array($key, ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], true))
            ->values()
            ->all();

        $this->assertSame(['impact', 'news', 'albums', 'about', 'stories', 'knowledge_center'], $keysWithoutPrograms);
    }

    public function test_disabled_knowledge_center_home_section_is_hidden_from_homepage_payload_and_restored_when_enabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $section = HomepageSection::query()->where('key', 'knowledge_center')->firstOrFail();
        $section->update(['is_enabled' => true, 'status' => ContentStatus::Published]);

        /** @var HomepageService $service */
        $service = app(HomepageService::class);

        $enabledKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertContains('knowledge_center', $enabledKeys);

        $section->update(['is_enabled' => false]);
        Cache::flush();

        $disabledKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertNotContains('knowledge_center', $disabledKeys);

        $response = $this->get(route('public.home', ['locale' => 'ar']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Home')
            ->where('knowledgeCenter', null)
            ->where('sections', fn ($sections) => collect($sections)->pluck('key')->doesntContain('knowledge_center'))
        );

        $section->update(['is_enabled' => true, 'status' => ContentStatus::Published]);
        Cache::flush();

        $restoredKeys = collect($service->sections('ar'))->pluck('key')->all();
        $this->assertContains('knowledge_center', $restoredKeys);
    }

    public function test_information_center_page_remains_accessible_when_home_section_is_disabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $section = HomepageSection::query()->where('key', 'knowledge_center')->firstOrFail();
        $section->update(['is_enabled' => false, 'status' => ContentStatus::Published]);
        Cache::flush();

        $this->get(route('public.information-center', ['locale' => 'ar']))->assertOk();
        $this->get(route('public.information-center', ['locale' => 'en']))->assertOk();
    }

    public function test_homepage_visible_section_order_keeps_numbering_stable_when_a_section_is_disabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        HomepageSection::query()->whereIn('key', ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'])->update([
            'is_enabled' => true,
            'status' => ContentStatus::Published,
        ]);
        Cache::flush();

        /** @var HomepageService $service */
        $service = app(HomepageService::class);
        $keys = collect($service->sections('ar'))
            ->pluck('key')
            ->filter(fn ($key) => in_array($key, ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], true))
            ->values()
            ->all();

        $this->assertSame(['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], $keys);

        HomepageSection::query()->where('key', 'programs')->update(['is_enabled' => false]);
        Cache::flush();

        $keysWithoutPrograms = collect($service->sections('ar'))
            ->pluck('key')
            ->filter(fn ($key) => in_array($key, ['impact', 'programs', 'news', 'albums', 'about', 'stories', 'knowledge_center'], true))
            ->values()
            ->all();

        $this->assertSame(['impact', 'news', 'albums', 'about', 'stories', 'knowledge_center'], $keysWithoutPrograms);
    }
}

    public function test_homepage_knowledge_center_cards_respect_reports_page_visibility(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $section = HomepageSection::query()->firstOrCreate(
            ['key' => 'knowledge_center'],
            ['page_key' => 'home', 'type' => 'knowledge_center', 'status' => ContentStatus::Published, 'is_enabled' => true, 'display_order' => 1]
        );
        $section->update(['is_enabled' => true, 'status' => ContentStatus::Published]);
        $section->translations()->updateOrCreate(['locale' => 'ar'], ['title' => 'مركز المعرفة الإنسانية']);
        $section->translations()->updateOrCreate(['locale' => 'en'], ['title' => 'Humanitarian Knowledge Center']);

        $payload = app(\App\Services\PublicationsService::class)->homepage('ar');
        $keys = collect($payload['cards'] ?? [])->pluck('key')->all();
        $this->assertContains('reports', $keys);
        $this->assertContains('publications', $keys);

        $reportsPage = \App\Models\WebsitePage::query()->where('key', 'reports')->firstOrFail();
        app(WebsiteStructureService::class)->setPageVisibility($reportsPage, false);
        Cache::flush();

        $payload = app(\App\Services\PublicationsService::class)->homepage('ar');
        $keys = collect($payload['cards'] ?? [])->pluck('key')->all();
        $this->assertNotContains('reports', $keys);
        $this->assertNotContains('publications', $keys);
        $this->assertNull($payload['featured']);
        $this->assertSame([], $payload['latest']);

        app(WebsiteStructureService::class)->setPageVisibility($reportsPage, true);
        Cache::flush();

        $payload = app(\App\Services\PublicationsService::class)->homepage('ar');
        $keys = collect($payload['cards'] ?? [])->pluck('key')->all();
        $this->assertContains('reports', $keys);
        $this->assertContains('publications', $keys);
    }

    public function test_information_center_resource_cards_hide_reports_when_reports_page_disabled(): void
    {
        Cache::flush();
        $this->seed(\Database\Seeders\WebsiteStructureSeeder::class);

        $response = $this->get('/ar/information-center');
        $response->assertOk();
        $cards = collect($response->viewData('page')['props']['resourceCards'] ?? [])->pluck('key')->all();
        $this->assertContains('reports', $cards);
        $this->assertContains('publications', $cards);

        $reportsPage = \App\Models\WebsitePage::query()->where('key', 'reports')->firstOrFail();
        app(WebsiteStructureService::class)->setPageVisibility($reportsPage, false);
        Cache::flush();

        $response = $this->get('/ar/information-center');
        $response->assertOk();
        $cards = collect($response->viewData('page')['props']['resourceCards'] ?? [])->pluck('key')->all();
        $this->assertNotContains('reports', $cards);
        $this->assertNotContains('publications', $cards);
        $this->assertContains('indicators', $cards);

        app(WebsiteStructureService::class)->setPageVisibility($reportsPage, true);
        Cache::flush();

        $response = $this->get('/ar/information-center');
        $response->assertOk();
        $cards = collect($response->viewData('page')['props']['resourceCards'] ?? [])->pluck('key')->all();
        $this->assertContains('reports', $cards);
    }
}
