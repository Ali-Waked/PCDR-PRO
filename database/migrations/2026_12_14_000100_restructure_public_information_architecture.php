<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aligns existing installations with the approved public information
 * architecture: one Humanitarian Information Center group (maps, reports,
 * projects, programs, indicators) and a Media Center without reports.
 *
 * The migration is idempotent, never deletes navigation history, and keeps
 * administrator-authored labels. Rows that become duplicates are disabled.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $desiredChildren = ['maps', 'reports', 'projects', 'programs', 'indicators'];

    public function up(): void
    {
        $this->reorganizeNavigation();
        $this->renameMapsLabels();
        $this->reassignMediaSections();
        $this->ensureIndicatorsPage();
        $this->flushNavigationCache();
    }

    public function down(): void
    {
        // Content and navigation history are intentionally preserved.
        $this->flushNavigationCache();
    }

    private function reorganizeNavigation(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('navigation_menus')
            || ! DB::getSchemaBuilder()->hasTable('navigation_items')) {
            return;
        }

        $menus = DB::table('navigation_menus')->whereIn('key', ['primary', 'footer'])->get();

        foreach ($menus as $menu) {
            $parent = DB::table('navigation_items')
                ->where('navigation_menu_id', $menu->id)
                ->whereNull('parent_id')
                ->where('link_type', 'internal')
                ->where('link_value', 'information_center')
                ->first();

            if ($parent === null) {
                continue;
            }

            foreach ($this->desiredChildren as $order => $key) {
                $candidates = DB::table('navigation_items')
                    ->where('navigation_menu_id', $menu->id)
                    ->where('link_type', 'internal')
                    ->where('link_value', $key)
                    ->orderByRaw('CASE WHEN parent_id = ? THEN 0 ELSE 1 END', [$parent->id])
                    ->orderBy('id')
                    ->get();

                if ($candidates->isEmpty()) {
                    continue;
                }

                $canonical = $candidates->first();

                DB::table('navigation_items')->where('id', $canonical->id)->update([
                    'parent_id' => $parent->id,
                    'is_enabled' => true,
                    'is_active' => true,
                    'sort_order' => $order,
                    'display_order' => $order,
                ]);

                $duplicates = $candidates->slice(1)->pluck('id')->all();

                if ($duplicates !== []) {
                    DB::table('navigation_items')->whereIn('id', $duplicates)->update([
                        'is_enabled' => false,
                        'is_active' => false,
                    ]);
                }
            }
        }
    }

    private function renameMapsLabels(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('navigation_item_translations')) {
            return;
        }

        $ids = DB::table('navigation_items')
            ->where('link_type', 'internal')
            ->where('link_value', 'maps')
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return;
        }

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $ids)
            ->where('label', 'الخرائط والبيانات المكانية')
            ->update(['label' => 'الخرائط والبدائل المكانية']);

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $ids)
            ->where('label', 'Maps & Spatial Data')
            ->update(['label' => 'Maps & Spatial Alternatives']);
    }

    private function reassignMediaSections(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('homepage_sections')) {
            return;
        }

        DB::table('homepage_sections')
            ->where('key', 'media_news')
            ->where('page_key', 'media_center')
            ->update(['page_key' => 'media_news']);

        DB::table('homepage_sections')
            ->where('key', 'media_albums')
            ->where('page_key', 'media_center')
            ->update(['page_key' => 'media_albums']);
    }

    private function ensureIndicatorsPage(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('website_pages')
            || ! DB::getSchemaBuilder()->hasTable('website_page_translations')) {
            return;
        }

        $definition = config('cms_structure.pages.indicators');

        if (! is_array($definition)) {
            return;
        }

        $existing = DB::table('website_pages')->where('key', 'indicators')->first();

        if ($existing === null) {
            $id = DB::table('website_pages')->insertGetId([
                'key' => 'indicators',
                'path' => $definition['path'],
                'is_enabled' => true,
                'display_order' => $definition['order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $id = $existing->id;
        }

        foreach ((array) config('website.locales', ['ar', 'en']) as $locale) {
            $translation = DB::table('website_page_translations')
                ->where('website_page_id', $id)
                ->where('locale', $locale)
                ->first();

            if ($translation !== null) {
                continue;
            }

            DB::table('website_page_translations')->insert([
                'website_page_id' => $id,
                'locale' => $locale,
                'name' => $definition['label'][$locale] ?? null,
                'seo_title' => $definition['label'][$locale] ?? null,
                'seo_description' => config('website.description.'.$locale),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function flushNavigationCache(): void
    {
        foreach ((array) config('website.locales', ['ar', 'en']) as $locale) {
            Cache::forget("website.navigation.{$locale}");
        }

        Cache::forget('pcdr:navigation');
    }
};
