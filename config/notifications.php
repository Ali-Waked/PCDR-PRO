<?php

declare(strict_types=1);

/*
 * Retention for the shared Laravel database notifications table.
 *
 * Only read notifications outside the protected operational categories are
 * eligible. Audit records and every other table are out of scope.
 */
return [
    'retention' => [
        'enabled' => env('NOTIFICATION_RETENTION_ENABLED', true),
        'days' => max(1, (int) env('NOTIFICATION_RETENTION_DAYS', '90')),
        'protected_categories' => ['contact', 'complaint', 'content'],
        'schedule_time' => env('NOTIFICATION_CLEANUP_TIME', '04:00'),
    ],
];
