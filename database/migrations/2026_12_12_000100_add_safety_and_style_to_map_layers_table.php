<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_layers', function (Blueprint $table): void {
            $table->boolean('safety_reviewed')->default(false)->after('is_public');
            $table->string('style_color', 20)->nullable()->after('safety_reviewed');
            $table->unsignedTinyInteger('style_opacity')->nullable()->after('style_color');
        });

        // Existing published/public layers were already reviewed by publication flow.
        DB::table('map_layers')
            ->where(function ($query): void {
                $query->where('status', 'published')->orWhere('is_public', true);
            })
            ->update(['safety_reviewed' => true]);
    }

    public function down(): void
    {
        Schema::table('map_layers', function (Blueprint $table): void {
            $table->dropColumn(['safety_reviewed', 'style_color', 'style_opacity']);
        });
    }
};
