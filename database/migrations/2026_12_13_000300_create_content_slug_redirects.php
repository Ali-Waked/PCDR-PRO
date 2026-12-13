<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_slug_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('content_type', 80);
            $table->string('content_id', 64);
            $table->string('locale', 8);
            $table->string('path', 2048)->unique();
            $table->string('target_path', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamps();

            $table->index(['content_type', 'content_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_slug_redirects');
    }
};
