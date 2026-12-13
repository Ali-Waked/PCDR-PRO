<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('map_type', 40)->default('intervention_areas')->index();
            $table->string('publication_mode', 20)->default('interactive')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->string('source_name')->nullable();
            $table->string('source_url')->nullable();
            $table->date('collection_date')->nullable();
            $table->date('last_updated_date')->nullable();
            $table->string('verification_status', 30)->default('unverified')->index();
            $table->boolean('is_demo')->default(false)->index();
            $table->boolean('is_public')->default(false)->index();
            $table->boolean('safety_reviewed')->default(false);
            $table->foreignId('static_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('map_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id')->constrained('maps')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->text('caption')->nullable();
            $table->timestamps();

            $table->unique(['map_id', 'locale']);
            $table->index(['locale', 'slug']);
        });

        Schema::table('map_layers', function (Blueprint $table): void {
            $table->foreignId('map_id')->nullable()->after('id')->constrained('maps')->nullOnDelete();
            $table->boolean('is_demo')->default(false)->after('safety_reviewed')->index();
            $table->text('legend')->nullable()->after('geojson');
        });

        Schema::create('map_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id')->constrained('maps')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->string('kind', 20)->default('document')->index();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->unique(['map_id', 'media_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_attachments');

        Schema::table('map_layers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('map_id');
            $table->dropColumn(['is_demo', 'legend']);
        });

        Schema::dropIfExists('map_translations');
        Schema::dropIfExists('maps');
    }
};
