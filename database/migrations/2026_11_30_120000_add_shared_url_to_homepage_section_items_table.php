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
        if (! Schema::hasColumn('homepage_section_items', 'url')) {
            Schema::table('homepage_section_items', function (Blueprint $table): void {
                $table->string('url', 255)->nullable()->after('numeric_value');
            });
        }

        $pageRegistry = (array) config('cms_structure.pages', []);
        $sectionRegistry = (array) config('cms_structure.sections', []);

        if (Schema::hasTable('website_pages') && $pageRegistry !== []) {
            DB::table('website_pages')
                ->whereNotIn('key', array_keys($pageRegistry))
                ->update(['is_enabled' => false, 'updated_at' => now()]);
        }

        if (Schema::hasTable('homepage_sections') && $sectionRegistry !== []) {
            DB::table('homepage_sections')
                ->whereNotIn('key', array_keys($sectionRegistry))
                ->update(['is_enabled' => false, 'updated_at' => now()]);
        }

        if (! Schema::hasTable('homepage_section_items') || ! Schema::hasTable('homepage_section_item_translations')) {
            return;
        }

        $rows = DB::table('homepage_section_item_translations')
            ->select(['homepage_section_item_id', 'locale', 'url'])
            ->whereNotNull('url')
            ->where('url', '!=', '')
            ->orderBy('homepage_section_item_id')
            ->get()
            ->groupBy('homepage_section_item_id');

        foreach ($rows as $itemId => $translations) {
            $byLocale = [];
            foreach ($translations as $translation) {
                $locale = (string) ($translation->locale ?? '');
                $url = trim((string) ($translation->url ?? ''));
                if ($url !== '') {
                    $byLocale[$locale] = $url;
                }
            }

            if ($byLocale === []) {
                continue;
            }

            $unique = array_values(array_unique($byLocale));
            $shared = $byLocale['ar'] ?? $byLocale['en'] ?? $unique[0];

            // Shared URL is authoritative when all localized values agree or only
            // one value exists. If they differ, preserve the Arabic/primary value
            // as the shared destination and keep localized values in translations
            // for audit/backward compatibility.
            DB::table('homepage_section_items')
                ->where('id', $itemId)
                ->where(function ($query): void {
                    $query->whereNull('url')->orWhere('url', '');
                })
                ->update(['url' => $shared]);

            if (count($unique) === 1) {
                DB::table('homepage_section_item_translations')
                    ->where('homepage_section_item_id', $itemId)
                    ->update(['url' => null]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('homepage_section_items', 'url')) {
            return;
        }

        if (Schema::hasTable('homepage_section_item_translations')) {
            $items = DB::table('homepage_section_items')
                ->select(['id', 'url'])
                ->whereNotNull('url')
                ->where('url', '!=', '')
                ->get();

            foreach ($items as $item) {
                $url = trim((string) ($item->url ?? ''));
                if ($url === '') {
                    continue;
                }

                DB::table('homepage_section_item_translations')
                    ->where('homepage_section_item_id', $item->id)
                    ->where(function ($query): void {
                        $query->whereNull('url')->orWhere('url', '');
                    })
                    ->update(['url' => $url]);
            }
        }

        Schema::table('homepage_section_items', function (Blueprint $table): void {
            $table->dropColumn('url');
        });
    }
};
