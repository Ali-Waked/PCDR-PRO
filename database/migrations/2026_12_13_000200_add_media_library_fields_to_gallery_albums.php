<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table): void {
            $table->string('category', 40)->default('community_support')->after('slug')->index();
            $table->string('media_format', 20)->default('photo')->after('category')->index();
            $table->unsignedInteger('display_order')->default(0)->after('status')->index();
            $table->boolean('is_demo')->default(false)->after('display_order')->index();
        });
    }

    public function down(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table): void {
            $table->dropColumn(['category', 'media_format', 'display_order', 'is_demo']);
        });
    }
};
