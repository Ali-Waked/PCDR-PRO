# Audit Archives Operations and Deployment

Status: implemented operator runbook
Audience: platform operators, deployment engineers and on-call maintainers
Applies to: `GenerateAuditArchiveJob`, `pcdr:audit:cleanup-due` and the audit archive UI

## 1. Runtime model

HTTP requests never generate archives. `POST /{locale}/admin/audit-archives` creates a durable `pending` row and dispatches `App\Jobs\GenerateAuditArchiveJob` to the `audit` queue. Archive generation is manual from the audit archive page; the retired automatic monthly archive checker is no longer scheduled or configurable.

The remaining scheduled operation is retention cleanup. It evaluates the configured retention window and dispatches cleanup work without building archives inline.

Two long-running pieces are required in production:

1. A scheduler invocation at least once per minute.
2. A queue worker consuming the `audit` queue with a timeout longer than the job timeout.

The archive job declares `$tries = 3`, `$timeout = 540` seconds and `$uniqueFor = 600` seconds. The worker timeout below is intentionally slightly longer than the job timeout.

## 2. Required commands

### Scheduler cron

```cron
* * * * * php artisan schedule:run >> /dev/null 2>&1
```

`pcdr:audit:cleanup-due` runs daily at the configured cleanup time with `withoutOverlapping`, `onOneServer()` and background execution. Laravel's `schedule:run` must be called every minute so that daily slot is evaluated.

### Queue worker

```bash
php artisan queue:work database --queue=audit --tries=3 --timeout=600
```

Run this under Supervisor/systemd in production. Do not rely on `queue:work --stop-when-empty` for archive jobs. If the default database queue connection is changed, keep the `database` argument aligned with `QUEUE_CONNECTION`.

### Manual commands

```bash
php artisan pcdr:audit:cleanup-due
php artisan schedule:list
php artisan route:list --name=audit-archives
```

Create archives from the admin UI. Failed archives can be retried or verified after inspecting a valid file; verified and pruned archives are final except for retention cleanup.

## 3. Environment variables

The default queue connection is `database` and the default archive queue name is `audit`. No Redis is required.

```dotenv
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=660

PCDR_AUDIT_QUEUE_CONNECTION=
PCDR_AUDIT_QUEUE_NAME=audit
PCDR_AUDIT_ARCHIVE_DISK=private
PCDR_AUDIT_ARCHIVE_PATH=audit-archives

PCDR_AUDIT_EXPORT_SCHEMA_VERSION=1.0
PCDR_AUDIT_EXPORT_BATCH_SIZE=500
PCDR_DEPLOY_VERSION=
PCDR_DEPLOY_COMMIT=

PCDR_AUDIT_LIFECYCLE_EMAILS=
PCDR_AUDIT_RETENTION_ENABLED=false
PCDR_AUDIT_RETENTION_MONTHS=
PCDR_AUDIT_RETENTION_REQUIRE_DRY_RUN=true
PCDR_AUDIT_RETENTION_MIN_ARCHIVE_AGE_DAYS=7
PCDR_AUDIT_CLEANUP_BATCH_SIZE=500
PCDR_AUDIT_CLEANUP_WINDOW_START=01:00
PCDR_AUDIT_CLEANUP_WINDOW_END=05:00
PCDR_AUDIT_CLEANUP_TIME=03:30
```

`DB_QUEUE_RETRY_AFTER=660` is required because Laravel's default database `retry_after` is 90 seconds, which is shorter than the 540-second job timeout and would allow duplicate processing.

`PCDR_AUDIT_QUEUE_CONNECTION` may be left empty to use `QUEUE_CONNECTION`. If set, it must match the connection passed to `queue:work`.

The private disk must be writable and must not be publicly served. The download endpoint streams through PHP with `Cache-Control: no-store, private` and `X-Content-Type-Options: nosniff`.

## 4. Website Settings catalogue

The dedicated archive automation Website Settings keys and the CMS automation status section were removed. Archive creation, status transitions, lifecycle notifications, audit logs, retention and historical archives are unchanged.

Private email automation switches remain in Website Settings under `email_automation`. They are marked `public => false` and excluded from `SiteSettings::publicValues()`.

## 5. Verification and failure handling

`GenerateAuditArchiveJob::handle()` calls `AuditArchiveService::processArchive()`. It:

1. locks the archive row;
2. verifies the month and expected attempt;
3. transitions `pending → processing`;
4. exports CSV/JSONL, writes the manifest, builds the ZIP and inspects checksums and row counts;
5. stores the ZIP on the private disk;
6. marks source events archived and transitions to `verified` in one transaction;
7. records lifecycle notifications.

Any exception transitions to `failed`, records the error and notifies owners. `failed()` on the job is idempotent: if `processArchive()` already recorded the failure, only the error text is refreshed; no duplicate notification is sent. Verified and pruned archives are never failed by a late job callback.

Central status rules are enforced in `AuditArchiveStatusService`: `verified → processing` and `pruned → verified` are rejected. Retention uses the same service for `verified → pruned`.

## 6. Deployment checklist

1. Run `php artisan migrate` and confirm `audit_archives` has `source`, `format`, `operation_key`, `queued_at`, `started_at`, `finished_at` and `failed_at`, plus `audit_archive_status_transitions`.
2. Run `php artisan config:clear && php artisan config:cache`.
3. Set the environment values above, especially `DB_QUEUE_RETRY_AFTER=660`.
4. Start the `audit` queue worker under a process supervisor.
5. Install the cron entry for `schedule:run`.
6. Confirm `php artisan schedule:list` shows `pcdr:audit:cleanup-due` daily and no automatic archive checker.
7. Confirm `php artisan route:list --name=audit-archives` lists index, store, show, update, download, transition and verify routes.
8. Log in as an administrator, open **Audit archives**, read the blue info alert, open **Help / User guide** and queue a test archive for the previous complete month.
9. Watch the queue worker log until the row becomes `verified`, then download once and confirm the `audit_archives.download` audit event.

## 7. Troubleshooting

| Symptom | Check |
| --- | --- |
| Rows stay `pending` | Worker not running, wrong queue name, or failed connection. Check `queue:work --queue=audit`. |
| Rows stay `processing` | Worker timeout below 540 seconds, or job killed before verification. Check `DB_QUEUE_RETRY_AFTER=660` and worker logs. |
| Repeated duplicate attempts | `retry_after` shorter than the job timeout, or multiple workers on the same period. Job uniqueness lasts 600 seconds. |
| No archive was created | Automatic scheduling was removed; create the archive from the audit archive page. |
| Download refused | Status is not `verified`, file missing from private disk, or checksum/manifest mismatch. Open **View details** for the recorded error. |
| Settings not visible in CMS | User lacks `settings.view`; private settings never reach the public site payload. |
