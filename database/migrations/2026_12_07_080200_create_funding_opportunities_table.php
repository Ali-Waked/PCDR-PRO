<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funding_opportunities', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40)->default('partnership')->index();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('display_order')->default(0)->index();
            $table->string('reference_code', 80)->nullable();
            $table->date('deadline')->nullable()->index();
            $table->string('geographic_scope')->nullable();
            $table->string('donor_name')->nullable();
            // The public amount is a free-text label because precise financial
            // figures must never be published before formal approval.
            $table->string('amount_label')->nullable();
            $table->string('currency', 10)->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('funding_opportunity_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('funding_opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title');
            $table->string('slug');
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->text('eligibility')->nullable();
            $table->text('how_to_apply')->nullable();
            $table->timestamps();

            $table->unique(['funding_opportunity_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funding_opportunity_translations');
        Schema::dropIfExists('funding_opportunities');
    }
};
