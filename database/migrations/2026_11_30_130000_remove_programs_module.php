<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Forward-only removal of the Programs module.
 *
 * Pillar-based content is preserved in the neutral "areas" homepage section,
 * Projects and all shared media remain untouched, and no data is cascade-deleted.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const PROGRAM_ID_TABLES = [
        'projects',
        'interventions',
        'grant_proposals',
        'results_frameworks',
        'indicators',
        'assessments',
        'operational_reports',
    ];

    public function up(): void
    {
        $this->removeProgramPermissions();
        $this->migrateNavigation();
        $this->migrateHomepage();
        $this->migratePages();

        foreach (self::PROGRAM_ID_TABLES as $table) {
            $this->dropProgramIdColumn($table);
        }

        if (Schema::hasTable('program_translations')) {
            Schema::dropIfExists('program_translations');
        }

        if (Schema::hasTable('programs')) {
            Schema::dropIfExists('programs');
        }
    }

    public function down(): void
    {
        // Intentionally irreversible: Programs were replaced by Projects.
    }

    private function removeProgramPermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')
            ->where('key', 'like', 'programs.%')
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return;
        }

        if (Schema::hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    private function migrateNavigation(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        $existingColumns = array_values(array_filter(
            ['link_value', 'is_enabled', 'is_active'],
            static fn (string $column): bool => Schema::hasColumn('navigation_items', $column),
        ));

        $items = DB::table('navigation_items')
            ->where('link_type', 'internal')
            ->where('link_value', 'programs')
            ->get(['id', 'navigation_menu_id', 'parent_id']);

        foreach ($items as $item) {
            $duplicate = DB::table('navigation_items')
                ->where('navigation_menu_id', $item->navigation_menu_id)
                ->where('link_type', 'internal')
                ->where('link_value', 'projects')
                ->where('id', '<>', $item->id);

            if ($item->parent_id === null) {
                $duplicate->whereNull('parent_id');
            } else {
                $duplicate->where('parent_id', $item->parent_id);
            }

            $updates = $duplicate->exists()
                ? ['is_enabled' => false, 'is_active' => false]
                : ['link_value' => 'projects', 'is_enabled' => true, 'is_active' => true];

            $updates = array_intersect_key($updates, array_flip($existingColumns));

            if ($updates !== []) {
                DB::table('navigation_items')->where('id', $item->id)->update($updates);
            }
        }

        if (! Schema::hasTable('navigation_item_translations')
            || ! Schema::hasColumn('navigation_item_translations', 'label')) {
            return;
        }

        $projectItemIds = DB::table('navigation_items')
            ->where('link_type', 'internal')
            ->where('link_value', 'projects')
            ->pluck('id')
            ->all();

        if ($projectItemIds === []) {
            return;
        }

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $projectItemIds)
            ->whereIn('label', ['Programs & projects', 'Programs'])
            ->update(['label' => 'Projects']);

        DB::table('navigation_item_translations')
            ->whereIn('navigation_item_id', $projectItemIds)
            ->whereIn('label', ['برامجنا ومشاريعنا', 'البرامج'])
            ->update(['label' => 'المشاريع']);
    }

    private function migrateHomepage(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        $hasItems = Schema::hasTable('homepage_section_items');
        $hasSectionTranslations = Schema::hasTable('homepage_section_translations');

        $programsSectionId = DB::table('homepage_sections')->where('key', 'programs')->value('id');
        $areasSectionId = DB::table('homepage_sections')->where('key', 'areas')->value('id');

        if ($programsSectionId !== null) {
            if ($areasSectionId === null) {
                DB::table('homepage_sections')
                    ->where('id', $programsSectionId)
                    ->update(['key' => 'areas']);
                $areasSectionId = $programsSectionId;
            } else {
                if ($hasItems) {
                    $this->moveSectionItems((int) $programsSectionId, (int) $areasSectionId);
                }

                if ($hasSectionTranslations) {
                    DB::table('homepage_section_translations')
                        ->where('homepage_section_id', $programsSectionId)
                        ->delete();
                }

                DB::table('homepage_sections')->where('id', $programsSectionId)->delete();
            }
        }

        if ($hasItems) {
            $programItemIds = DB::table('homepage_section_items')
                ->where('item_type', 'program')
                ->pluck('id')
                ->all();
            $this->deleteItems($programItemIds);
        }

        $interventionsSectionId = DB::table('homepage_sections')->where('key', 'interventions')->value('id');

        if ($interventionsSectionId !== null) {
            $destinationId = $areasSectionId ?? DB::table('homepage_sections')->where('key', 'projects')->value('id');

            if ($hasItems && $destinationId !== null) {
                $sharedItemIds = DB::table('homepage_section_items')
                    ->where('homepage_section_id', $interventionsSectionId)
                    ->where('item_type', '<>', 'program')
                    ->pluck('id')
                    ->all();
                $this->moveItems($sharedItemIds, (int) $destinationId);
            }

            if ($hasItems) {
                $remainingIds = DB::table('homepage_section_items')
                    ->where('homepage_section_id', $interventionsSectionId)
                    ->pluck('id')
                    ->all();
                $this->deleteItems($remainingIds);
            }

            if ($hasSectionTranslations) {
                DB::table('homepage_section_translations')
                    ->where('homepage_section_id', $interventionsSectionId)
                    ->delete();
            }

            DB::table('homepage_sections')->where('id', $interventionsSectionId)->delete();
        }
    }

    private function migratePages(): void
    {
        if (Schema::hasTable('homepage_sections') && Schema::hasColumn('homepage_sections', 'page_key')) {
            DB::table('homepage_sections')
                ->where('page_key', 'areas_of_work')
                ->update(['page_key' => 'projects']);
        }

        if (! Schema::hasTable('website_pages')) {
            return;
        }

        $pageId = DB::table('website_pages')->where('key', 'areas_of_work')->value('id');

        if ($pageId === null) {
            return;
        }

        if (Schema::hasTable('website_page_translations')) {
            DB::table('website_page_translations')->where('website_page_id', $pageId)->delete();
        }

        DB::table('website_pages')->where('id', $pageId)->delete();
    }

    private function moveSectionItems(int|string $sourceId, int|string $targetId): void
    {
        $ids = DB::table('homepage_section_items')
            ->where('homepage_section_id', $sourceId)
            ->pluck('id')
            ->all();

        $this->moveItems($ids, (int) $targetId);
    }

    /**
     * Move item rows without losing their translations; an item key that
     * already exists in the destination is the same content slot and is
     * discarded from the source instead of being duplicated.
     *
     * @param  list<int|string>  $ids
     */
    private function moveItems(array $ids, int $targetId): void
    {
        if ($ids === []) {
            return;
        }

        $existingKeys = DB::table('homepage_section_items')
            ->where('homepage_section_id', $targetId)
            ->pluck('item_key')
            ->all();

        foreach (array_chunk($ids, 200) as $chunk) {
            $duplicates = $existingKeys === []
                ? []
                : DB::table('homepage_section_items')
                    ->whereIn('id', $chunk)
                    ->whereIn('item_key', $existingKeys)
                    ->pluck('id')
                    ->all();

            if ($duplicates !== []) {
                $this->deleteItems($duplicates);
            }

            $moving = array_values(array_diff($chunk, $duplicates));

            if ($moving !== []) {
                DB::table('homepage_section_items')
                    ->whereIn('id', $moving)
                    ->update(['homepage_section_id' => $targetId]);
            }
        }
    }

    /**
     * @param  list<int|string>  $ids
     */
    private function deleteItems(array $ids): void
    {
        if ($ids === [] || ! Schema::hasTable('homepage_section_items')) {
            return;
        }

        foreach (array_chunk($ids, 200) as $chunk) {
            if (Schema::hasTable('homepage_section_item_translations')) {
                DB::table('homepage_section_item_translations')
                    ->whereIn('homepage_section_item_id', $chunk)
                    ->delete();
            }

            DB::table('homepage_section_items')->whereIn('id', $chunk)->delete();
        }
    }

    private function dropProgramIdColumn(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'program_id')) {
            return;
        }

        $foreignKeyNames = [];

        try {
            $foreignKeys = Schema::getForeignKeys($table);

            foreach ($foreignKeys as $foreignKey) {
                $name = $foreignKey['name'] ?? null;

                if (in_array('program_id', $foreignKey['columns'] ?? [], true)
                    && is_string($name)
                    && $name !== '') {
                    $foreignKeyNames[] = $name;
                }
            }
        } catch (Throwable) {
            // Foreign-key discovery is optional; fall back to column-name drops.
        }

        foreach (array_values(array_unique($foreignKeyNames)) as $name) {
            try {
                Schema::table($table, static function (Blueprint $table) use ($name): void {
                    $table->dropForeign($name);
                });
            } catch (Throwable) {
                // The constraint may already be absent on this installation.
            }
        }

        if ($foreignKeyNames === []) {
            try {
                Schema::table($table, static function (Blueprint $table): void {
                    $table->dropForeign(['program_id']);
                });
            } catch (Throwable) {
                // No discoverable foreign key; the column can still be dropped.
            }
        }

        try {
            $indexes = Schema::getIndexes($table);
        } catch (Throwable) {
            $indexes = [];
        }

        foreach ($indexes as $index) {
            if (($index['primary'] ?? false) || ($index['unique'] ?? false)) {
                continue;
            }

            if (! in_array('program_id', $index['columns'] ?? [], true)) {
                continue;
            }

            $name = $index['name'] ?? null;

            if (! is_string($name) || $name === '') {
                continue;
            }

            try {
                Schema::table($table, static function (Blueprint $table) use ($name): void {
                    $table->dropIndex($name);
                });
            } catch (Throwable) {
                // An index may have been removed with its foreign key.
            }
        }

        Schema::table($table, static function (Blueprint $table): void {
            $table->dropColumn('program_id');
        });
    }
};
