<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\HomepageSection;
use App\Services\HomepageService;
use Database\Seeders\HomepagePrototypeContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PrototypeHomepageTest extends TestCase
{
    use RefreshDatabase;

    private const SECTION_KEYS = [
        'hero',
        'ticker',
        'impact',
        'areas',
        'news',
        'albums',
        'about',
        'stories',
        'footer',
    ];

    public function test_seeder_creates_the_approved_sections_in_prototype_order(): void
    {
        $this->seed(HomepagePrototypeContentSeeder::class);

        $this->assertSame(
            self::SECTION_KEYS,
            HomepageSection::query()->whereIn('key', self::SECTION_KEYS)->orderBy('display_order')->pluck('key')->all(),
        );

        $this->assertDatabaseHas('homepage_sections', [
            'key' => 'hero',
            'is_enabled' => true,
            'status' => 'published',
        ]);
    }

    public function test_seeder_retires_stored_numbers_without_overwriting_descriptive_eyebrows(): void
    {
        $this->seed(HomepagePrototypeContentSeeder::class);

        foreach (['ar', 'en'] as $locale) {
            foreach (['areas', 'news', 'albums', 'about', 'stories'] as $key) {
                $section = HomepageSection::query()->where('key', $key)->firstOrFail();
                $this->assertNull($section->t('eyebrow', $locale));
            }
        }

        $about = HomepageSection::query()->where('key', 'about')->firstOrFail();

        DB::table('homepage_section_translations')
            ->where('homepage_section_id', $about->getKey())
            ->where('locale', 'ar')
            ->update(['eyebrow' => '04']);

        $this->seed(HomepagePrototypeContentSeeder::class);
        $this->assertNull($about->fresh()->t('eyebrow', 'ar'));

        DB::table('homepage_section_translations')
            ->where('homepage_section_id', $about->getKey())
            ->where('locale', 'ar')
            ->update(['eyebrow' => 'قيمنا المؤسسية']);

        $this->seed(HomepagePrototypeContentSeeder::class);
        $this->assertSame('قيمنا المؤسسية', $about->fresh()->t('eyebrow', 'ar'));
    }

    public function test_public_homepage_receives_only_enabled_prototype_sections(): void
    {
        $this->seed(HomepagePrototypeContentSeeder::class);

        $this->get('/ar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('locale', 'ar')
                ->where('direction', 'rtl')
                ->has('sections', count(self::SECTION_KEYS))
                ->where('sections.0.key', 'hero')
                ->where('sections.1.key', 'ticker')
                ->where('sections.2.key', 'impact')
                ->where('sections.3.key', 'areas')
                ->where('sections.4.key', 'news')
                ->where('sections.5.key', 'albums')
                ->where('sections.6.key', 'about')
                ->where('sections.7.key', 'stories')
                ->where('sections.8.key', 'footer')
            );
    }

    public function test_public_api_exposes_prototype_metadata_without_invented_links(): void
    {
        $this->seed(HomepagePrototypeContentSeeder::class);

        $article = Article::query()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
            'event_date' => '2026-11-28',
            'is_featured' => true,
        ]);
        $article->translations()->create([
            'locale' => 'ar',
            'slug' => 'real-news',
            'title' => 'خبر حقيقي',
            'excerpt' => 'ملخص الخبر الحقيقي',
            'body' => '<p>محتوى الخبر الحقيقي</p>',
        ]);

        $response = $this->getJson('/api/public/homepage?locale=ar');

        $response->assertOk()
            ->assertJsonPath('data.locale', 'ar')
            ->assertJsonPath('data.dir', 'rtl');

        $sections = collect($response->json('data.sections'))->keyBy('key');

        $this->assertSame('أهم الأخبار', $sections->get('ticker')['tickerLabel']);
        $this->assertSame('m-sun', $sections->get('hero')['items'][0]['motifKey']);
        $this->assertSame('/media/news', $sections->get('ticker')['items'][0]['url']);

        $impact = $sections->get('impact');
        $this->assertSame(
            'مستهدفات تخطيطية أولية لعام 2027، تخضع للمراجعة بعد تحديد التمويل المتاح والقدرات التنفيذية.',
            $impact['body'],
        );
        $this->assertSame('11', collect($impact['items'])->firstWhere('key', 'stat-axes')['display']);
        $this->assertSame('محوراً', collect($impact['items'])->firstWhere('key', 'stat-axes')['unit']);
        $this->assertCount(7, collect($impact['items'])->filter(fn (array $item): bool => str_starts_with((string) $item['key'], 'target-')));

        $news = $sections->get('news');
        $this->assertSame('أخبار وأنشطة', $news['tabLabels']['news']);
        $this->assertTrue(collect($news['items'])->contains(fn (array $item): bool => $item['type'] === 'article'
            && $item['title'] === 'خبر حقيقي'
            && $item['featured'] === true));
        $this->assertTrue(collect($news['items'])->contains(fn (array $item): bool => filled($item['dateLabel'] ?? null)));
        $this->assertFalse(collect($news['items'])->contains(fn (array $item): bool => ($item['type'] ?? null) === 'inline'));

        $about = $sections->get('about');
        $this->assertSame('رسالتنا', $about['tabLabels']['mission']);
        $this->assertSame('أهدافنا', $about['tabLabels']['objectives']);
        $this->assertCount(11, collect($about['items'])->filter(fn (array $item): bool => str_starts_with((string) $item['key'], 'objective-')));
        $this->assertTrue(collect($about['items'])->contains(fn (array $item): bool => $item['tab'] === 'objectives'));
        $this->assertCount(10, collect($about['items'])->filter(fn (array $item): bool => str_starts_with((string) $item['key'], 'value-')));

        foreach ($sections->get('news')['items'] as $item) {
            $this->assertNotSame('#', $item['url'] ?? null);
        }
    }

    public function test_disabled_section_is_hidden_from_public_html_and_api(): void
    {
        $this->seed(HomepagePrototypeContentSeeder::class);

        HomepageSection::query()->where('key', 'stories')->update(['is_enabled' => false]);
        app(HomepageService::class)->flush();

        $this->get('/ar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('sections', count(self::SECTION_KEYS) - 1)
                ->missing('sections.8')
            );

        $keys = collect($this->getJson('/api/public/homepage?locale=ar')->json('data.sections'))->pluck('key')->all();
        $this->assertNotContains('stories', $keys);
    }

    public function test_source_assets_and_public_components_exist_for_the_prototype(): void
    {
        $source = (string) file_get_contents(resource_path('../docs/redesign/source-homepage/index.html'));

        foreach ([
            'بصمتنا في المجتمع',
            'محاور عملنا',
            'آخر الأخبار',
            'ألبوم الصور',
            'رسالتنا ورؤيتنا',
            'قصص نجاح',
            'الفيلم التعريفي بالجمعية',
            'مستهدفات تخطيطية أولية لعام 2027، تخضع للمراجعة بعد تحديد التمويل المتاح والقدرات التنفيذية.',
        ] as $needle) {
            $this->assertStringContainsString($needle, $source);
        }

        $home = (string) file_get_contents(resource_path('js/Pages/Public/Home.vue'));

        foreach ([
            'ProTopStrip',
            'ProPillHeader',
            'ProHeroCarousel',
            'ProTicker',
            'ProImpact',
            'ProNewsTabs',
            'ProMediaGallery',
            'ProAboutTabs',
            'ProStories',
            'ProPrototypeFooter',
        ] as $component) {
            $this->assertStringContainsString($component, $home);
        }

        $this->assertStringNotContainsString('ProProgramAxes', $home);
        $this->assertFileDoesNotExist(resource_path('js/Components/RedesignHome/ProProgramAxes.vue'));

        $this->assertFileExists(public_path('assets/pcdr-homepage/logo/pcdr-prototype-logo.jpg'));
        $this->assertFileExists(resource_path('css/pcdr-prototype.css'));
    }
}
