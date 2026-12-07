<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The editorial foundation migration created a legacy `publications`
        // table before the module was removed. When restoring the module we do
        // not destroy historical rows: the legacy tables are preserved under a
        // `legacy_` prefix and the new, richer schema is created alongside.
        $hasLegacyPublications = Schema::hasTable('publications')
            && Schema::hasColumn('publications', 'category')
            && ! Schema::hasColumn('publications', 'type');

        if ($hasLegacyPublications) {
            if (Schema::hasTable('publication_translations') && ! Schema::hasTable('legacy_publication_translations')) {
                Schema::rename('publication_translations', 'legacy_publication_translations');
            }

            if (! Schema::hasTable('legacy_publications')) {
                Schema::rename('publications', 'legacy_publications');
            }
        }

        if (! Schema::hasTable('publications')) {
            Schema::create('publications', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 60)->index(); // humanitarian_need, needs_assessment, research, policy_paper, periodic_report, annual_report, early_recovery, reconstruction, general
                $table->string('status', 20)->default('draft')->index();
                $table->timestamp('published_at')->nullable()->index();
                $table->date('publication_date')->nullable()->index();
                $table->string('source_name')->nullable();
                $table->string('author_name')->nullable();
                $table->string('geographic_scope')->nullable();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_public')->default(true)->index();
                $table->unsignedInteger('display_order')->default(0)->index();
                $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
                $table->foreignId('file_media_id')->nullable()->constrained('media')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('publication_translations')) {
            Schema::create('publication_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
                $table->string('locale', 5);
                $table->string('title');
                $table->string('slug')->nullable();
                $table->text('summary')->nullable();
                $table->longText('body')->nullable();
                $table->string('external_url')->nullable();
                $table->string('file_label')->nullable();
                $table->string('meta_title')->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamps();

                $table->unique(['publication_id', 'locale'], 'publications_current_translation_locale_unique');
                $table->index(['locale', 'slug'], 'publications_current_translation_slug_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_translations');
        Schema::dropIfExists('publications');
    }
};
