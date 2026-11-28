<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const GOALS_BACKUP_TABLE = 'strategic_goals_legacy_backup';

    private const MEDIA_BACKUP_TABLE = 'strategic_goals_legacy_media_backup';

    public function up(): void
    {
        if (! Schema::hasTable('strategic_pillars')) {
            return;
        }

        $this->backupExistingRecords();
        $this->backupMediaAttachments();

        Schema::table('strategic_pillars', function (Blueprint $table): void {
            if (Schema::hasColumn('strategic_pillars', 'featured_image_id')) {
                $table->dropForeign(['featured_image_id']);
            }
            if (Schema::hasColumn('strategic_pillars', 'code')) {
                $table->dropUnique('strategic_pillars_code_unique');
            }

            $table->dropColumn(array_values(array_filter([
                'code',
                'featured_image_id',
                'is_featured',
            ], static fn (string $column): bool => Schema::hasColumn('strategic_pillars', $column))));
        });

        Schema::table('strategic_pillar_translations', function (Blueprint $table): void {
            if (Schema::hasColumn('strategic_pillar_translations', 'slug')) {
                $table->dropUnique('strategic_pillar_translations_locale_slug_unique');
            }

            $table->dropColumn(array_values(array_filter([
                'slug',
                'short_title',
                'objectives',
                'target_groups',
                'seo_title',
                'seo_description',
            ], static fn (string $column): bool => Schema::hasColumn('strategic_pillar_translations', $column))));
        });

        Schema::dropIfExists('pillar_media');

        $this->restoreTranslationContent();
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::GOALS_BACKUP_TABLE)) {
            return;
        }

        Schema::table('strategic_pillars', function (Blueprint $table): void {
            if (! Schema::hasColumn('strategic_pillars', 'code')) {
                $table->string('code', 4)->nullable()->after('id');
            }
            if (! Schema::hasColumn('strategic_pillars', 'featured_image_id')) {
                $table->foreignId('featured_image_id')->nullable()->after('code');
            }
            if (! Schema::hasColumn('strategic_pillars', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('display_order');
            }
        });

        Schema::table('strategic_pillar_translations', function (Blueprint $table): void {
            foreach (['slug', 'short_title', 'objectives', 'target_groups', 'seo_title', 'seo_description'] as $column) {
                if (! Schema::hasColumn('strategic_pillar_translations', $column)) {
                    $definition = match ($column) {
                        'slug' => $table->string('slug')->nullable()->after('locale'),
                        'short_title', 'seo_title' => $table->string($column)->nullable()->after('locale'),
                        default => $table->text($column)->nullable()->after('locale'),
                    };
                }
            }
        });

        $this->restoreRecords();
        $this->restoreMediaAttachments();

        Schema::table('strategic_pillars', function (Blueprint $table): void {
            $table->string('code', 4)->nullable(false)->change();
            $table->unique('code', 'strategic_pillars_code_unique');
            $table->foreign('featured_image_id')
                ->references('id')
                ->on('media')
                ->nullOnDelete();
        });

        Schema::table('strategic_pillar_translations', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
            $table->unique(['locale', 'slug'], 'strategic_pillar_translations_locale_slug_unique');
        });

        // Rebuilding the parent table to restore its constraints can cascade
        // on SQLite. Reapply the backup after the rebuild on every driver.
        $this->restoreRecords();
        $this->restoreMediaAttachments();

        Schema::dropIfExists(self::MEDIA_BACKUP_TABLE);
        Schema::dropIfExists(self::GOALS_BACKUP_TABLE);
    }

    private function backupExistingRecords(): void
    {
        Schema::dropIfExists(self::GOALS_BACKUP_TABLE);

        Schema::create(self::GOALS_BACKUP_TABLE, function (Blueprint $table): void {
            $table->unsignedBigInteger('goal_id')->primary();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 32)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('code', 4)->nullable();
            $table->unsignedBigInteger('featured_image_id')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('title_ar')->nullable();
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('slug_ar')->nullable();
            $table->string('slug_en')->nullable();
        });

        foreach (DB::table('strategic_pillars')->get() as $goal) {
            $translations = DB::table('strategic_pillar_translations')
                ->where('strategic_pillar_id', $goal->id)
                ->get()
                ->keyBy('locale');

            DB::table(self::GOALS_BACKUP_TABLE)->insert([
                'goal_id' => $goal->id,
                'display_order' => $goal->display_order,
                'status' => $goal->status,
                'published_at' => $goal->published_at,
                'code' => $goal->code ?? null,
                'featured_image_id' => $goal->featured_image_id ?? null,
                'is_featured' => (bool) ($goal->is_featured ?? false),
                'title_ar' => $translations->get('ar')->title ?? null,
                'title_en' => $translations->get('en')->title ?? null,
                'description_ar' => $translations->get('ar')->description ?? null,
                'description_en' => $translations->get('en')->description ?? null,
                'slug_ar' => $translations->get('ar')->slug ?? null,
                'slug_en' => $translations->get('en')->slug ?? null,
            ]);
        }
    }

    private function backupMediaAttachments(): void
    {
        Schema::dropIfExists(self::MEDIA_BACKUP_TABLE);

        Schema::create(self::MEDIA_BACKUP_TABLE, function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('strategic_pillar_id');
            $table->unsignedBigInteger('media_id');
            $table->string('usage', 32)->default('gallery');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        if (! Schema::hasTable('pillar_media')) {
            return;
        }

        DB::table(self::MEDIA_BACKUP_TABLE)->insertUsing(
            ['strategic_pillar_id', 'media_id', 'usage', 'sort_order', 'created_at', 'updated_at'],
            DB::table('pillar_media')
                ->select(['strategic_pillar_id', 'media_id', 'usage', 'sort_order', 'created_at', 'updated_at']),
        );
    }

    /**
     * SQLite rebuilds parent tables when foreign keys are dropped, which can
     * cascade into translation rows. Reapply the backed-up goal copy so the
     * public content survives the cleanup on every supported driver.
     */
    private function restoreTranslationContent(): void
    {
        foreach (DB::table(self::GOALS_BACKUP_TABLE)->get() as $row) {
            foreach (['ar', 'en'] as $locale) {
                $title = (string) ($row->{'title_'.$locale} ?? '');

                if ($title === '') {
                    continue;
                }

                DB::table('strategic_pillar_translations')->updateOrInsert(
                    [
                        'strategic_pillar_id' => $row->goal_id,
                        'locale' => $locale,
                    ],
                    [
                        'title' => $title,
                        'description' => $row->{'description_'.$locale} ?? null,
                        'updated_at' => now(),
                    ],
                );
            }
        }
    }

    private function restoreRecords(): void
    {
        foreach (DB::table(self::GOALS_BACKUP_TABLE)->get() as $row) {
            DB::table('strategic_pillars')->where('id', $row->goal_id)->update([
                'code' => $row->code ?: $this->generatedCode((int) $row->goal_id),
                'featured_image_id' => $row->featured_image_id,
                'is_featured' => (bool) $row->is_featured,
                'status' => $row->status ?? 'draft',
                'published_at' => $row->published_at,
                'display_order' => $row->display_order,
            ]);

            foreach (['ar', 'en'] as $locale) {
                $title = (string) ($row->{'title_'.$locale} ?? '');
                $description = $row->{'description_'.$locale} ?? null;
                $slug = (string) ($row->{'slug_'.$locale} ?? '');

                DB::table('strategic_pillar_translations')->updateOrInsert(
                    [
                        'strategic_pillar_id' => $row->goal_id,
                        'locale' => $locale,
                    ],
                    [
                        'slug' => $slug !== '' ? $slug : 'goal-'.$row->goal_id.'-'.$locale,
                        'title' => $title !== '' ? $title : 'Goal '.$row->goal_id,
                        'short_title' => $title !== '' ? $title : null,
                        'description' => $description,
                        'objectives' => $description,
                        'target_groups' => null,
                        'seo_title' => $title !== '' ? $title : null,
                        'seo_description' => $description,
                        'updated_at' => now(),
                    ],
                );
            }
        }
    }

    private function generatedCode(int $goalId): string
    {
        return 'G'.strtoupper(str_pad(base_convert((string) $goalId, 10, 36), 3, '0', STR_PAD_LEFT));
    }

    private function restoreMediaAttachments(): void
    {
        if (! Schema::hasTable(self::MEDIA_BACKUP_TABLE)) {
            return;
        }

        if (! Schema::hasTable('pillar_media')) {
            Schema::create('pillar_media', function (Blueprint $table): void {
                $table->foreignId('strategic_pillar_id')->constrained('strategic_pillars')->cascadeOnDelete();
                $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
                $table->string('usage', 32)->default('gallery');
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['strategic_pillar_id', 'media_id', 'usage']);
            });
        }

        $pillarIds = DB::table(self::MEDIA_BACKUP_TABLE)
            ->pluck('strategic_pillar_id')
            ->unique()
            ->all();

        if ($pillarIds !== []) {
            DB::table('pillar_media')->whereIn('strategic_pillar_id', $pillarIds)->delete();
        }

        DB::table('pillar_media')->insertUsing(
            ['strategic_pillar_id', 'media_id', 'usage', 'sort_order', 'created_at', 'updated_at'],
            DB::table(self::MEDIA_BACKUP_TABLE)
                ->select(['strategic_pillar_id', 'media_id', 'usage', 'sort_order', 'created_at', 'updated_at']),
        );
    }
};
