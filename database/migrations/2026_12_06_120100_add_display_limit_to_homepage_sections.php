<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('homepage_sections') && ! Schema::hasColumn('homepage_sections', 'display_limit')) {
            Schema::table('homepage_sections', function (Blueprint $table): void {
                $table->unsignedSmallInteger('display_limit')->nullable()->after('display_order');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('homepage_sections') && Schema::hasColumn('homepage_sections', 'display_limit')) {
            Schema::table('homepage_sections', function (Blueprint $table): void {
                $table->dropColumn('display_limit');
            });
        }
    }
};
