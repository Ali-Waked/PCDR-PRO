# Programs module removal

The Programs module has been removed. Projects are now the only delivery entity
used by the public site and the CMS. The public destination is `/projects`; the
`/programs` route is gone.

## Removed

- Programs RBAC: all `programs.*` permission definitions and their role
  assignments (seeder: `database/seeders/CmsRolesSeeder.php`; database cleanup:
  `2026_11_30_130000_remove_programs_module.php`).
- Programs records and translations: `programs` and `program_translations`
  tables, plus every `program_id` foreign key, index and column on `projects`,
  `interventions`, `grant_proposals`, `results_frameworks`, `indicators`,
  `assessments` and `operational_reports`.
- Programs-only CMS structure: the `areas_of_work` website page (after its
  sections moved to `page_key = projects`), the `interventions` homepage
  section, and every homepage section item with `item_type = program`.
- Programs-only seed data: demo Program rows, Program content revisions,
  Program translations and all demo `program_id` writes. Demo projects, media,
  news, stories and other records are unchanged.
- Homepage `programs` section definitions and `program-*` inline items in the
  content seeders, plus all seeder CTA links to `/programs` (now `/projects`)
  and `#programs` anchors (now `#areas`).
- Active seeder copy that described work as programmes. Demo and homepage
  placeholders now use projects/initiatives instead; intentional legacy keys,
  migration cleanup lookups and historical reports are unchanged.

## Preserved

- Strategic Goals and the 11 pillar/axis items: the legacy homepage section key
  `programs` is now the neutral key `areas`. `HomepagePrototypeContentSeeder`
  and `RedesignHomepageContentSeeder` seed their 11 `axis-*` items into `areas`;
  `CmsStructureSeeder` deliberately no longer moves those items to the removed
  Programs-owned section. The pillar copy, numbers and sort order are retained.
- Projects: all project records, translations, media relations and
  `projects.*` permissions remain. Demo project-to-pillar links replace the old
  project-to-program links.
- News and Success Stories, including their demo content and shared media.
- Homepage `areas` content (eyebrow, title, body and pillar list) and all other
  homepage sections. Non-Program items from `interventions` are moved to the
  neutral `areas` section instead of being deleted.
- Shared media rows and files. The migration never deletes media or cascades
  related data: item translations are removed explicitly, and other rows keep
  their ids and translations.
- Board and general RBAC authority, including Board permissions and the
  administrator's non-Program permissions, is unchanged.

## Permission migration

`programs.view/create/update/publish/unpublish` were removed from all CMS role
definitions. The equivalent capabilities already existed as
`projects.view/create/update/publish/unpublish` and remain assigned to the same
functional roles (Website Administrator, Content Editor and the reserved
Publisher/Reviewer). No new permission keys were introduced.

Existing databases are cleaned up by deleting `permissions` rows whose key
starts with `programs.` and their `permission_role` assignments. Re-running
`pcdr:permissions:sync` will not recreate them: the permission registry is
owned by the coordinator's configuration changes.

## Forward-only database changes

`database/migrations/2026_11_30_130000_remove_programs_module.php`:

1. Deletes `programs.%` permissions and role assignments.
2. Retargets internal navigation links with `link_value = programs` to
   `projects`, disabling duplicates rather than overwriting them, and changes
   the exact legacy labels `Programs & projects` / `Programs` and
   `برامجنا ومشاريعنا` / `البرامج` to `Projects` / `المشاريع`.
3. Renames the `programs` homepage section to `areas` when no `areas` row
   exists; otherwise moves its items into `areas` and removes the empty
   `programs` section. Deletes `item_type = program` items and their
   translations everywhere, then removes the `interventions` section and its
   Programs-owned items.
4. Moves `homepage_sections.page_key = areas_of_work` rows to `projects`, then
   deletes the `areas_of_work` website page and its translations.
5. Drops `program_id` constraints, indexes and columns from the seven
   operational tables listed above, then drops `program_translations` and
   `programs`.
6. `down()` is intentionally irreversible. Schema, table and column existence
   guards make the migration safe on installations where some objects are
   already absent.

## Historical documentation

Older phase reports, architecture audits, reconstruction inventories, redesign
source snapshots and generated screenshot reports retain Programs references as
historical records. Active guides and architecture notes now carry a removal
notice pointing back to this document. The `.programs-button` CSS class is kept
only because `MediaCenter.vue` and `Album.vue` reuse it; it is not a Programs
feature.

## Operator notes

- Run the new migration once via the normal deployment process. Do not run it
  against production manually or out of order, and never edit already-executed
  migrations.
- Take the usual database backup before deployment. The migration is
  forward-only; restoring a Programs-enabled state requires a restore, not a
  rollback.
- After migration, run the seeders to create the new `projects` navigation item
  and neutral `areas` labels. Existing administrator-created navigation rows
  with a `projects` link are reused; a legacy `programs` row that collides with
  an existing `projects` row is disabled, not overwritten.
- Check caches after deployment: `NavigationService` and `HomepageService` are
  flushed by their seeders. Rebuild the frontend assets when the coordinator's
  route/component changes are deployed.
- Demo seeding remains development/testing only (`DemoSeedManifest` guard). It
  no longer creates Program records or writes `program_id` columns.
