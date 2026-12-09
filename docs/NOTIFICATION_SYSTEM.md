# PCDR internal notification system

## Overview

The platform uses Laravel's native notification infrastructure and the standard `notifications` database table. There is no custom notification table, no Redis/WebSocket/Reverb dependency and no external notification service.

The approved channels are `database` and `mail`. A detailed change record is in `docs/NOTIFICATION_SYSTEM_SIMPLIFICATION.md`.

The reusable pieces are:

- `App\Notifications\Phase5\InAppNotification` — the single safe database payload.
- `App\Services\Phase5\NotificationCenterService` — inbox, unread counts, read actions, dedupe and presentation.
- `App\Services\NotificationDispatcher` — reusable dispatcher called by workflow services/actions.
- `App\Http\Controllers\Phase5\NotificationController` — Inertia page plus small JSON endpoints.
- `resources/js/Components/Dashboard/NotificationBell.vue` — header bell and dropdown.
- `resources/js/Pages/Phase5/Notifications/Index.vue` — paginated notification center.

## Approved email scenarios

| Scenario | Database | Mail | Owner |
| --- | --- | --- | --- |
| Contact message submitted | Yes | Yes | `InquiryMailService`, `NotificationDispatcher` |
| Complaint submitted | Yes | Yes | `ComplaintNotificationService`, `NotificationDispatcher` |
| Secure invitation | No | Yes | `UserInvitationNotification` with Laravel password broker |
| Laravel password reset | No | Yes | `ResetPasswordNotification` with Laravel password broker |

Complaint intake mail is addressed to `contact.complaints_email`, falling back to `config('email.internal_notification_recipient')`. Missing or invalid recipients and mail failures are logged without blocking the public submission.

Invitations use an expiring, single-use password-reset token. No plaintext password is stored in or sent with the invitation. The legacy administrator-supplied password path remains for compatibility.

## Categories

Categories are configured in `config/phase5.php` under `phase5.notification.categories`: `contact`, `complaint`, `content` and `system`. Unknown historical categories are normalized to `system` when presented. Preferences are no longer collected or consumed; database notifications are always delivered to the selected active users.

The following are deliberately **not** notified:

- ordinary CRUD saves, page views and routine navigation;
- institutional approval, ratification or appointment decisions;
- volunteer applications, registration or approval;
- successful audit archiving or cleanup events.

`HandlePhase5Event` no longer emits notifications; it only fans events out to automations and webhooks.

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
  "url": "/en/cms/inquiries",
  "sensitive": false
}
```

- `type` is the Laravel notification type; stable dedupe keys are encoded there.
- `created_at` and `read_at` come from the standard notifications row.
- Titles and previews are translation keys only. No names, emails, subjects, narratives, complaint details, contact details, tokens or raw error messages are stored.
- `url` is always an internal locale-prefixed path, never an external or protocol-relative URL.
- Display translation keys live in `lang/{en,ar}/ui.php` under `notifications_center`.

## Recipient policy

Recipient selection uses the existing `RbacService` and active user state. Platform owners satisfy technical permissions through existing wildcard behavior.

| Event | Recipients |
| --- | --- |
| Contact received | Active users with `inquiries.view_all`. |
| Complaint submitted / requires attention | Active users with `complaints.view_all`. |
| Complaint status changed | Assigned user when they have `complaints.view_assigned` or `complaints.view_all`; otherwise active users with `complaints.view_all`. The actor is excluded. |
| Content review requested | Active users with the relevant resource `*.publish` permission. |
| Content published | Active users with the relevant resource `*.view` or `*.update` permission. The actor is excluded. |
| System failure | Active platform owners only. |

If recipient responsibilities are unclear, no sensitive notification is broadcast. Recipient lists are bounded by the dispatcher and the existing 50-user cap.

## Authorization

- Only the authenticated recipient's own notification rows are queried or updated; all queries are scoped by `notifiable_type`/`notifiable_id`.
- Route access uses `permission:notifications.view`. No notification preference permission exists.
- Destination permissions are rechecked at presentation time. Revoked permissions return `url = null` rather than exposing an inaccessible link.
- Route middleware on the destination remains the authoritative access boundary.

## Dispatch and dedupe

Workflow services/actions call `NotificationDispatcher`; controllers are not the place where notification rules live, except for the single public contact intake call. Each dispatch uses a stable key derived from the event type and record identifier, so job/operation retries do not create duplicate rows. `NotificationCenterService::notifyUsers()` checks the dedupe key inside a database transaction before sending.

## UI and polling

- The topbar bell is rendered only for users who have `notifications.view` (or the platform-owner wildcard).
- Unread count is shown on the bell and refreshed by `GET .../notifications/summary` every 45 seconds.
- The summary endpoint returns only `unread_count` and six minimal recent items. Full history is never polled.
- Polling is skipped while the browser tab is hidden and stopped on logout or unmount.
- Opening the dropdown refreshes the summary immediately and supports mark-one, mark-all and opening the center.
- The notification center uses server-side pagination (15 per page by default, maximum 50), has empty/loading/error states, and is responsive in RTL and LTR.

JSON endpoints (all behind `permission:notifications.view`):

| Method | Route name | Purpose |
| --- | --- | --- |
| GET | `phase5.notifications.summary` | Unread count and six recent safe items. |
| POST | `phase5.notifications.read-json` | Mark all read; returns the new unread count. |
| POST | `phase5.notifications.read-json-one` | Mark one notification read; returns the new unread count. |

Preference and delivery-log routes have been removed.

## Retention

Configuration lives in `config/notifications.php`:

- `retention.days` (`NOTIFICATION_RETENTION_DAYS`, default `90`)
- `retention.protected_categories` (`contact`, `complaint`, `content`)
- `retention.schedule_time` (`NOTIFICATION_CLEANUP_TIME`, default `04:00`)

`php artisan notifications:cleanup [--days=N] [--dry-run]` deletes only notifications that are already read, older than the retention window, and not in a protected active-workflow category. Unread notifications and protected categories are never deleted.

## Testing

`tests/Feature/AdminNotificationSystemTest.php` covers authenticated retrieval, strict user isolation, unread counts, read actions, pagination, summary JSON, safe payloads, dedupe, destination nulling and retention. The focused tests listed in the simplification document cover complaint mail, invitations, password reset and audit settings removal.

## Volunteer application notifications

- A valid public volunteer application submission creates an in-app notification for active users with `volunteer_applications.view` (RBAC; no hardcoded emails).
- Dispatch happens after the application is saved (after transaction) via `NotificationDispatcher::volunteerApplicationReceived()`; failures are logged and never invalidate the saved application.
- Destination: `cms.volunteer-applications.show` for the specific application (resource-aware route parameter). Dedupe key: `volunteer_application:received:{id}`.
- Optional automatic internal email is controlled only by `email.volunteer_application_notification_enabled` (Website Settings, `email_automation` group, default **disabled** when unset). It uses the existing email template/log infrastructure and is independent from in-app notifications and from complaint/contact confirmation emails.
- Unified Inquiries integration is non-duplicating: the CMS Inquiries page includes a Volunteer Applications tab for triage, while the existing volunteer application detail/update routes remain the source of truth.
