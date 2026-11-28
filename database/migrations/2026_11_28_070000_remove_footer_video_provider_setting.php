<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The footer video provider is detected from the administrator-supplied URL.
 * The old manual provider setting is therefore retired; the video URL, titles
 * and visibility setting are preserved unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('website_settings')->where('key', 'footer.video.provider')->delete();
    }

    public function down(): void
    {
        DB::table('website_settings')->insertOrIgnore([
            'key' => 'footer.video.provider',
            'group' => 'footer',
            'type' => 'video_provider',
            'is_public' => true,
            'is_localized' => false,
            'value' => 'youtube',
        ]);
    }
};
