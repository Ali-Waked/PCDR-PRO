<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_terms', function (Blueprint $table): void {
            $table->id();
            $table->smallInteger('start_year');
            $table->smallInteger('end_year');
            $table->boolean('is_current')->default(false);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('status', 16)->default('draft');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['start_year', 'end_year']);
            $table->index(['status', 'sort_order']);
        });

        Schema::create('board_term_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_term_id')->constrained('board_terms')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['board_term_id', 'locale']);
        });

        Schema::create('board_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_term_id')->constrained('board_terms')->restrictOnDelete();
            $table->string('slug');
            $table->string('position', 32);
            $table->string('position_label_ar')->nullable();
            $table->string('position_label_en')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->smallInteger('member_since')->nullable();
            $table->integer('sort_order')->default(0);
            $table->json('social_links')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('show_contact')->default(false);
            $table->boolean('consent_obtained')->default(false);
            $table->date('consent_date')->nullable();
            $table->text('consent_note')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->text('lead_ar')->nullable();
            $table->text('lead_en')->nullable();
            $table->longText('bio_ar')->nullable();
            $table->longText('bio_en')->nullable();
            $table->string('qualification_ar')->nullable();
            $table->string('qualification_en')->nullable();
            $table->string('current_job_ar')->nullable();
            $table->string('current_job_en')->nullable();
            $table->string('seo_title_ar')->nullable();
            $table->string('seo_title_en')->nullable();
            $table->text('seo_description_ar')->nullable();
            $table->text('seo_description_en')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['board_term_id', 'status', 'sort_order']);
            $table->unique(['board_term_id', 'slug']);
        });

        Schema::create('board_member_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('board_member_id')->constrained('board_members')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('name');
            $table->string('position_label')->nullable();
            $table->text('lead')->nullable();
            $table->longText('bio')->nullable();
            $table->string('qualification')->nullable();
            $table->string('current_job')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->timestamps();

            $table->unique(['board_member_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_member_translations');
        Schema::dropIfExists('board_members');
        Schema::dropIfExists('board_term_translations');
        Schema::dropIfExists('board_terms');
    }
};
