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
        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->string('location', 32)->default('primary');
            $table->string('style', 24)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('open_in_new_tab')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['navigation_menu_id', 'location', 'is_active', 'sort_order'], 'navigation_items_location_sort_index');
        });

        DB::table('navigation_items')->update([
            'sort_order' => DB::raw('display_order'),
        ]);
    }

    public function down(): void
    {
        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->dropIndex('navigation_items_location_sort_index');
            $table->dropColumn(['location', 'style', 'is_active', 'open_in_new_tab', 'sort_order']);
        });
    }
};
