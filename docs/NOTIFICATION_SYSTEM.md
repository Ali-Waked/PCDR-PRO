# PCDR internal notification system

## Overview

The administration platform uses Laravel's native notification infrastructure and the standard `notifications` database table. There is no custom notification table, no Redis/WebSocket/Reverb dependency, no external notification service, and no separate notification permission system.

The reusable pieces are:

- `App\Notifications\Phase5\InAppNotification` — the single safe database payload.
- `App\Services\Phase5\NotificationCenterService` — inbox, unread counts, read actions, preferences, dedupe and delivery audit.
- `App\Services\NotificationDispatcher` — the reusable dispatcher called by workflow services/actions.
- `App\Http\Controllers\Phase5\NotificationController` — Inertia page plus small JSON endpoints.
- `resources/js/Components/Dashboard/NotificationBell.vue` — header bell and dropdown.
- `resources/js/Pages/Phase5/Notifications/Index.vue` — paginated notification center.

The system is intentionally independent of CMS content-management architecture. CMS records only supply a safe internal destination and a permission check; no CMS content is copied into notification payloads.

## Categories and notification types

Categories are configured in `config/phase5.php` under `phase5.notification.categories`.

| Category | Meaning | Current triggers |
|---|---|---|
| `contact` | New public contact message | A `ContactMessage` is stored by the public contact intake. |
| `complaint` | Complaint workflow | New complaint, complaint requiring attention, and complaint status changes. |
| `content` | Editorial workflow | Content submitted for technical review and content published. |
| `system` | Important administrative failures | Audit archive/cleanup failures and other critical administrative operation failures. |
| Phase5 categories | Existing operational workflows | Tasks, workflows, collaborations, documents, accountability, referrals, automations and integrations. |

`system` is mandatory and cannot be disabled in notification preferences. Other categories can be disabled per user through the existing `notifications.preferences` capability.

The following are deliberately **not** notified:

- ordinary CRUD saves, page views and routine navigation;
- institutional approval, ratification or appointment decisions;
- volunteer applications, registration or approval — the volunteering feature has been removed;
- any successful audit archiving or cleanup event.

## Payload structure

`InAppNotification` stores only these keys in the `data` JSON column:

```json
{
  "category": "complaint",
  "priority": "normal",
  "title_key": "notifications_center.complaint_submitted_title",
  "preview_key": "notifications_center.complaint_submitted_preview",
  "resource_type": "complaint",
  "resource_id": 42,
  "url": "/en/cms/complaints",
  "sensitive": false
}
```

- `type` is the Laravel notification type; stable dedupe keys are encoded there.
- `created_at` and `read_at` come from the standard notifications row.
- Titles and previews are translation keys only. No names, emails, subjects, narratives, complaint details, contact details, tokens or raw error messages are stored.
- `url` is always an internal locale-prefixed path, never an external or protocol-relative URL.
- Display translation keys live in `lang/{en,ar}/ui.php` under `notifications_center`.

## Recipient policy

Recipient selection uses the existing `RbacService` and active user state. Platform owners satisfy technical permissions through the existing wildcard behavior.

| Event | Recipients |
|---|---|
| Contact received | Active users with `inquiries.view_all`. |
| Complaint submitted / requires attention | Active users with `complaints.view_all`. |
| Complaint status changed | Assigned user when they have `complaints.view_assigned` or `complaints.view_all`; otherwise active users with `complaints.view_all`. The actor is excluded. |
| Content review requested | Active users with the relevant resource `*.publish` permission. |
| Content published | Active users with the relevant resource `*.view` or `*.update` permission. The actor is excluded. |
| System failure | Active platform owners only. |

If recipient responsibilities are unclear, no sensitive notification is broadcast. The recipient list is bounded by the dispatcher and the existing 50-user cap in `NotificationCenterService`.

## Authorization

- Only the authenticated recipient's own notification rows are queried or updated; all queries are scoped by `notifiable_type`/`notifiable_id`.
- Route access uses the existing `permission:notifications.view` middleware. No new notification permission was introduced.
- Destinations are checked again at presentation time with the existing permissions for the target resource. When permission has been revoked, `url` is returned as `null` rather than exposing an inaccessible link.
- Route middleware on the destination remains the authoritative access boundary; the notification link check is an additional presentation safeguard, not an authorization replacement.

## Dispatch and dedupe

Workflow services/actions call `NotificationDispatcher`; controllers are not the place where notification rules live, except for the single public contact intake call. Each dispatch uses a stable key derived from the event type and record identifier, so job/operation retries do not create duplicate notification rows. `NotificationCenterService::notifyUsers()` checks the dedupe key inside a database transaction before sending.

## UI and polling

- The topbar bell is rendered only for users who have `notifications.view` (or the platform-owner wildcard).
- Unread count is shown on the bell and refreshed by `GET .../notifications/summary` every 45 seconds.
- The summary endpoint returns only `unread_count` and six minimal recent notification items. Full history is never polled.
- Polling is skipped while the browser tab is hidden, restarted when it becomes visible through normal activity, and stopped on logout or unmount. A single interval guard prevents duplicate timers.
- Opening the dropdown refreshes the summary immediately.
- The dropdown supports opening a destination, marking one notification read, marking all read, and opening the notification center.
- The notification center uses server-side pagination (15 per page by default, maximum 50), has empty/loading/error states, and is responsive in RTL and LTR.

JSON endpoints (all behind `permission:notifications.view`):

| Method | Route name | Purpose |
|---|---|---|
| GET | `phase5.notifications.summary` | Unread count and six recent safe items. |
| POST | `phase5.notifications.read-json` | Mark all read; returns the new unread count. |
| POST | `phase5.notifications.read-json-one` | Mark one notification read; returns the new unread count. |

Existing HTML routes for the notification center, preferences and delivery log remain available.

## Retention

Configuration lives in `config/notifications.php`:

- `retention.days` (`NOTIFICATION_RETENTION_DAYS`, default `90`)
- `retention.protected_categories` (`contact`, `complaint`, `content`)
- `retention.schedule_time` (`NOTIFICATION_CLEANUP_TIME`, default `04:00`)

`php artisan notifications:cleanup [--days=N] [--dry-run]` deletes only notifications that are:

1. already read,
2. older than the retention window, and
3. not in a protected active-workflow category.

Unread notifications are never deleted. Contact, complaint and content notifications are retained because they may belong to an active institutional workflow. The command touches only the `notifications` table; audit logs, delivery logs and all other records are untouched. It is scheduled daily with `withoutOverlapping`, `onOneServer` and background execution.

## Testing

`tests/Feature/AdminNotificationSystemTest.php` covers:

- authenticated retrieval and strict isolation between users;
- unread count, mark read and mark all read;
- server-side pagination and summary JSON;
- safe payloads with no personal or sensitive values;
- dispatch for contact, complaint, content and system failure workflows;
- dedupe on repeated dispatch;
- destination URL nulling when permission is missing;
- retention preserving unread and protected-category notifications;
- absence of volunteering notification categories.

Existing Phase5 notification tests continue to run, and the full Laravel suite is executed before release.
