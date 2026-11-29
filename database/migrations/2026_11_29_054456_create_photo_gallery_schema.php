<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_albums', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->date('event_date');
            $table->foreignId('cover_media_id')->constrained('media')->restrictOnDelete();
            $table->string('status', 16)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('gallery_album_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('album_id')->constrained('gallery_albums')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->string('short_description', 500);
            $table->timestamps();

            $table->unique(['album_id', 'locale'], 'gallery_album_translations_album_locale_unique');
        });

        Schema::create('gallery_album_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('album_id')->constrained('gallery_albums')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();

            $table->unique(['album_id', 'media_id'], 'gallery_album_images_album_media_unique');
            $table->index(['album_id', 'position'], 'gallery_album_images_album_position_index');
        });

        $this->migrateValidLegacyAlbums();
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_album_images');
        Schema::dropIfExists('gallery_album_translations');
        Schema::dropIfExists('gallery_albums');
    }

    /**
     * Promote only complete legacy section albums. Placeholder records with no
     * cover, no event date or no complete bilingual copy remain untouched.
     */
    private function migrateValidLegacyAlbums(): void
    {
        if (! Schema::hasTable('homepage_sections')
            || ! Schema::hasTable('homepage_section_items')
            || ! Schema::hasTable('homepage_section_item_translations')
            || ! Schema::hasTable('media')) {
            return;
        }

        $sectionId = DB::table('homepage_sections')->where('key', 'albums')->value('id');
        if ($sectionId === null) {
            return;
        }

        $hasSummary = Schema::hasColumn('homepage_section_item_translations', 'summary');
        $hasCaption = Schema::hasColumn('homepage_section_item_translations', 'caption');

        $legacyAlbums = DB::table('homepage_section_items')
            ->where('homepage_section_id', $sectionId)
            ->whereNull('parent_item_id')
            ->whereNotNull('media_id')
            ->whereNotNull('event_date')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($legacyAlbums as $legacy) {
            $cover = DB::table('media')
                ->where('id', $legacy->media_id)
                ->where('disk', 'public')
                ->where('type', 'image')
                ->where('is_restricted', 0)
                ->first();

            if ($cover === null) {
                continue;
            }

            /** @var Collection<string, object> $translations */
            $translations = DB::table('homepage_section_item_translations')
                ->where('homepage_section_item_id', $legacy->id)
                ->whereIn('locale', ['ar', 'en'])
                ->get()
                ->keyBy('locale');

            $arabic = $translations->get('ar');
            $english = $translations->get('en');

            if ($arabic === null || $english === null) {
                continue;
            }

            $arabicTitle = trim((string) ($arabic->title ?? ''));
            $englishTitle = trim((string) ($english->title ?? ''));
            $arabicDescription = trim((string) ($hasSummary ? ($arabic->summary ?? '') : ''));
            $englishDescription = trim((string) ($hasSummary ? ($english->summary ?? '') : ''));

            if ($hasCaption) {
                $arabicDescription = $arabicDescription !== '' ? $arabicDescription : trim((string) ($arabic->caption ?? ''));
                $englishDescription = $englishDescription !== '' ? $englishDescription : trim((string) ($english->caption ?? ''));
            }

            if ($arabicTitle === '' || $englishTitle === '' || $arabicDescription === '' || $englishDescription === '') {
                continue;
            }

            $slugBase = Str::slug($englishTitle) ?: Str::slug($arabicTitle) ?: 'photo-album';
            $slug = $slugBase;
            $suffix = 2;

            while (DB::table('gallery_albums')->where('slug', $slug)->exists()) {
                $slug = $slugBase.'-'.$suffix++;
            }

            $albumId = DB::table('gallery_albums')->insertGetId([
                'slug' => $slug,
                'event_date' => (string) $legacy->event_date,
                'cover_media_id' => (int) $cover->id,
                'status' => (bool) $legacy->is_published ? 'published' : 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (['ar' => [$arabicTitle, $arabicDescription], 'en' => [$englishTitle, $englishDescription]] as $locale => [$title, $description]) {
                DB::table('gallery_album_translations')->insert([
                    'album_id' => $albumId,
                    'locale' => $locale,
                    'title' => $title,
                    'short_description' => $description,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $images = DB::table('homepage_section_items')
                ->where('parent_item_id', $legacy->id)
                ->whereNotNull('media_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $position = 1;
            $seen = [];

            foreach ($images as $image) {
                $mediaId = (int) $image->media_id;
                if (isset($seen[$mediaId])) {
                    continue;
                }

                $valid = DB::table('media')
                    ->where('id', $mediaId)
                    ->where('disk', 'public')
                    ->where('type', 'image')
                    ->where('is_restricted', 0)
                    ->exists();

                if (! $valid) {
                    continue;
                }

                DB::table('gallery_album_images')->insert([
                    'album_id' => $albumId,
                    'media_id' => $mediaId,
                    'position' => $position++,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $seen[$mediaId] = true;
            }

            if (! isset($seen[(int) $cover->id])) {
                DB::table('gallery_album_images')->insert([
                    'album_id' => $albumId,
                    'media_id' => (int) $cover->id,
                    'position' => $position,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
