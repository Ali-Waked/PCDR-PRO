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
        if (! Schema::hasTable('map_translations')) {
            return;
        }

        $duplicates = DB::table('map_translations')
            ->select('locale', 'slug', DB::raw('COUNT(*) as aggregate'))
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->groupBy('locale', 'slug')
            ->havingRaw('COUNT(*) > 1')
            ->limit(1)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Cannot add unique map translation slugs: duplicate locale/slug rows exist. Resolve duplicates before rerunning this migration.'
            );
        }

        $indexName = 'map_translations_locale_slug_unique';

        if ($this->indexExists('map_translations', $indexName)) {
            return;
        }

        Schema::table('map_translations', function (Blueprint $table) use ($indexName): void {
            $table->unique(['locale', 'slug'], $indexName);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('map_translations')) {
            return;
        }

        $indexName = 'map_translations_locale_slug_unique';

        if (! $this->indexExists('map_translations', $indexName)) {
            return;
        }

        Schema::table('map_translations', function (Blueprint $table) use ($indexName): void {
            $table->dropUnique($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        return match ($driver) {
            'mysql', 'mariadb' => ! empty($connection->select(
                "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
                [$indexName],
            )),
            'pgsql' => ! empty($connection->select(
                'SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?',
                [$table, $indexName],
            )),
            'sqlite' => ! empty($connection->select(
                "PRAGMA index_list('{$table}')",
            )) && collect($connection->select("PRAGMA index_list('{$table}')"))
                ->contains(fn (object $index): bool => ($index->name ?? null) === $indexName),
            default => false,
        };
    }
};
