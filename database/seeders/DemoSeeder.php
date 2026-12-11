<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Demo\DemoDatabaseSeeder;
use Illuminate\Database\Seeder;

/**
 * Stable entry point requested for demo data.
 *
 * Delegates to the existing demo seeder workflow so all demo data
 * (including media library and interactive maps) is created through
 * the same guarded, idempotent DemoDatabaseSeeder.
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoDatabaseSeeder::class);
    }
}
