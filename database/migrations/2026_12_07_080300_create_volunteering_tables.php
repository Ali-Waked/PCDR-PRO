<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_opportunities', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->string('location')->nullable();
            $table->string('commitment')->nullable();
            $table->date('deadline')->nullable()->index();
            $table->unsignedSmallInteger('slots')->nullable();
            $table->boolean('is_remote')->default(false);
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('volunteer_opportunity_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->string('slug');
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->timestamps();

            $table->unique(['volunteer_opportunity_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('volunteer_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_opportunity_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->uuid('reference')->unique();
            $table->string('locale', 8)->default('ar');
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->string('city')->nullable();
            $table->string('age_group', 40)->nullable();
            $table->string('availability')->nullable();
            $table->text('motivation');
            $table->timestamp('consent_at');
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('internal_note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
        Schema::dropIfExists('volunteer_opportunity_translations');
        Schema::dropIfExists('volunteer_opportunities');
    }
};
