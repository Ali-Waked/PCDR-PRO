# Board Admin UI Repair

## Scope

Focused UI/UX repair for:

- `/ar/admin/board/members` (`resources/js/Pages/Admin/Board/Members/Index.vue`)
- `/ar/admin/board/terms` (`resources/js/Pages/Admin/Board/Terms/Index.vue`)

Related form pages were also aligned for consistency:

- `resources/js/Pages/Admin/Board/Members/Form.vue`
- `resources/js/Pages/Admin/Board/Terms/Form.vue`

## Root Causes

### Board Members

- **Missing layout CSS classes**: the page used `pc-page-heading`, `pc-person`, `pc-cell-title`, `pc-cell-muted`, and `pc-row-actions`, but these classes had no definitions in `resources/css/dashboard.css`. This caused broken header layout, malformed person cells, and unstructured action controls.
- **Missing badge variant**: consent status used `pc-badge--danger`, but only `pc-badge--red` existed. The danger badge rendered without the intended semantic styling.
- **Inconsistent action pattern**: the page mixed `Button` component and raw `pc-btn` classes, making action styling inconsistent with the rest of the admin dashboard.

### Board Terms

- **Missing layout CSS classes**: the page used `pc-page-heading`, `pc-cell-title`, `pc-cell-muted`, and `pc-row-actions` without CSS definitions, causing header/table/action layout problems.
- **Inconsistent button styling**: primary actions mixed `pc-btn--primary` (teal) and the shared `Button` component (navy Tailwind variant), producing incorrect/inconsistent colors.
- **Missing form support styles**: the "Start next term" form used `pc-board-member-checks` and `pc-check` without CSS, making member selection checkboxes/layout unstyled.
- **Table alignment gap**: action columns used `is-end` but no global `.pc-table th.is-end, .pc-table td.is-end` alignment rule was present.
- **Prop name mismatch**: the controller sent `current_members` while the repaired page expects `currentMembers`, so the "Start next term" member selector rendered empty.

### Shared

- No `pc-hint--warning` style for warning hints.
- No board translation/form helper styles for member form bilingual sections (`pc-board-translations`, `pc-board-translation`).
- No logical end-alignment rule for `is-end` table cells.

## Fixes Applied

- Added missing dashboard CSS for: `pc-page-heading`, `pc-cell-title`, `pc-cell-muted`, `pc-row-actions`, `pc-person`, `pc-person__placeholder`, `pc-badge--danger`, `pc-hint--warning`, `pc-board-member-checks`, `pc-check`, `pc-board-translations`, `pc-board-translation`, and `pc-table th.is-end/td.is-end`.
- Converted Board Members/Terms Index and Form pages to use the shared `PageHeader` component for consistent admin heading/actions layout.
- Replaced mixed `Button` component usage in these board pages with `pc-btn` button classes to align with the existing PCDR dashboard action styling (teal primary, ghost/secondary/danger variants).
- Corrected the `BoardTermController` Inertia prop name to `currentMembers` so the next-term member selector receives its data.
- Preserved all existing board functionality, data fields, permissions, and routes.
- Kept move up/down actions accessible with `aria-label` and preserved existing publish/archive/delete/restore/reorder behaviors.

## Files Changed

- `app/Http/Controllers/Admin/BoardTermController.php`
- `resources/css/dashboard.css`
- `resources/js/Pages/Admin/Board/Members/Index.vue`
- `resources/js/Pages/Admin/Board/Members/Form.vue`
- `resources/js/Pages/Admin/Board/Terms/Index.vue`
- `resources/js/Pages/Admin/Board/Terms/Form.vue`
- `tests/Feature/BoardAdminUiRepairTest.php`
- `docs/BOARD_ADMIN_UI_REPAIR.md`

## Shared Components Affected

- No shared Vue component logic was changed globally; board pages were migrated to existing `PageHeader`.
- `resources/css/dashboard.css` received additive compatibility/layout styles used by board pages. The new selectors are specific (`pc-page-heading`, `pc-person`, `pc-row-actions`, `pc-cell-title`, `pc-cell-muted`, `pc-badge--danger`, board form helpers) and intended to avoid regressions.

## Tests and Build

- `vendor/bin/pint --format agent tests/Feature/BoardAdminUiRepairTest.php` — passed.
- Translation parity check for `board_page` keys in `lang/ar/ui.php` and `lang/en/ui.php` — parity OK; required keys present.
- `php -d memory_limit=1G vendor/bin/phpunit --colors=never tests/Feature/BoardModuleTest.php tests/Feature/BoardAdminUiRepairTest.php` — attempted; execution timed out in this environment before completion (no failing assertion observed before timeout).
- `npm run build` — attempted multiple times; interrupted/timed out in this environment before completion. No visual browser verification was possible in this environment.
- `git diff --check -- <task files>` — run on task files.

## Remaining Limitations

- Visual browser verification (desktop/mobile, AR/EN, dark/light if applicable) was not completed in this environment because the frontend build did not complete reliably here.
- Full Board PHPUnit suite did not complete in this environment due to timeout; existing board behavior should be re-verified in CI or a stable local environment.
- The global `Button` component still uses its Tailwind navy variant; board pages now use `pc-btn` for visual consistency, but a broader design-system normalization may be considered separately.
