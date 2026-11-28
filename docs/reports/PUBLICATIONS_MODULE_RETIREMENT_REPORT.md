# Publications Module Retirement Report

**Date:** 2026-11-28

**Branch:** `main`

**Scope:** Complete removal of the Publications CMS module while preserving all unrelated CMS, public-site, and concurrent user work.

**Governance:** `NOT CLEARED`. This report records technical work only; it does not approve content, policy, or deployment.

---

## 1. Outcome

The Publications module is no longer reachable through admin UI, public pages, routes, APIs, permissions, navigation, seeders, translations, or backend integrations. Legacy database tables and historical rows were deliberately retained; nothing was dropped or deleted.

No new destructive migration was added. News, Media Center, Projects, Homepage, Media Library, SEO, categories/tags, search, settings, navigation, roles, and workflow behavior remain intact.

---

## 2. Removed routes

### CMS routes removed from `routes/web.php`

| Route | Previous path |
|---|---|
| `cms.publications.index` | `GET /{locale}/cms/publications` |
| `cms.publications.create` | `GET /{locale}/cms/publications/create` |
| `cms.publications.store` | `POST /{locale}/cms/publications` |
| `cms.publications.edit` | `GET /{locale}/cms/publications/{content}/edit` |
| `cms.publications.update` | `PUT /{locale}/cms/publications/{content}` |
| `cms.publications.destroy` | `DELETE /{locale}/cms/publications/{content}` |
| `cms.publications.status` | `POST /{locale}/cms/publications/{content}/status` |

All seven paths now return 404 in both locales.

### Public routes

The module had already been removed from the public route surface before this task. The following remain absent and are regression-tested:

- `public.publications.index`
- `public.publications.show`
- `public.publications.download`
- `/{locale}/publications`, `/{locale}/publications/report`, and `/{locale}/publications/report/download`

---

## 3. Removed components, permissions, and configuration

### Backend files deleted

- `app/Http/Controllers/Cms/PublicationController.php`
- `app/Http/Requests/Cms/PublicationRequest.php`
- `app/Models/Publication.php`
- `app/Models/PublicationTranslation.php`

### Backend integrations cleaned

- `app/Actions/DeleteMedia.php` — no Publications media usage scan or publication owner columns.
- `app/Console/Commands/VerifyDemoDatasetCommand.php` — no Publications table, translation, or media checks.
- `app/Http/Controllers/Cms/DashboardController.php` — no Publications metric.
- `app/Http/Controllers/Cms/PreviewController.php` — no Publications preview resource.
- `app/Http/Middleware/HandleInertiaRequests.php` — no `publicationCategories` share.
- `app/Models/HomepageSectionItem.php` — no `publication` resolution branch.
- `app/Models/StrategicPillar.php` — no `publications()` relation.
- `app/Services/AdminDashboardService.php` — no Publications quick action, content row, KPI, permission, or draft count.
- `app/Services/AuditLogQueryService.php` — no `publication%` audit pattern.
- `app/Services/ContentQuery.php` — no published/featured Publications queries.
- `app/Services/HomepageService.php` — no `Publication` preload resolution.

### Permissions removed

All six permissions were removed from `config/permissions.php` and `config/cms.php`:

- `publications.view`
- `publications.create`
- `publications.update`
- `publications.delete`
- `publications.publish`
- `publications.unpublish`

`config/permissions.php` now exposes 71 supported permissions. `CmsRolesSeeder` no longer assigns Publications capabilities to seeded roles.

### Navigation and labels removed

- `config/admin_navigation.php`: the `publications` item was removed.
- `DashboardChrome.vue`, `CmsLayout.vue`, `Pages/Dashboard.vue`, `Pages/Cms/Dashboard.vue`: Publications icons, metrics, and links were removed.
- `Pages/Cms/Content/Edit.vue` and `Index.vue`: Publications route segment, form fields, typed media fields, badges, category options, and action metadata were removed.
- `lang/{ar,en}/ui.php` and `lang/{ar,en}/website.php`: Publications navigation labels, KPI labels, category validation strings, hero copy, and page descriptions were removed.
- `config/website.php` and `SiteSettingsSeeder.php`: SEO/site descriptions no longer advertise Publications.

### Seeders and frontend data updated

- `Database\Seeders\Demo\DemoContentSeeder`: no Publications records, translations, media pivots, revisions, or homepage item references.
- `HomepagePrototypeContentSeeder`: no Publications tab labels or Publications tab items.
- `HomepageContentSeeder`: knowledge-section copy/CTA now resolves to the Media Center instead of `/publications`.
- `scripts/contrast-check.mjs`: live route list replaces `publications` with `media`.
- `tests/e2e/helpers/routes.mjs` and `tests/homepage-content.test.mjs`: fixture tables, preview resources, and tab fixtures no longer reference Publications.

---

## 4. Retained database data

The following legacy tables and any historical rows were intentionally preserved:

- `publications`
- `publication_translations`
- `publication_media`

No destructive migration was added, no table was dropped, no row was silently deleted, and shared media/files were not removed. These tables are no longer read or written by application code or seeders.

---

## 5. Preserved shared components

The following were explicitly preserved:

- News/articles, categories, tags, and publication workflow.
- Media Center and Media Library, including signed media access.
- Projects, programs, strategic goals, and homepage sections/items.
- Public homepage API and CMS preview.
- SEO, sitemap/robots, navigation menus, settings, roles, permissions, audit logs, and Phase 5 modules.
- Shared content editor/status transition behavior for the remaining content types.

Generic “publication workflow” terminology was not removed where it refers to publishing state for pages, news, projects, partners, or other content.

---

## 6. Intentional legacy-link guards

Stored legacy `/publications` links and tab values are neutralized rather than revived:

| Guard | Purpose |
|---|---|
| `resources/js/composables/useHomepageContent.js` | Filters removed public paths from homepage link data. |
| `app/Services/HomepageService.php::isRemovedPublicPath()` | Prevents removed paths from being returned as live links. |
| `resources/js/Components/RedesignHome/ProNewsTabs.vue` | Keeps the news tabs limited to `news` and `projects`. |
| `database/seeders/WebsiteSeeder.php` | Disables legacy navigation rows instead of deleting them. |
| `tests/Feature/PublicLinkCrawlTest.php` | Asserts retired links never become live public routes. |

---

## 7. Verification

### Focused PHP tests

- `tests/Feature/PublicationsModuleRemovalTest.php` and `tests/Feature/UnifiedRolesPermissionsTest.php`: **15 tests, 15 passed, 461 assertions**.
- `tests/Feature/RemovedPublicRoutesTest.php`, navigation, workflow, dashboard, prototype, and public-page regression tests were exercised in the full suite.

### Full PHP suite

Command: `PHP_INI_SCAN_DIR=/tmp/opencode/phpini php artisan test --compact`

Result: **671 tests, 666 passed, 18,422 assertions, 5 failed**.

The five failures are not caused by this task:

1. `GlobalUxRefinementTest::test_media_pagination_exposes_real_range_metadata_and_preserves_filters` — expects four media filters; the unchanged `MediaController` returns three additional media filters. Pre-existing at `HEAD`.
2. `PreviewInitializationTest::test_preview_initialization_migrates_seeds_once_and_is_restart_safe` — expects `DemoAdminSeeder` to create a Platform Owner; the unchanged initialization command does not call that seeder. Pre-existing at `HEAD`.
3. `ThemePreferenceTest::test_shell_remains_pinned_and_runtime_applies_the_theme` — pinned shell hash is stale; both the unchanged test and unchanged `resources/views/app.blade.php` hash to the actual value. Pre-existing at `HEAD`.
4. `HomepageBackendIntegrationTest::test_seeded_sections_match_the_fixed_homepage_render_order_and_inline_sources` — expects 32 homepage items; concurrent non-Publications work removed one volunteer CTA item.
5. `PrototypeHomepageTest::test_public_api_exposes_prototype_metadata_without_invented_links` — expects eight `target-*` items; concurrent non-Publications work removed `target-volunteers`. The Publications removal changed news tabs, not target items.

### Frontend tests

- `node --test tests/homepage-content.test.mjs`: **7 tests, 7 passed**.
- `node --test tests/*.test.mjs`: **63 tests, 61 passed, 2 failed**.
  - `tests/global-ux.test.mjs:154` expects the old hard-coded `--pc-toast-surface` value in concurrently modified CSS.
  - `tests/selection-system.test.mjs:138` finds native selects in six untouched Vue files.

### Routes, syntax, style, and build

- `php artisan route:list --except-vendor --json`: **457 application routes, 0 publication-named routes**.
- PHP syntax check: **34 changed/new PHP files passed**.
- `vendor/bin/pint --dirty --format agent`: passed with **no formatting changes** on the final run. A snapshot guard confirmed zero unrelated files were touched.
- `npm run build`: **successful** (Vite 8.3.8, 847 modules). Only the known optional-font and large-chunk warnings were emitted.
- Static analysis: no `phpstan`, `psalm`, `rector`, or `pint.json` configuration is present.

---

## 8. Remaining references

Remaining `publication` matches are intentional and fall into these groups:

- **Live neutralization guards and tests** listed in §6.
- **Current-state documentation** that records the retirement and removed routes.
- **Historical reports and planning documents** retained as records; they were not rewritten.
- **Generic workflow wording** such as “publication status”, “publication workflow”, and “partial translation publication”.
- **Generated/untracked e2e artifacts** under `tests/e2e/screenshots/` and `test-results/`; these were not staged.
- `tests/Feature/PublicPagesTest.php` assertions that the Media Center has **no** Publications payload key.

No live Publications route, permission, navigation item, controller, model, request class, or seeder remains.

---

## 9. Remaining manual cleanup

- Retained legacy tables may be backed up and archived/dropped only after a data owner approves their disposal.
- The local Composer classmap may still contain stale references to deleted classes; run `composer dump-autoload` locally if tooling reports them. The removal test uses `class_exists(..., false)` so it does not trigger stale autoloading.
- Historical documents may be archived separately if the project wants a single current-state documentation set.
- Generated e2e screenshots/reports should remain untracked and can be removed by their owner.
