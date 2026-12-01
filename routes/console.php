<?php

declare(strict_types=1);

use App\Console\Commands\AuditCleanupDue;
use App\Console\Commands\CleanupNotifications;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Archive cleanup is intentionally lightweight: it evaluates the configured
 * retention window and dispatches queue jobs. Cleanup never runs inline with
 * the scheduler request.
 *
 * Production must run a scheduler (schedule:work or cron schedule:run) and a
 * dedicated queue worker for the "audit" queue.
 */
Schedule::command(AuditCleanupDue::class)
    ->dailyAt((string) config('audit_archive.schedule.cleanup_time', '03:30'))
    ->withoutOverlapping(60)
    ->onOneServer()
    ->runInBackground()
    ->when((bool) config('audit_archive.enabled', true));

Schedule::command(CleanupNotifications::class)
    ->dailyAt((string) config('notifications.retention.schedule_time', '04:00'))
    ->withoutOverlapping(30)
    ->onOneServer()
    ->runInBackground()
    ->when((bool) config('notifications.retention.enabled', true));
