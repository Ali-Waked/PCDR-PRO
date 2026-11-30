<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->string('title_ar')->nullable();
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('report_type', 32)->default('achieved')->index();
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_default')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('achievement_metrics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_year_id')->constrained('achievement_years')->cascadeOnDelete();
            $table->string('key', 120);
            $table->string('label_ar');
            $table->string('label_en');
            $table->decimal('value', 14, 2)->default(0);
            $table->string('unit_ar')->nullable();
            $table->string('unit_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('icon', 64)->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_visible')->default(true)->index();
            $table->timestamps();

            $table->unique(['achievement_year_id', 'key']);
            $table->index(['achievement_year_id', 'is_visible', 'sort_order'], 'achievement_metrics_public_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_metrics');
        Schema::dropIfExists('achievement_years');
    }
};
