<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HumanitarianIndicator;
use App\Models\WebsitePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The public Humanitarian Indicators page replaces the legacy Information
 * Center. Only approved (published + public) records may be exposed, and
 * unavailable fields must stay empty rather than being estimated.
 */
final class IndicatorsPublicPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_indicators_page_lists_only_published_public_records(): void
    {
        $this->indicator([
            'category' => 'needs',
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'value' => '1200',
            'titles' => ['ar' => 'مؤشر منشور', 'en' => 'Published indicator'],
        ]);

        $this->indicator([
            'category' => 'needs',
            'status' => 'draft',
            'is_public' => true,
            'value' => '999',
            'titles' => ['ar' => 'مؤشر مسودة', 'en' => 'Draft indicator'],
        ]);

        $this->indicator([
            'category' => 'protection',
            'status' => 'published',
            'published_at' => now(),
            'is_public' => false,
            'value' => '555',
            'titles' => ['ar' => 'مؤشر خاص', 'en' => 'Private indicator'],
        ]);

        $this->get('/ar/indicators')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Indicators/Index')
                ->where('total', 1)
                ->has('categories', 1)
                ->where('categories.0.key', 'needs')
                ->where('categories.0.items.0.title', 'مؤشر منشور')
                ->where('categories.0.items.0.value', '1200')
            );
    }

    public function test_public_indicators_page_keeps_unavailable_fields_empty(): void
    {
        $this->indicator([
            'category' => 'recovery',
            'status' => 'published',
            'published_at' => now(),
            'is_public' => true,
            'value' => null,
            'unit' => null,
            'period' => null,
            'geographic_scope' => null,
            'source_name' => null,
            'source_url' => null,
            'as_of_date' => null,
            'titles' => ['ar' => 'مؤشر بلا قيمة', 'en' => 'Indicator without value'],
        ]);

        $this->get('/en/indicators')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Public/Indicators/Index')
                ->where('total', 1)
                ->where('categories.0.items.0.value', null)
                ->where('categories.0.items.0.unit', null)
                ->where('categories.0.items.0.sourceName', null)
                ->where('categories.0.items.0.asOfDate', null)
            );
    }

    public function test_indicators_page_respects_the_visibility_registry(): void
    {
        WebsitePage::query()->updateOrCreate(
            ['key' => 'indicators'],
            ['path' => '/indicators', 'is_enabled' => false, 'display_order' => 11],
        );

        $this->get('/ar/indicators')->assertNotFound();
    }

    public function test_legacy_public_and_cms_routes_are_removed(): void
    {
        $this->assertTrue(Route::has('public.indicators'));
        $this->assertFalse(Route::has('public.information-center'));
        $this->assertFalse(Route::has('public.media.center'));
        $this->assertFalse(Route::has('cms.map-layers.index'));
        $this->assertFalse(Route::has('cms.map-layers.store'));
        $this->assertTrue(Route::has('cms.maps.index'));

        $this->get('/ar/information-center')->assertNotFound();
        $this->get('/ar/media')->assertRedirect('/ar/media/news');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function indicator(array $attributes): HumanitarianIndicator
    {
        $titles = (array) ($attributes['titles'] ?? []);
        unset($attributes['titles']);

        $indicator = HumanitarianIndicator::query()->create($attributes + [
            'display_order' => 1,
        ]);

        foreach (['ar', 'en'] as $locale) {
            $indicator->translations()->create([
                'locale' => $locale,
                'title' => $titles[$locale] ?? '',
                'summary' => null,
                'methodology_note' => null,
            ]);
        }

        return $indicator;
    }
}
