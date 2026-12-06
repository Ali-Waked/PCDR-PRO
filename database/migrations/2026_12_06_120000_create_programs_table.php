<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('programs')) {
            Schema::create('programs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('strategic_pillar_id')
                    ->nullable()
                    ->constrained('strategic_pillars')
                    ->nullOnDelete();
                $table->string('status', 32)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->unsignedInteger('display_order')->default(0);
                $table->softDeletes();
                $table->timestamps();

                $table->index(['status', 'published_at']);
                $table->index('display_order');
            });
        }

        if (! Schema::hasTable('program_translations')) {
            Schema::create('program_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
                $table->string('locale', 8);
                $table->string('slug');
                $table->string('title');
                $table->text('summary')->nullable();
                $table->timestamps();

                $table->unique(['program_id', 'locale']);
                $table->unique(['locale', 'slug']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('program_translations');
        Schema::dropIfExists('programs');
    }
};
