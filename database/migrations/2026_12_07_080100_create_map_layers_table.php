<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_layers', function (Blueprint $table): void {
            $table->id();
            $table->string('layer_type', 20)->default('points')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->longText('geojson')->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url')->nullable();
            $table->date('as_of_date')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('map_layer_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_layer_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['map_layer_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_layer_translations');
        Schema::dropIfExists('map_layers');
    }
};
