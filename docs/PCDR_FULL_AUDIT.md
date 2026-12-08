# PCDR Full Audit (A-to-Z Alignment)

Date: 2026-12-07  
Project: `/root/PCDR/pcdr-pro` (branch: `main`)  
Scope: Full audit/alignment against "وثيقة خريطة الموقع الإلكتروني والمحتوى المؤسسي المقترح" + the requested Humanitarian Information Center priority.

## 1. Safety / Baseline

- Git branch confirmed: `main`.
- Pre-existing untracked files were present before this task (env backups, screenshots, test-result artifacts). They were not modified/staged.
- No destructive git commands used. No push/deploy.

## 2. Stack / Architecture (observed)

- Laravel 12 / PHP 8.5, Inertia v2 + Vue 3, Vite/Tailwind.
- Public site is localized (`/ar`, `/en`) with CMS-driven sections/navigation and DB-backed website pages (`website_pages`) + config registry (`config/cms_structure.php`).
- CMS uses custom RBAC (`cms:*` / permissions) and existing dashboard layouts.
- Public content sources include: Homepage sections/items, StrategicPillars (work areas), Programs, Projects, Articles (news), SuccessStories, Gallery albums, Directory Partners, Site settings.

## 3. Sitemap Gap Audit (required vs actual)

| Required sitemap area | Actual state (before) | Gap | Action taken |
|---|---|---|---|
| الرئيسية (Home) | Present (`Public/Home.vue`, HomepageService). | Hero/slogan needed alignment with requested institutional message; missing visible Information Center entry point. | Updated institutional default slogan in config; added homepage Information Center highlight block linking to center/reports. |
| عن الجمعية (About + children) | Present (about, vision, objectives, achievements, board). | Nav labels/structure partially mismatched; "Who we are" child link not explicit in seed nav. | Updated WebsiteSeeder nav to include explicit About child and clearer labels. |
| مجالات العمل (Work Areas) top-level | Pillars existed but exposed mainly under projects/sections; no top-level public page. | Missing top-level page/route/nav. | Added `/work-areas` route, controller, Vue page, cms_structure page, nav seed item. |
| برامجنا (Programs) | Program model/controller/CMS/routes existed; public page missing; nav not exposed. | Missing public listing + sitemap presence. | Added `/programs` public route/controller/Vue page, cms_structure page, nav seed item. |
| مشروعاتنا (Projects) | Present (listing/detail, CMS). | Needed sitemap naming consistency. | Kept module; aligned nav/config labels. |
| الأخبار والأنشطة (News/Activities) | Present. | Naming/structure alignment only. | Kept module; aligned nav labels. |
| الدراسات والتقارير (Studies & Reports) | No dedicated publication/report module/page. | Missing module (DB, model, CMS, public pages, filters). | Added Publications module (migration, models, service, CMS CRUD, public list/detail pages, routes, nav). |
| الشراكات والتمويل (Partners/Funding) | Partners directory exists. Funding opportunities not modeled. | Funding opportunities/cooperation opportunities not fully modeled. | Kept partners module; renamed sitemap/nav label to Partnerships & Funding; documented funding-opportunity modeling as next increment (no fabricated data). |
| مركز المعلومات والتنسيق الإنساني وإدارة الأزمات والكوارث | Missing. | Major missing module. | Implemented first-class center landing page + publications/indicators/maps/projects-database sections + CMS publications management + routes/nav/home entry. |
| قصص النجاح والأثر (Success Stories & Impact) | Success stories exist; impact/achievements exist. | Naming/grouping alignment. | Kept modules; aligned labels in nav/config. |
| المكتبة الإعلامية (Media Library) | Albums/media center exist; unified "library" concept partial. | Brochures/printed materials/publications not unified. | Kept existing media/gallery; reports/publications module added for downloadable knowledge materials; documented media-library unification as follow-up. |
| التطوع والمشاركة (Volunteering & Participation) | Volunteering module intentionally removed earlier (docs/VOLUNTEERING_REMOVAL.md). | Sitemap requires section; old volunteer system removed. | Added safe public "Participation" page with contact CTA (no reintroduction of removed volunteer DB/workflow). Documented conflict/decision. |
| اتصل بنا (Contact/Complaints/Suggestions) | Contact + complaints exist. | Suggestions/partnership inquiry not explicit in UI labels; minor. | Kept routes; aligned complaints label to "Complaints & Suggestions"; contact remains channel for inquiries. |

## 4. Information Center (priority) status

Implemented (code-level):
- Public landing page: `/[locale]/information-center` with required 6 content areas.
- Reports/needs/policy/recovery publications listing/detail via Publications module.
- Public projects/funding-needs database table (published projects only; no sensitive internal fields).
- Social protection indicators (model + public rendering; displays only published public records).
- Maps section: safe empty-state by default (no fabricated/sensitive geodata).
- CMS CRUD for publications/reports.
- Nav + sitemap + homepage entry point.

Pending for full live operation:
- Run migration for `publications` and `humanitarian_indicators` tables in an authorized local/target environment.
- Seed/add real approved content (reports, indicators, map layers/data source) via CMS.
- Add dedicated CMS UI for indicators/map layers (models/migrations created; CMS CRUD not built in this pass).

## 5. CMS / RBAC / Security observations

- CMS navigation is server-driven (`config/admin_navigation.php` + `AdminNavigationService`).
- Added Publications CMS under `cms:news.view` permission to avoid inventing an RBAC key without seeder/registry migration. Proper follow-up: add `publications.*` permissions + seeder + policy mapping.
- Public pages use `assertPageVisible()` and published/public scopes.
- No private records exposed in new public endpoints; Information Center projects listing uses published project fields only.
- No volunteer personal-data workflow reintroduced.

## 6. Localization / Identity

- Updated config defaults for name/slogan/description/vision/mission/values to requested institutional identity.
- Added Arabic/English labels for new nav item (`publications`) and new public pages.
- Existing CMS-managed content in DB may still contain older wording until updated by admin/authorized seeder run.

## 7. Verification

- PHP syntax checks: passed for all modified/created PHP files.
- Frontend production build: passed (`npm run build`, exit 0).
- Pint: not executed (command hung in environment).
- PHPUnit / feature tests: not executed (DB-dependent environment not verified for safe local testing; migrations not run).
- DB migrations: not run (no safe/local disposable DB verification performed; no .env inspection).

## 8. Main remaining blockers

- Migrations not applied in this environment.
- Navigation DB rows for new pages require seeder run (`WebsiteSeeder` / `CmsStructureSeeder`) on target environment.
- Indicators/maps need CMS CRUD + approved real data.
- Funding opportunities / partnership cooperation opportunities need a dedicated content model (if required beyond partners + contact).
- Institutional governance/policy approvals remain pending where applicable (no invented approvals).

## Pass update (2026-12-07, this session)
- Completed CMS CRUD (metadata-driven) for indicators, map layers, funding/partnership opportunities, and volunteer opportunities; added volunteer application review UI.
- Completed public funding listing/detail pages and volunteering application flow (consent + validation + rate limit + no IP storage).
- Information Center now renders approved map layers (custom SVG GeoJSON renderer) and funding opportunities; safe empty states preserved.
- RBAC permissions/nav/seed wiring added for new modules; dangerous `/_run` route source removed; route/config caches cleared locally.
- Stale removal tests updated to match the restored-module spec; new contract tests added. App DB migrations not run (safety/no verified local disposable DB); PHPUnit ran on SQLite :memory:.


## Audit pass 2026-12-08 (integration/repair)

### Git / safety
- Branch: `main` (no new branch/worktree). No push/deploy. No stash/reset/clean/restore.
- Baseline commit before this pass: `e56ba3c feat: complete PCDR institutional website and CMS`.
- Pre-existing unrelated untracked files were left untouched/unstaged (e.g. `.env.e2e`, `.env.mysql.bak`, `.env.theme`, `test-results/`, screenshot artifacts, `scripts/__pycache__/`, `tmp-title-check.mjs`).
- No `.env` / `.env.*` inspected or printed. No migrations/seeders run against the app DB. No existing PHP/Node/test processes terminated.

### CMS table/action audit (actual)
- Managed modules (shared `ManagedContentController`): `indicators`, `map_layers`, `funding_opportunities`, `volunteer_opportunities` (routes under `/ar/cms/*`) — index/create/store/edit/update/destroy/status.
- Dedicated CMS modules verified by code audit: Publications (index/create/store/edit/update/destroy/status), Volunteer Applications (index/show/update/destroy), Media (index/store/destroy), Content Management/Structure (index/toggle/reorder/homepage settings), Homepage settings, News/Projects/Pillars/Programs/Partners/Success Stories/Gallery/Settings/Users/Roles etc. (routes present in `routes/web.php`).
- Root cause found for reported broken actions on `/ar/cms/volunteer-opportunities` (Edit/Publish|Unpublish/Delete): route params are `{locale}` + `{record}` but `ManagedContentController::edit/update/destroy/status` accepted only `($record)` (and `VolunteerApplicationController` methods accepted only `($application)`), so Laravel injected `ar` as the record id => `ModelNotFound/404`. Fixed by adding `string $locale` as first param in both controllers. Same fix covers all managed modules and volunteer application review actions.

### Fixes applied in this pass
- CMS action binding: added locale param to managed/volunteer-application record actions; prevents 404 on edit/update/delete/status/show.
- Album image editor: fixed broken nested detach/toggle URLs in `Cms/ContentManagement/AlbumSection.vue` to use existing section-item routes.
- Publications workflow: real media picker for cover image + report/file (MediaPickerModal) instead of raw media IDs; upload validation now accepts configured image/document MIME types; public report file URL exposed only for non-restricted public files via `MediaUrl::for()`; restricted files are not exposed publicly.
- Humanitarian publication safety: added additive migration `2026_12_08_000100_add_safety_review_fields_to_publications_table.php` (data_source_date, review/safety metadata). Publication create/update/status now enforce fail-safe for public/published records (source + publication/data date + safety confirmation required; public requires published; unpublish clears public exposure; review metadata/timestamps/user recorded).
- Managed module safety fail-safe: cannot publish a public managed record missing source name; cannot publish a public map layer without GeoJSON; unpublish clears public exposure.
- Content management/nav/seeders: `WebsiteStructureService` now points `programs` to real Programs module; added `homepage_settings` CMS nav item + translations; removed `WebsiteSeeder::migrateLegacyProgramLink()` call (method retained) to avoid disabling Programs nav on rerun; guarded `BoardSeeder` to local/testing in `DatabaseSeeder`; fixed `DemoDatabaseSeeder` `DemoProgramsSeeder` -> `ProgramsSeeder`.
- UI feedback: added flash/error display to `Cms/Managed/Index.vue`, `Cms/Publications/Index.vue`, `Cms/VolunteerApplications/Index.vue`.

### Seeder investigation (including 2b83eb8)
- `2b83eb8` touched `WebsiteSeeder.php` (navigation structure/labels/legacy migrations) among seeders; later `e56ba3c` also touched `CmsRolesSeeder` and `SiteSettingsSeeder`.
- `CmsRolesSeeder`: idempotent (`updateOrCreate` + `syncPermissions`); includes new module permissions (indicators/map layers/funding/volunteer opportunities/applications/publications).
- `WebsiteSeeder`: idempotent for structure; contains demo-like values in some static page seed content and legacy migration methods — legacy programs migration call removed in this pass to prevent breaking Programs nav.
- `SiteSettingsSeeder`: uses `updateOrCreate` (idempotent) but rewrites seeded values; acceptable for reference defaults, not for preserving admin-customized production content.
- `BoardSeeder`: contains sample officeholders and was being run from `DatabaseSeeder`; guarded to local/testing only in this pass.
- `Demo/*` seeders: demo-only; fixed class reference in `DemoDatabaseSeeder`.

### RBAC / security / public visibility
- CMS mutating routes remain behind `cms:*` middleware; controllers also enforce explicit permissions (defense in depth).
- Public map/funding/volunteer/indicator/publication data is filtered to published + public (and valid GeoJSON for map layers). No sensitive/real data fabricated.
- Media upload remains auth+permission protected; MIME/size validated by request+action; private storage used for restricted files. Public report files are exposed only when non-restricted and publication is public.

### Tests (this pass)
- PASS: `npm run build`
- PASS: `vendor/bin/pint --dirty --format agent` (after PHP changes)
- PASS: `php artisan test --compact --filter=InstitutionalModulesContractTest` (8 tests, 102 assertions)
- PASS: `php artisan test --compact --filter=ProgramsHomepageSectionTest` (5 tests, 1282 assertions)
- PASS: `php artisan test --compact --filter=MediaPublicDeliveryTest` (8 tests, 75 assertions)
- PASS: `php artisan test --compact --filter=CmsContentManagementUiTest` (7 tests, 69 assertions)
- PASS: `php artisan test --compact --filter=WebsiteCmsScopeTest` (6 tests, 57 assertions)
- NOT RUN: full PHPUnit suite (time/scope; targeted tests run for changed areas).
- BLOCKED: app DB migrations/seeders verification (no safe confirmed local DB target; `.env` not inspected).
- BLOCKED: authenticated browser manual verification of every CMS table action.

### Remaining limitations / external approvals
- New safety-review migration exists but was not applied to the app DB.
- Publication/map/funding/indicator/volunteer content requires real approved institutional data, source/date verification, and humanitarian review before public publishing.
- No legal/field-safety signoff performed in code; system enforces fail-safe checks only.
