<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('programs')) {
            Schema::table('programs', function (Blueprint $table): void {
                if (! Schema::hasColumn('programs', 'cover_media_id')) {
                    $table->foreignId('cover_media_id')->nullable()
                        ->constrained('media')->nullOnDelete();
                }

                if (! Schema::hasColumn('programs', 'is_featured')) {
                    $table->boolean('is_featured')->default(false)->index();
                }
            });
        }

        if (Schema::hasTable('program_translations')) {
            Schema::table('program_translations', function (Blueprint $table): void {
                foreach ([
                    'objectives' => 'text',
                    'target_groups' => 'text',
                    'activities' => 'text',
                    'expected_results' => 'text',
                    'seo_title' => 'string',
                    'seo_description' => 'text',
                ] as $column => $type) {
                    if (Schema::hasColumn('program_translations', $column)) {
                        continue;
                    }

                    if ($type === 'string') {
                        $table->string($column)->nullable();
                    } else {
                        $table->text($column)->nullable();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('program_translations')) {
            Schema::table('program_translations', function (Blueprint $table): void {
                foreach (['objectives', 'target_groups', 'activities', 'expected_results', 'seo_title', 'seo_description'] as $column) {
                    if (Schema::hasColumn('program_translations', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('programs')) {
            Schema::table('programs', function (Blueprint $table): void {
                if (Schema::hasColumn('programs', 'cover_media_id')) {
                    $table->dropConstrainedForeignId('cover_media_id');
                }

                if (Schema::hasColumn('programs', 'is_featured')) {
                    $table->dropColumn('is_featured');
                }
            });
        }
    }
};
