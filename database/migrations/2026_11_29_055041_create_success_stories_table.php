<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Success stories become a first-class bilingual editorial module. Inline
     * homepage records are migrated forward and then unpublished in place so
     * the new module is the only public source without removing history.
     */
    public function up(): void
    {
        if (! Schema::hasTable('success_stories')) {
            Schema::create('success_stories', function (Blueprint $table): void {
                $table->id();
                $table->string('status', 32)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('display_order')->default(0);
                $table->softDeletes();
                $table->timestamps();

                $table->index(['status', 'published_at']);
                $table->index('is_featured');
            });
        }

        if (! Schema::hasTable('success_story_translations')) {
            Schema::create('success_story_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('success_story_id')->constrained('success_stories')->cascadeOnDelete();
                $table->string('locale', 8);
                $table->string('slug');
                $table->string('title');
                $table->text('short_description');
                $table->longText('content');
                $table->timestamps();

                $table->unique(['success_story_id', 'locale']);
                $table->unique(['locale', 'slug']);
            });
        }

        $this->migrateInlineStories();
    }

    public function down(): void
    {
        Schema::dropIfExists('success_story_translations');
        Schema::dropIfExists('success_stories');
    }

    private function migrateInlineStories(): void
    {
        if (! Schema::hasTable('homepage_sections')
            || ! Schema::hasTable('homepage_section_items')
            || ! Schema::hasTable('homepage_section_item_translations')) {
            return;
        }

        $sectionIds = DB::table('homepage_sections')->where('key', 'stories')->pluck('id')->all();
        if ($sectionIds === []) {
            return;
        }

        /** @var array<int, array<string, mixed>> $items */
        $items = DB::table('homepage_section_items')
            ->whereIn('homepage_section_id', $sectionIds)
            ->where('item_type', 'inline')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $item): array => (array) $item)
            ->all();

        if ($items === []) {
            return;
        }

        $itemIds = array_map(static fn (array $item): int => (int) $item['id'], $items);

        /** @var array<int, list<array<string, mixed>>> $translationsByItem */
        $translationsByItem = [];
        foreach (DB::table('homepage_section_item_translations')->whereIn('homepage_section_item_id', $itemIds)->get() as $translation) {
            $row = (array) $translation;
            $translationsByItem[(int) $row['homepage_section_item_id']][] = $row;
        }

        $usedSlugs = [];

        foreach ($items as $item) {
            $translations = $translationsByItem[(int) $item['id']] ?? [];
            $payload = [];

            foreach ($translations as $translation) {
                $locale = (string) ($translation['locale'] ?? '');
                if (! in_array($locale, ['ar', 'en'], true)) {
                    continue;
                }

                $title = trim((string) ($translation['title'] ?? $translation['label'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $payload[$locale] = [
                    'title' => $title,
                    'short_description' => trim(strip_tags((string) (
                        $translation['summary'] ?? $translation['display_value'] ?? ''
                    ))),
                    'content' => trim((string) ($translation['body'] ?? '')),
                    'slug' => $this->uniqueSlug($title, $locale, (int) $item['id'], $usedSlugs),
                ];
            }

            if ($payload === []) {
                continue;
            }

            $isPublished = (bool) ($item['is_published'] ?? false);
            $storyId = DB::table('success_stories')->insertGetId([
                'status' => $isPublished ? 'published' : 'draft',
                'published_at' => $isPublished ? now() : null,
                'cover_media_id' => $this->nullableId($item['media_id'] ?? null),
                'is_featured' => (bool) ($item['is_featured'] ?? false),
                'display_order' => (int) ($item['sort_order'] ?? 0),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($payload as $locale => $values) {
                DB::table('success_story_translations')->insert([
                    'success_story_id' => $storyId,
                    'locale' => $locale,
                    'slug' => $values['slug'],
                    'title' => $values['title'],
                    'short_description' => $values['short_description'],
                    'content' => $values['content'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('homepage_section_items')->where('id', (int) $item['id'])->update([
                'is_published' => false,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<string, array<string, bool>>  $usedSlugs
     */
    private function uniqueSlug(string $title, string $locale, int $itemId, array &$usedSlugs): string
    {
        $base = Str::slug($title, '-', $locale === 'ar' ? 'ar' : 'en');
        if ($base === '') {
            $base = 'story';
        }

        $slug = $base;
        $suffix = 2;

        while (isset($usedSlugs[$locale][$slug])
            || DB::table('success_story_translations')->where('locale', $locale)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        $usedSlugs[$locale][$slug] = true;

        return $slug;
    }

    private function nullableId(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
};
