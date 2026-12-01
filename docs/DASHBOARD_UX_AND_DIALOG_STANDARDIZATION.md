# Dashboard UX and Dialog Standardization

## Scope

This change standardizes dashboard page metadata, responsive behavior, and dialog-based CRUD for ordinary administrative modules while preserving full-page editors for editorial content.

## Root Causes Fixed

- **Shared title drift:** `DashboardChrome` resolved `titleKey` through `useI18n()` / `page.props.ui` (`website.ui`). Keys such as `ui.achievements.annual_achievements` and `ui.board_page.members_title` live in `page.props.translations.ui`, causing the topbar to fall back to the generic dashboard title. The fix is a centralized `useDashboardMeta()` resolver that uses `AdminNavigationService` labels as the single destination-title source and only uses explicit page `titleKey` as a nested-page refinement.
- **Dialog CRUD duplication/risk:** audited modules used separate full-page forms. A shared `DashboardFormDialog` and `useDashboardCrudDialog` now provide focus trap, Escape handling, busy state, duplicate-submit prevention, unsaved-change confirmation, and scrollable safe-area dialog layout.

## Shared Components

- `resources/js/composables/useDashboardMeta.js` — centralized title/subtitle/eyebrow/breadcrumb resolution; browser `<Head>` title uses the same resolved title.
- `resources/js/Components/Dashboard/DashboardChrome.vue` — consumes `useDashboardMeta()`; no duplicate title registry.
- `resources/js/Components/Dashboard/DashboardFormDialog.vue` — reusable dialog shell with accessibility, scroll lock, and footer slot.
- `resources/js/composables/useDashboardCrudDialog.js` — shared create/edit form state, dirty detection, discard prompt, and submit guard.
- `resources/js/Components/Dashboard/Forms/*Fields.vue` — reusable field groups for Achievements years, Board terms, and Board members.

## CRUD Pattern

| Module | Create | Edit | Notes |
| --- | --- | --- | --- |
| Achievements years | Dialog | Dialog | Full-page year editor remains as deep link for metrics management. |
| Board terms | Dialog | Dialog | Existing term routes remain back-compatible. |
| Board members | Dialog | Dialog | Existing member routes remain back-compatible; dialog saves preserve active filters. |
| News | Full page | Full page | Editorial exception preserved. |
| Projects | Full page | Full page | Editorial exception preserved. |
| Success Stories | Full page | Full page | Editorial exception preserved. |

## Responsive / UI Rules

- Mobile metric cards use a compact 2-column grid at small widths, falling back to 1 column on very narrow screens.
- Dialogs are viewport-safe (`dvh` max height), body scrolls independently, footer remains visible, and form grids collapse to one column on narrow screens.
- Dialog close is blocked while busy; dirty forms prompt before discard.
- Visible controls keep text contrast through existing dashboard tokens and button/form classes; do not introduce color-only status communication.

## Verification

- `vendor/bin/pint --format agent` run on modified PHP files.
- `php artisan test --compact tests/Feature/AnnualAchievementsSystemTest.php tests/Feature/BoardAdminUiRepairTest.php` passed.
- `npm run build` passed.
- Browser visual verification: **not completed in this environment**. Headless Chromium crashed (`Target page, context or browser has been closed`, exit code 133/GPU process crash) and Firefox attempt was interrupted during server restart. No screenshot evidence is claimed.
