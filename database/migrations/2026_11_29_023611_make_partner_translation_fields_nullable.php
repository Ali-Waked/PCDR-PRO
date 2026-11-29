<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Partners are represented by a logo only. Existing translation values are
     * preserved; the columns simply stop requiring invented display text.
     */
    public function up(): void
    {
        Schema::table('directory_partner_translations', function (Blueprint $table): void {
            $table->string('slug')->nullable()->change();
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('directory_partner_translations', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
            $table->string('name')->nullable(false)->change();
        });
    }
};
