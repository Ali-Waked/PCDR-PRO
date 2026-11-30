# Phase 5 Notification Preferences Page Removal

## Why the page existed

`/{locale}/operations/phase5/notifications/preferences` provided a standalone Inertia page for Phase 5 notification preferences. It was backed by:

- Routes: `GET/PUT /operations/phase5/notifications/preferences` in `routes/phase5.php`
- Controller: `App\Http\Controllers\Phase5\NotificationController::preferences/updatePreferences`
- Request: `App\Http\Requests\Phase5\UpdateNotificationPreferencesRequest`
- Vue page: `resources/js/Pages/Phase5/Notifications/Preferences.vue`
- Service/model: `NotificationCenterService`, `NotificationPreference`
- Table: `notification_preferences`

The page allowed users to set per-category/per-channel `enabled`, `digest`, and `quiet_start/end` values.

## What was redundant

- The standalone page was a separate destination, but notification management already had a primary center at `/operations/phase5/notifications`.
- `digest` and `quiet_start/end` were stored, validated, and displayed, but no delivery code consumed them. No scheduler or quiet-hours/digest dispatch path was found.
- The GET page link from the notification index was not permission-aware in Vue.

## What was preserved

The underlying preference mechanism was preserved because it has real behavior:

- `NotificationCenterService::notifyUser()` gates Phase 5 in-app notifications by the database `enabled` preference.
- `ExternalNotificationDispatcher` consults category/channel enabled preferences before external dispatch.
- `system` category remains mandatory server-side.
- `notification_preferences` table/model/service/update endpoint remain.
- `notifications.preferences` permission remains because it protects preference updates.

Essential enabled preferences were integrated into the existing notification center page (`resources/js/Pages/Phase5/Notifications/Index.vue`) behind the existing `notifications.preferences` permission.

## What was removed

- Standalone GET route `phase5.notifications.preferences`.
- `NotificationController::preferences()` page action.
- `resources/js/Pages/Phase5/Notifications/Preferences.vue`.
- JS route map entry for `notifications.preferences`.
- Standalone preferences link from the notification index; replaced with integrated in-page preferences section.
- Dead UI controls for digest/quiet hours (backend columns remain harmless and still accepted optionally).

## Database impact

No database migration was added. The `notification_preferences` table remains because preference-enabled gating is used by notification delivery. `digest`, `quiet_start`, and `quiet_end` columns remain unused by runtime delivery but were left in place to avoid unnecessary destructive/risky schema change.

## Tests and build

- Updated `tests/Feature/Phase5CommunicationAutomationTest.php` to assert preferences are exposed by the notification index and the old standalone preferences GET route returns 404.
- Existing PUT preferences update coverage remains.
- Pint/build/PHPUnit execution in this environment was unstable/slow; see final report for actual run results.

## Remaining limitations

- `digest` and quiet-hours fields remain in DB/model/request/service for compatibility but have no runtime effect.
- External channels remain constrained by `phase5.gates.external_channels_enabled` and fail-closed adapters.
- The notification preference system only applies to notifications routed through the Phase 5 notification center, not all direct mail/notification senders.
