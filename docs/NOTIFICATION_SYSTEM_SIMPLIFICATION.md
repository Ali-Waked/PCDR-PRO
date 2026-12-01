# Notification system simplification

Status: implemented
Scope: notification channels, notification scenarios, notification center, secure invitations, and audit archive automation settings

## 1. Approved channels

The application now uses only two notification channels:

| Channel | Use |
| --- | --- |
| `database` | The shared Laravel `notifications` table, rendered by the notification bell and notification center. |
| `mail` | Institutional email through the existing mail system and shared email design system. |

`config('phase5.notification.channels')` is the single source of truth for these values. SMS and WhatsApp were removed as notification channels. The public `social.whatsapp` contact link and `ContactChannelMapper` are unrelated contact features and remain unchanged.

Removed runtime pieces:

- `ExternalNotificationAdapter`, `MailNotificationAdapter`, `DisabledNotificationAdapter` and `ExternalNotificationDispatcher`.
- `DispatchExternalNotificationJob` and `Phase5Mail`.
- The `external_channels_enabled` gate and `PHASE5_EXTERNAL_CHANNELS_ENABLED` configuration key.
- Category/channel preference routes, requests, controller actions and UI.
- `notifications.preferences` permission and preference activity mapping.
- Delivery-log routes and UI.

The historical `notification_preferences` and `notification_deliveries` tables, models and migrations remain for compatibility with existing data. They are no longer written to or exposed by the runtime notification center.

## 2. Approved scenarios

| Scenario | Database inbox | Email | Recipient source |
| --- | --- | --- | --- |
| Contact message submitted | Yes | Yes | Inbox users with `inquiries.view_all`; internal mail uses `config('email.internal_notification_recipient')`. |
| Complaint submitted | Yes | Yes | Inbox users with `complaints.view_all`; staff notice uses staff recipients; configured inbox uses `contact.complaints_email` with the same config fallback. |
| Secure invitation | No | Yes | New user's email address. |
| Laravel password reset | No | Yes | Existing user's email address. |

`InquiryMailService` and `ComplaintNotificationService` own the contact and complaint email flows. Invitations and password resets use Laravel's password broker through `UserInvitationNotification` and `ResetPasswordNotification`. All four mail messages use the shared `EmailMessagePresenter` layout, with localized English and Arabic copy and correct RTL/LTR direction.

A missing configured inbox, recipient lookup failure or mail transport failure is logged and never blocks the public submission. The public response stays unchanged.

## 3. Notification center

`App\Services\Phase5\NotificationCenterService` is database-only:

- reads and updates only the authenticated user's rows in `notifications`;
- reports an accurate unread count;
- presents translation-key titles, previews, dates and internal destination links;
- supports mark-one, mark-all and server-side pagination;
- normalizes unknown categories to `system` and unknown priorities to `normal` so historical rows remain renderable;
- rechecks destination permissions before exposing a link.

The index request accepts only `category`, `priority`, `unread`, `from`, `to`, `page` and `per_page`. Preference, channel and delivery-log request fields have been removed.

The Vue page shows only the approved categories (`contact`, `complaint`, `content`, `system`) and technical channel names are never rendered. It includes an empty state, loading/error states, RTL/LTR labels and responsive table styling.

`HandlePhase5Event` no longer creates notifications. It continues to fan safe events out to automations and webhooks.

## 4. Secure invitations

Creating a user without a password creates an `inactive`, unverified account with a random unusable password hash. No administrator-supplied plaintext password is included in the invitation email.

The invitation uses `Password::broker()->sendResetLink()` with `UserInvitationNotification`. The token comes from Laravel's password-reset token repository, so it:

- expires after the configured `auth.passwords.users.expire` lifetime (60 minutes by default);
- is deleted after a successful reset, making the link single-use;
- activates the account, marks the email verified and records `auth.invitation_accepted`.

Failure to send the invitation is logged with a stable log key and does not roll back account creation. The legacy administrator-supplied password path remains available for compatibility and preserves the previous active/verified behavior.

## 5. Audit archive automation settings removed

The dedicated `AuditArchiveAutomationService`, `CheckAuditArchiveAutomation` command, schedule registration and seven `audit_automation.*` Website Settings keys were removed. CMS settings and the audit archive page no longer expose an automation status section, and the operator runbook no longer documents the retired due-check command.

Preserved functionality:

- manual archive creation and `GenerateAuditArchiveJob`;
- audit archive status transitions and retention;
- `pcdr:audit:cleanup-due` and its daily schedule;
- audit logging, lifecycle notifications and historical archives.

## 6. Compatibility notes

- No schema migration was added. Historical preference and delivery rows are left untouched.
- Social WhatsApp settings are contact channels, not notification channels.
- Phase5 destination route and permission mappings remain only to render links for historical database notifications.
- `system` and `content` database notifications remain available for active administrative workflows; the four scenarios above are the approved email-producing flows.

## 7. Verification

Relevant coverage lives in:

- `tests/Feature/Phase5CommunicationAutomationTest.php`
- `tests/Feature/AdminNotificationSystemTest.php`
- `tests/Feature/EmailDesignSystemTest.php`
- `tests/Feature/ComplaintFlowTest.php`
- `tests/Feature/UserManagementWorkflowTest.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/AuditArchiveManagementTest.php`
- `tests/Feature/HomepageBackendIntegrationTest.php`

Run `vendor/bin/pint --dirty --format agent`, the targeted PHPUnit suites, frontend tests and `npm run build` before release.
