<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_section_items', function (Blueprint $table): void {
            $table->date('event_date')->nullable()->after('motif_key');
            $table->string('album_status', 32)->nullable()->default('upcoming')->after('event_date');
            $table->unsignedBigInteger('strategic_pillar_id')->nullable()->after('album_status');
        });
    }

    public function down(): void
    {
        Schema::table('homepage_section_items', function (Blueprint $table): void {
            $table->dropColumn(['event_date', 'album_status', 'strategic_pillar_id']);
        });
    }
};
