# PCDR Implementation Plan (Executed)

## Phase 0 - Safety & Audit (done)
- Confirmed branch `main`.
- Inspected git status, structure, routes, config, services, models, controllers, CMS, seeders.
- Identified sitemap/content gaps and the removed-volunteering conflict.
- Produced this plan and `docs/PCDR_FULL_AUDIT.md`.

## Phase 1 - Identity & Config Alignment (done)
- Updated `config/website.php` institutional name (AR/EN), slogan (hero message), description, vision, mission, values to match supplied document defaults.

## Phase 2 - Sitemap / Routing / Navigation (done)
- Added CMS structure pages: work_areas, programs, reports, information_center, participate; adjusted labels/order.
- Added public routes for work areas, programs, reports (index/show), information center, participation.
- Updated `WebsiteSeeder` navigation structure to include required top-level/grouped items.
- Updated sitemap controller to include static pages + published content URLs.

## Phase 3 - Missing Public Modules (done)
- Work Areas: controller + Vue page (published strategic pillars).
- Programs: controller + Vue page (published programs).
- Studies & Reports: Publication model/migration/translation/service/controller + Vue index/show.
- Humanitarian Information Center: landing controller/page with 6 required sections, reports, indicators, public projects table, safe map empty-state.
- Participation: safe public page with contact CTA (no removed volunteer workflow reintroduced).

## Phase 4 - CMS Management (partial/done for priority)
- Added Publications CMS controller + routes + Vue index/form.
- Added admin navigation entry for Publications.
- Added AR/EN admin-nav translation key.

## Phase 5 - Homepage (done)
- Added Information Center highlight block on homepage (visible entry point).

## Phase 6 - Verification (partial)
- PHP syntax checks passed.
- Frontend build passed.
- Pint/tests/migrations not executed due environment/DB safety constraints.

## Phase 7 - Documentation & Commit (done)
- Added audit/plan/completion docs.
- Staged only task files.
- Created local commit (no push).

## Pass update (2026-12-07, this session)
- Completed CMS CRUD (metadata-driven) for indicators, map layers, funding/partnership opportunities, and volunteer opportunities; added volunteer application review UI.
- Completed public funding listing/detail pages and volunteering application flow (consent + validation + rate limit + no IP storage).
- Information Center now renders approved map layers (custom SVG GeoJSON renderer) and funding opportunities; safe empty states preserved.
- RBAC permissions/nav/seed wiring added for new modules; dangerous `/_run` route source removed; route/config caches cleared locally.
- Stale removal tests updated to match the restored-module spec; new contract tests added. App DB migrations not run (safety/no verified local disposable DB); PHPUnit ran on SQLite :memory:.


## Audit pass 2026-12-08
- [x] Fixed broken CMS action root cause (missing locale route param) for managed modules + volunteer applications.
- [x] Fixed album section detach/toggle action endpoints.
- [x] Integrated publication PDF/image selection with MediaPickerModal and safe public media URL handling.
- [x] Added humanitarian publication safety metadata migration + fail-safe publish checks.
- [x] Added managed-module public-publish metadata/GeoJSON fail-safe and unpublish public-exposure reset.
- [x] Fixed content-management/nav/seeder consistency issues (programs link, homepage settings nav label, WebsiteSeeder legacy migration call, BoardSeeder env guard, DemoDatabaseSeeder class name).
- [x] Ran targeted PHPUnit tests and build/pint.
- [ ] BLOCKED: apply migration to real app DB (no safe confirmed DB target).
- [ ] BLOCKED: authenticated end-to-end browser pass across every CMS table/action.
- [ ] EXTERNAL: real approved humanitarian/institutional data + legal/safety approvals.
