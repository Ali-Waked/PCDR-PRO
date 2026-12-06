<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\HomepageSection;
use App\Models\Program;
use App\Services\HomepageService;
use Database\Seeders\Demo\ProgramsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class ProgramsHomepageSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_programs_section_returns_published_programs_in_order_limited(): void
    {
        $section = HomepageSection::query()->create([
            'key' => 'programs',
            'page_key' => 'home',
            'type' => 'programs',
            'status' => ContentStatus::Published,
            'is_enabled' => true,
            'display_order' => 3,
            'display_limit' => 2,
        ]);
        $section->translations()->create(['locale' => 'ar', 'eyebrow' => 'محاور عملنا', 'title' => 'برامجنا']);
        $section->translations()->create(['locale' => 'en', 'eyebrow' => 'Our Work Axes', 'title' => 'Our Programs']);

        $p2 = Program::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 2]);
        $p2->translations()->create(['locale' => 'ar', 'slug' => 'p2-ar', 'title' => 'برنامج 2', 'summary' => 'وصف 2']);
        $p2->translations()->create(['locale' => 'en', 'slug' => 'p2-en', 'title' => 'Program 2', 'summary' => 'Desc 2']);

        $p1 = Program::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 1]);
        $p1->translations()->create(['locale' => 'ar', 'slug' => 'p1-ar', 'title' => 'برنامج 1', 'summary' => 'وصف 1']);
        $p1->translations()->create(['locale' => 'en', 'slug' => 'p1-en', 'title' => 'Program 1', 'summary' => 'Desc 1']);

        $draft = Program::query()->create(['status' => ContentStatus::Draft, 'published_at' => null, 'display_order' => 0]);
        $draft->translations()->create(['locale' => 'ar', 'slug' => 'pd-ar', 'title' => 'مسودة', 'summary' => 'مخفي']);
        $draft->translations()->create(['locale' => 'en', 'slug' => 'pd-en', 'title' => 'Draft', 'summary' => 'Hidden']);

        $p3 = Program::query()->create(['status' => ContentStatus::Published, 'published_at' => now(), 'display_order' => 3]);
        $p3->translations()->create(['locale' => 'ar', 'slug' => 'p3-ar', 'title' => 'برنامج 3', 'summary' => 'وصف 3']);
        $p3->translations()->create(['locale' => 'en', 'slug' => 'p3-en', 'title' => 'Program 3', 'summary' => 'Desc 3']);

        $service = app(HomepageService::class);
        $sections = $service->sections('ar');
        $programs = collect($sections)->firstWhere('key', 'programs');

        $this->assertNotNull($programs);
        $this->assertSame('برامجنا', $programs['title']);
        $this->assertSame('محاور عملنا', $programs['eyebrow']);
        $this->assertCount(2, $programs['items']);
        $this->assertSame('برنامج 1', $programs['items'][0]['title']);
        $this->assertSame('برنامج 2', $programs['items'][1]['title']);
        $this->assertSame('وصف 1', $programs['items'][0]['summary']);
        $this->assertNull($programs['items'][0]['url']);
        $this->assertArrayNotHasKey('status', $programs['items'][0]);
    }

    public function test_homepage_programs_section_hidden_when_no_published_programs(): void
    {
        $section = HomepageSection::query()->create([
            'key' => 'programs',
            'page_key' => 'home',
            'type' => 'programs',
            'status' => ContentStatus::Published,
            'is_enabled' => true,
            'display_order' => 3,
            'display_limit' => 8,
        ]);
        $section->translations()->create(['locale' => 'ar', 'title' => 'برامجنا']);
        $section->translations()->create(['locale' => 'en', 'title' => 'Our Programs']);

        $service = app(HomepageService::class);
        $sections = $service->sections('ar');
        $programs = collect($sections)->firstWhere('key', 'programs');

        // Section exists but frontend hides when items empty; payload contains empty items.
        $this->assertNotNull($programs);
        $this->assertCount(0, $programs['items']);
    }

    public function test_programs_seeder_is_idempotent_and_safe(): void
    {
        $this->seed(ProgramsSeeder::class);
        $count = Program::query()->count();
        $this->assertSame(35, $count);

        $first = Program::query()->with('translations')->orderBy('display_order')->first();
        $this->assertNotNull($first);
        $firstAr = $first->translate('ar');
        $this->assertSame('برنامج التدخلات الإغاثية الطارئة', $firstAr?->title);

        // Simulate admin edit
        $firstAr?->fill(['summary' => 'وصف مخصص من المدير'])->save();
        $first->update(['display_order' => 99]);

        $this->seed(ProgramsSeeder::class);
        $this->assertSame(35, Program::query()->count());
        $first->refresh();
        $firstAr = $first->translate('ar');
        $this->assertSame('وصف مخصص من المدير', $firstAr?->summary);
        $this->assertSame(99, (int) $first->display_order);
    }

    public function test_programs_seeder_does_not_recreate_soft_deleted_records(): void
    {
        $this->seed(ProgramsSeeder::class);
        $program = Program::query()->whereHas('translations', fn ($q) => $q->where('locale', 'ar')->where('title', 'برنامج التطوع'))->first();
        $this->assertNotNull($program);
        $program->delete();
        $this->assertSoftDeleted('programs', ['id' => $program->id]);

        $this->seed(ProgramsSeeder::class);
        $this->assertSoftDeleted('programs', ['id' => $program->id]);
        $this->assertSame(34, Program::query()->count());
        $this->assertSame(35, Program::withTrashed()->count());
    }

    public function test_programs_seeder_has_no_banned_phrases(): void
    {
        $this->seed(ProgramsSeeder::class);
        $banned = ['بناءً على الخطة', 'حسب الخطة', 'وفق الخطة', 'كما ورد', 'المعتمدة', 'المنشور', 'according to', 'as approved', 'based on the plan'];
        foreach (Program::query()->with('translations')->get() as $program) {
            foreach ($program->translations as $tr) {
                foreach ($banned as $phrase) {
                    $this->assertStringNotContainsString($phrase, (string) $tr->title);
                    $this->assertStringNotContainsString($phrase, (string) $tr->summary);
                }
            }
        }
    }
}
