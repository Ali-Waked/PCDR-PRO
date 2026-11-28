<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The previous delivery gate lived on each submission email template.
     * Seed the new Website Settings keys from those values so an existing
     * enabled/disabled choice is preserved instead of silently reset.
     *
     * @var array<string, string>
     */
    private const SETTINGS = [
        'email.complaint_confirmation_enabled' => 'complaint_confirmation',
        'email.contact_confirmation_enabled' => 'contact_confirmation',
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::SETTINGS as $key => $templateKey) {
            $active = DB::table('email_templates')
                ->where('key', $templateKey)
                ->value('is_active');

            $value = $active === null ? '1' : ((bool) $active ? '1' : '0');
            $setting = DB::table('website_settings')->where('key', $key)->first();

            if ($setting === null) {
                DB::table('website_settings')->insert([
                    'group' => 'email_automation',
                    'key' => $key,
                    'type' => 'boolean',
                    'is_localized' => false,
                    'is_public' => false,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('website_settings')->where('key', $key)->update([
                'group' => 'email_automation',
                'type' => 'boolean',
                'is_localized' => false,
                'is_public' => false,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('website_settings')
            ->whereIn('key', array_keys(self::SETTINGS))
            ->delete();
    }
};
