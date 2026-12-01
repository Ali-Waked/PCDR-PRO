# Phase 5 Notification Preferences Page Removal

## Why the page existed

`/{locale}/operations/phase5/notifications/preferences` was a standalone Inertia page backed by per-category/per-channel `enabled`, `digest` and `quiet_start/end` values.

## What was redundant

- `digest` and `quiet_start/end` were stored, validated and displayed, but no delivery code consumed them.
- The standalone page duplicated notification management that belongs in the notification center.
- Channel choices included SMS and WhatsApp, which are not approved notification channels.

## Final state

The preference system is fully removed from the runtime path:

- Standalone `GET/PUT /operations/phase5/notifications/preferences` routes are gone.
- `NotificationController::preferences()`/`updatePreferences()` and `UpdateNotificationPreferencesRequest` are gone.
- `resources/js/Pages/Phase5/Notifications/Preferences.vue` and the integrated preference matrix are gone.
- `notifications.preferences` permission and preference activity mapping are gone.
- Delivery-log routes and UI are gone.
- `ExternalNotificationDispatcher`, adapters, `DispatchExternalNotificationJob` and `Phase5Mail` are gone.
- The `external_channels_enabled` gate and its environment key are gone.

`NotificationCenterService` remains database-only and always writes to the Laravel `notifications` table. Unknown historical categories and priorities are normalized to `system` and `normal` when presented.

## Database impact

No migration was added. The `notification_preferences` and `notification_deliveries` tables, models and migrations remain for compatibility with existing data, but the application no longer reads, writes or exposes them through the notification center.

## Tests and build

`tests/Feature/Phase5CommunicationAutomationTest.php` asserts that the notification index exposes only inbox props, preference and delivery routes return 404, payloads stay safe, database delivery creates no `notification_deliveries` rows, and mark-read remains user-scoped.

See `docs/NOTIFICATION_SYSTEM_SIMPLIFICATION.md` for the approved scenarios and verification scope.
