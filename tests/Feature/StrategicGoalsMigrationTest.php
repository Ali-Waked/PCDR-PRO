<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Media;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class StrategicGoalsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_migration_round_trips_legacy_goal_data_and_attachments(): void
    {
        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_11_28_035630_convert_strategic_pillars_to_goals.php');

        // RefreshDatabase applies up(), so first restore the legacy schema to
        // create realistic pre-cleanup data for the round trip.
        $migration->down();

        $this->assertTrue(Schema::hasColumn('strategic_pillars', 'code'));
        $this->assertTrue(Schema::hasColumn('strategic_pillars', 'featured_image_id'));
        $this->assertTrue(Schema::hasColumn('strategic_pillar_translations', 'slug'));
        $this->assertTrue(Schema::hasTable('pillar_media'));

        $media = Media::factory()->create();
        $goalId = DB::table('strategic_pillars')->insertGetId([
            'code' => '01',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'featured_image_id' => $media->getKey(),
            'display_order' => 7,
            'is_featured' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['ar' => ['هدف قديم', 'وصف قديم', 'goal-ar'], 'en' => ['Legacy goal', 'Legacy description', 'goal-en']] as $locale => [$title, $description, $slug]) {
            DB::table('strategic_pillar_translations')->insert([
                'strategic_pillar_id' => $goalId,
                'locale' => $locale,
                'slug' => $slug,
                'title' => $title,
                'short_title' => $title,
                'description' => $description,
                'objectives' => $description,
                'target_groups' => null,
                'seo_title' => $title,
                'seo_description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('pillar_media')->insert([
            'strategic_pillar_id' => $goalId,
            'media_id' => $media->getKey(),
            'usage' => 'gallery',
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('strategic_pillars', 'code'));
        $this->assertFalse(Schema::hasColumn('strategic_pillars', 'featured_image_id'));
        $this->assertFalse(Schema::hasColumn('strategic_pillars', 'is_featured'));
        $this->assertFalse(Schema::hasColumn('strategic_pillar_translations', 'slug'));
        $this->assertFalse(Schema::hasTable('pillar_media'));

        $this->assertDatabaseHas('strategic_goals_legacy_backup', [
            'goal_id' => $goalId,
            'code' => '01',
            'featured_image_id' => $media->getKey(),
            'is_featured' => 1,
            'display_order' => 7,
            'status' => 'published',
            'title_ar' => 'هدف قديم',
            'description_en' => 'Legacy description',
            'slug_ar' => 'goal-ar',
        ]);
        $this->assertSame(1, DB::table('strategic_goals_legacy_media_backup')->count());

        $this->assertDatabaseHas('strategic_pillars', [
            'id' => $goalId,
            'status' => 'published',
            'display_order' => 7,
        ]);
        $this->assertDatabaseHas('strategic_pillar_translations', [
            'strategic_pillar_id' => $goalId,
            'locale' => 'ar',
            'title' => 'هدف قديم',
            'description' => 'وصف قديم',
        ]);

        $migration->down();

        $this->assertTrue(Schema::hasColumn('strategic_pillars', 'code'));
        $this->assertTrue(Schema::hasColumn('strategic_pillars', 'featured_image_id'));
        $this->assertTrue(Schema::hasColumn('strategic_pillars', 'is_featured'));
        $this->assertTrue(Schema::hasColumn('strategic_pillar_translations', 'slug'));
        $this->assertTrue(Schema::hasColumn('strategic_pillar_translations', 'seo_description'));
        $this->assertTrue(Schema::hasTable('pillar_media'));
        $this->assertFalse(Schema::hasTable('strategic_goals_legacy_backup'));
        $this->assertFalse(Schema::hasTable('strategic_goals_legacy_media_backup'));

        $this->assertDatabaseHas('strategic_pillars', [
            'id' => $goalId,
            'code' => '01',
            'featured_image_id' => $media->getKey(),
            'is_featured' => 1,
            'status' => 'published',
            'display_order' => 7,
        ]);
        $this->assertDatabaseHas('strategic_pillar_translations', [
            'strategic_pillar_id' => $goalId,
            'locale' => 'ar',
            'slug' => 'goal-ar',
            'title' => 'هدف قديم',
            'description' => 'وصف قديم',
            'seo_title' => 'هدف قديم',
        ]);
        $this->assertDatabaseHas('pillar_media', [
            'strategic_pillar_id' => $goalId,
            'media_id' => $media->getKey(),
            'usage' => 'gallery',
            'sort_order' => 1,
        ]);
    }
}
