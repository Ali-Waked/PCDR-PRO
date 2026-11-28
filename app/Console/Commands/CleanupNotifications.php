<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('notifications:cleanup {--days= : Override the configured retention window in days} {--dry-run : Report eligible notifications without deleting them}')]
#[Description('Delete read, non-protected database notifications outside the retention window')]
final class CleanupNotifications extends Command
{
    public function handle(): int
    {
        $configuredDays = (int) config('notifications.retention.days', 90);
        $optionDays = $this->option('days');
        $days = $optionDays === null ? $configuredDays : (int) $optionDays;

        if ($days < 1) {
            $this->error('The retention window must be at least one day.');

            return self::FAILURE;
        }

        /** @var list<string> $protectedCategories */
        $protectedCategories = array_values(array_filter(
            (array) config('notifications.retention.protected_categories', []),
            static fn (mixed $category): bool => is_string($category) && $category !== '',
        ));

        $cutoff = now()->subDays($days);
        $query = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('created_at', '<', $cutoff)
            ->where(static function ($query) use ($protectedCategories): void {
                $query->whereNull('data->category');

                if ($protectedCategories !== []) {
                    $query->orWhereNotIn('data->category', $protectedCategories);
                }
            });

        $eligible = (clone $query)->count();

        if ((bool) $this->option('dry-run')) {
            $this->info("Dry run: {$eligible} read notification(s) are eligible for deletion.");

            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} of {$eligible} eligible read notification(s).");

        return self::SUCCESS;
    }
}
