# CMS, Homepage, Notifications, and Board UX Fixes

## Scope
- Repo: `/root/PCDR/pcdr-pro` (current `main`)
- Task: clean CMS Content Management, fix homepage tab visibility/content behavior, make mission principles dashboard-manageable, fix duplicate/unclear notifications, and restyle the public board section background.
- No production data was modified. No content records were deleted to hide CMS sections.

## CMS Content Management cleanup
**Removed/hidden from Content Management UI only** (records and public behavior remain intact):
- `intro` (المقدمة)
- `framework` (الإطار الاستراتيجي)
- `targets` (المستهدفات)
- `community` (المجتمع المحلي)
- `knowledge` (المعرفة والموارد)
- `cta` (دعوة للعمل)
- `program_areas` (مجالات العمل المقترحة)
- `partners` (الشركاء)
- `objectives` (الأهداف)
- `areas` (مجالات العمل)
- `about` (من نحن / duplicate unwanted entry in content management surface)

**Why:** These entries are irrelevant/duplicate/non-homepage-editable in the Content Management workspace for this task, or they are managed through dedicated flows and caused clutter/duplication. Hiding is implemented in `WebsiteStructureService::structure()` via `hiddenFromContentManagement()`, so DB records and relationships are preserved.

**Kept:** Real implemented editable homepage sections remain visible (e.g. hero, ticker, news, latest_projects, vision_mission, and other registered sections not in the hidden list).

## Homepage tab visibility rules
Implemented in `HomepageService::mergeSourceSections()` with `shouldAddDefaultTabLabel()`:
- Default tab labels are added only when the source section is available in the merged public payload.
- **Disabled section:** excluded from public payload; its tab is not added.
- **Enabled section with no published records:** section remains available; tab label remains available; frontend shows appropriate empty-state behavior.
- **All tabs unavailable:** entire tabbed section is hidden.
- News/Projects (`news` + `latest_projects`): Projects tab shown only when `latest_projects` source is available; News tab shown when news section is available. If neither tab is available, `ProNewsTabs` renders nothing.
- About/Mission-Vision-Goals (`about` + `vision_mission` + `objectives`): Mission/Vision labels depend on `vision_mission` source availability; Objectives depends on `objectives` source availability. `ProAboutTabs` renders nothing when no tabs are available.
- No hardcoded CMS fallback content is rendered when CMS has no published content; empty states are UI messages only.

## Mission principles (dashboard-manageable)
**Source investigated:** Mission principles/values were inline `HomepageSectionItem` records in the `about` homepage section with `item_key` like `value-*` (seeded by `HomepagePrototypeContentSeeder`), previously displayed under the Vision tab.

**Management:** Reused existing Vision & Mission CMS surface (`/cms/vision-mission`) and extended it with institutional principles CRUD using the standardized `DashboardFormDialog` pattern. No separate full CRUD page was created.

**Operations now available:**
- View all principles
- Add principle (AR/EN)
- Edit principle (AR/EN)
- Enable/disable principle (`is_published` toggle)
- Reorder principles (up/down + save order)
- Delete principle

**Backend:** `VisionMissionController` actions: `storePrinciple`, `updatePrinciple`, `destroyPrinciple`, `togglePrinciple`, `reorderPrinciples`. Routes added under `cms/vision-mission/principles...` with existing `homepage.update` permission.

**Public rendering:** `ProAboutTabs` renders principles under the Mission tab only. It shows enabled, ordered `value-*` items from the about section payload; hides the list when none are enabled; no hardcoded fallback.

## Notification root cause and fix
**Root cause (complaints):** `ComplaintNotificationService::submitted()` dispatched two dashboard notifications for the same complaint event:
1. `NotificationDispatcher::complaintSubmitted()` - Phase5-compliant notification (`category=complaint`, clear title/preview keys, proper destination).
2. Direct `Notification::send(..., new ComplaintSubmittedNotification(...))` - legacy database notification with non-Phase5 payload (`key`, `reference`, `category` from complaint category enum). `Phase5/NotificationCenterService` treats unknown/non-allowed categories as `system`, so it appeared as the generic "النظام" / system notification.

**Fix:**
- Removed the direct `ComplaintSubmittedNotification` database send from `ComplaintNotificationService::submitted()`.
- Kept `NotificationDispatcher::complaintSubmitted()` as the single meaningful dashboard notification.
- Wrapped dispatcher call in try/catch so notification failure does not block saved complaint.
- Wrapped confirmation mail send in `ComplaintService` try/catch so mail failure does not block saved complaint.
- Added destination query params in `config/phase5.php`: contact -> `cms.inquiries.index?type=contact`, complaint -> `cms.inquiries.index?type=complaints`.
- Updated `NotificationDispatcher::destinationUrl()` to append configured query params.
- Updated `Cms/Inquiries/Index.vue` to respect `type` query param for notification landing.
- Contact controller: wrapped internal mail notification and contact dashboard notification in try/catch so failures do not block saved contact message; confirmation mail service already swallows failures by design.

**Result:**
- New complaint: one meaningful dashboard notification, category complaint, clear title/preview, links to inquiries with complaints tab/filter context, no sensitive details in payload.
- New contact: one meaningful dashboard notification, category contact, clear title/preview, links to inquiries with contact tab/filter context, no message content in payload.
- No unrelated generic system notification created by these submission flows.

## Board styling change
- `resources/js/Pages/Public/About/Board.vue`: `.board-stage` background changed from `var(--surface)` to `var(--bg)` (established light gray page background token).
- Board member cards remain white via `var(--surface)`.
- Small consistency adjustment: hover keeps white card surface and adds `var(--shadow)`; no layout/spacing/typography/structure changes.
- Footer unchanged.

## Tests
### Added/updated
- `tests/Feature/CmsHomepageNotificationsBoardUxFixesTest.php` (new): CMS Content Management hidden entries, homepage news/about tab visibility rules, mission principles CRUD/order/toggle/delete/public rendering/AR parity, board background/card token assertions.
- `tests/Feature/AdminNotificationSystemTest.php` (updated): contact/complaint destination URLs now include query params; added assertions for single complaint/contact notification, no system-category notification on submission, complaint URL/category checks.

### Execution results
- `php -n -l` syntax checks: PASS for all modified PHP files and new test file.
- `vendor/bin/pint --format agent ...`: **BLOCKED in this environment** - PHP/pint process hung/timed out repeatedly (including with `timeout`); environment PHP ini/extension startup appears unstable for Laravel tooling.
- `php artisan test --compact tests/Feature/CmsHomepageNotificationsBoardUxFixesTest.php`: **BLOCKED in this environment** - artisan test process hung/timed out.
- `php artisan test --compact tests/Feature/AdminNotificationSystemTest.php`: **BLOCKED in this environment**.
- `php artisan test --compact tests/Feature/VisionMissionManagementTest.php`: **BLOCKED in this environment**.
- `php artisan test --compact tests/Feature/CmsContentManagementUiTest.php`: **BLOCKED in this environment**.
- `php artisan test --compact tests/Feature/HomepageMissionVisionGoalsIntegrationTest.php`: **BLOCKED in this environment**.
- Frontend production build (`npm run build`): **PASS** (built in ~16s; chunk size warning only).
- Browser/E2E: not executed in this pass due environment/tooling constraints and blocked PHP test runtime; not claimed.

## Changed files (task-owned)
- `app/Http/Controllers/Cms/VisionMissionController.php`
- `app/Http/Controllers/Public/ContactController.php`
- `app/Services/ComplaintNotificationService.php`
- `app/Services/ComplaintService.php`
- `app/Services/HomepageService.php`
- `app/Services/NotificationDispatcher.php`
- `app/Services/WebsiteStructureService.php`
- `config/phase5.php`
- `resources/js/Components/RedesignHome/ProAboutTabs.vue`
- `resources/js/Components/RedesignHome/ProNewsTabs.vue`
- `resources/js/Pages/Cms/Inquiries/Index.vue`
- `resources/js/Pages/Cms/VisionMission/Edit.vue`
- `resources/js/Pages/Public/About/Board.vue`
- `routes/web.php`
- `tests/Feature/AdminNotificationSystemTest.php`
- `tests/Feature/CmsHomepageNotificationsBoardUxFixesTest.php`
- `docs/CMS_HOMEPAGE_NOTIFICATIONS_AND_BOARD_UX_FIXES.md`

## Remaining issues / blockers
- PHP/Laravel tooling in this sandbox hung when loading normal php.ini/extensions (`pint`, `php artisan test`), preventing execution of required Laravel feature tests and Pint formatting. Syntax checks with `php -n -l` passed. Tests should be run in a healthy PHP environment before merge/release confidence.
- Browser/E2E verification was not executed here; responsive/visual behavior should be smoke-checked in a running app, especially board page AR/EN mobile/desktop and homepage tab edge cases.
