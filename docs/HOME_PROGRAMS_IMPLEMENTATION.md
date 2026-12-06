# Home Programs Section (برامجنا) — Implementation

## Context / blocker
- The requested source PDF `الخطة الاستراتيجية والتشغيلية الشاملة` was **not found** inside `/root/PCDR/pcdr-pro` (only unrelated PDFs under `storage/app/private/media/browser/`).
- The authoritative in-project source used instead: `docs/strategy/STRATEGIC_OPERATIONAL_PLAN_2027_2029.md` (same plan title/period/axes). Program names and activity lines were taken from this file and matched to the requested list.

## What existed before
- No `Program` model/table and no CMS Programs management UI.
- Historical `programs` tables were removed by `2026_11_30_130000_remove_programs_module.php`.
- Home had no `programs` section; `impact` (أثرنا في المجتمع) existed as a homepage section.
- Homepage section ordering is DB-backed (`homepage_sections`) and rendered by `resources/js/Pages/Public/Home.vue` via `HomepageService`.

## What was built
- **DB (migration prepared, not run):** `2026_12_06_120000_create_programs_table.php` creates `programs` + `program_translations` (ar/en title/summary/slug, status, published_at, display_order, optional `strategic_pillar_id`, soft deletes). `2026_12_06_120100_add_display_limit_to_homepage_sections.php` adds nullable `display_limit` to `homepage_sections`.
- **Models:** `app/Models/Program.php`, `app/Models/ProgramTranslation.php`.
- **Admin CMS:** `app/Http/Controllers/Cms/ProgramController.php`, `app/Http/Requests/Cms/ProgramRequest.php`, routes under `/[locale]/cms/programs`, Vue pages `resources/js/Pages/Cms/Programs/Index.vue` and `Edit.vue`. Supports list/create/edit/delete/publish-unpublish/reorder, AR/EN title+summary, optional strategic axis link, and homepage section settings (eyebrow/title/limit).
- **Homepage section:** registered in `config/cms_structure.php` (`programs`, after `impact`, authoritative source `program`, default limit 8, homepage settings entry). `HomepageService` resolves `program` source, applies section `display_limit` (default 8), orders by `display_order` then id, returns published only with localized title/summary fallback, no URL/admin-only fields.
- **Frontend:** `resources/js/Components/RedesignHome/ProPrograms.vue` (numbered cards: number + title + short description only; no links/buttons/icons). Wired in `Home.vue` after impact. Section hidden when no published programs.
- **Cache:** `ProgramController` flushes `HomepageService`/`PublicContentService` after create/update/delete/status/reorder. Section presentation save flushes via `SectionContentService`.

## Seeder
- `database/seeders/Demo/ProgramsSeeder.php`, wired into `DemoDatabaseSeeder`.
- Seeds 35 executive programs (exact Arabic names/order from plan MD) with one short sentence (<=110 chars) from first 2-3 activities; EN faithful translation. No provenance/numbers/beneficiaries/dates/funding/partners/completed-projects phrases.
- Idempotent/non-destructive: matches by AR title/slug (including soft-deleted); never recreates/restores soft-deleted records; fills only empty fields; never overwrites admin-edited content; sets order only on creation. Seeds homepage section header (محاور عملنا / برامجنا) with fill-missing-only.
- Soft deletes are used by `Program`; hard-delete only-if-empty guard is included defensively (`PCDR_PROGRAMS_RESEED=true`).

## Verification
- `php -n -l` passed for all touched PHP files and the new test.
- `npm run build` did not complete in this sandbox (command timed out / known proot environment issue); not claimed as passing.
- `php artisan test --filter=ProgramsHomepageSectionTest` did not complete in this sandbox (hung/timed out); test file added but execution not confirmed.
- No migrations/seeder were run because DB locality/production safety cannot be verified from this sandbox.

## Migration / local run (not executed)
```bash
php artisan migrate
PCDR_PREVIEW_INIT=true PCDR_DEMO_SEED=true php artisan db:seed --class="Database\\Seeders\\Demo\\DemoDatabaseSeeder" --force --no-interaction
```
