<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('humanitarian_indicators', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 60)->default('social_protection')->index(); // social_protection, needs, recovery, etc.
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('value', 120)->nullable();
            $table->string('unit', 60)->nullable();
            $table->string('period', 60)->nullable();
            $table->string('geographic_scope')->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url')->nullable();
            $table->date('as_of_date')->nullable();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->boolean('is_public')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('humanitarian_indicator_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('humanitarian_indicator_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->text('methodology_note')->nullable();
            $table->timestamps();

            $table->unique(['humanitarian_indicator_id', 'locale'], 'humanitarian_indicator_locale_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('humanitarian_indicator_translations');
        Schema::dropIfExists('humanitarian_indicators');
    }
};
