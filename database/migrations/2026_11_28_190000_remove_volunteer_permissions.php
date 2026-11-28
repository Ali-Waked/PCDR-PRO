<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Forward-only cleanup of volunteering-only permission definitions.
 *
 * Historical volunteering submissions and their tables are deliberately left
 * untouched. Only the unused RBAC keys and their role assignments are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')
            ->where('key', 'like', 'volunteers.%')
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

    public function down(): void
    {
        // Intentionally irreversible: the volunteer capability was removed.
    }
};
