# Homepage Mission, Goals & Vision Integration

## Scope

The homepage section “رسالتنا ورؤيتنا” has three tabs: Mission (`رسالتنا`), Goals (`أهدافنا`) and Vision (`رؤيتنا`). This document records how the tabs are connected to the authoritative CMS sources and what was changed to remove duplicate/static content.

No new CMS module, goals table, visibility switch or management page was introduced.

## Existing data sources discovered

| Tab | Authoritative source | Management surface |
| --- | --- | --- |
| Mission | `WebsiteOrganization.translations.mission` | `/cms/vision-mission` |
| Vision | `WebsiteOrganization.translations.vision` | `/cms/vision-mission` |
| Goals | `StrategicPillar` records in `strategic_pillars` | `/cms/pillars` (labelled “Strategic goals”) |

Supporting architecture:

- `app/Services/VisionMissionService.php` is the single read/write boundary for the shared Mission and Vision copy. It seeds missing rows from the existing approved frontend copy, never overwrites administrator edits and flushes the homepage cache after updates.
- `app/Http/Controllers/Cms/VisionMissionController.php` and `app/Http/Requests/Cms/UpdateVisionMissionRequest.php` provide the existing bilingual editor, validation, authorization and audit record.
- `app/Models/StrategicPillar.php`, `app/Models/StrategicPillarTranslation.php`, `app/Http/Controllers/Cms/PillarController.php` and `app/Http/Requests/Cms/PillarRequest.php` provide the existing goals module with bilingual translations, `display_order`, publish/draft status, reordering and cache invalidation.
- `config/cms_structure.php` maps the `objectives` section to the `pillar` source and merges `vision_mission` and `objectives` into the `about` presentation section.
- `app/Services/HomepageService.php` serializes published sections/items and hydrates authoritative published `StrategicPillar` records as `pillar-<id>` items.
- Section and item visibility remain owned by `WebsitePage`, `HomepageSection`, `HomepageSectionItem`, `WebsiteStructureService` and the existing `/cms/structure` controls.

Legacy inline `objective-*` and `value-*` rows still exist as historical layout records. They are not used as the Goals source. The optional `value-*` rows remain backend-provided inline content under the Vision tab; they are not a duplicate Vision source.

## Root cause

`HomepageService` already sent authoritative goals as `pillar-<id>` items and already forced Mission/Vision bodies from `WebsiteOrganization`. `resources/js/Components/RedesignHome/ProAboutTabs.vue`, however, selected Goals exclusively from legacy `objective-*` items. It also had no graceful empty state when an authoritative body was missing. The result was a homepage tab that ignored the CMS-managed Strategic Goals source even though the backend payload contained it.

## Backend integration

### `app/Services/HomepageService.php`

`applyOrganizationOverrides()` now treats `WebsiteOrganization` as the only source for Mission/Vision bodies:

- A populated translation for the requested locale replaces the matching `mission`/`vision` item body.
- An empty or missing translation clears the body instead of leaving seeded inline copy visible as a hidden fallback.
- Language fallback is not introduced on the homepage; each locale only receives its own stored translation.
- The existing cache key and `flush()` behaviour remain unchanged.

No other backend read path was added. Goals continue to come from `authoritativeItems()`, which queries `StrategicPillar::published()`, eager-loads translations, orders by `display_order`, `published_at` and `id`, and serializes exact-locale titles/descriptions. `PillarController::flushStrategicGoalCaches()` already invalidates both `PublicContentService` goal caches and the homepage cache.

### Database changes

None. No migration, model, table or seeder was added or changed for this feature.

## Dashboard management

No redundant management page was created:

- Mission and Vision remain editable in `resources/js/Pages/Cms/VisionMission/Edit.vue` at `/cms/vision-mission`.
- Strategic Goals remain editable, publishable, reorderable and deletable through the existing `Cms/Pillars` and shared `Cms/Content/Edit` surfaces at `/cms/pillars`.
- Saving either surface invalidates the homepage cache, so the next homepage request receives the new content.

## Homepage rendering

`resources/js/Components/RedesignHome/ProAboutTabs.vue` now:

- Renders Goals from `content.items('about', 'pillar-')` instead of `objective-*`.
- Renders Mission and Vision bodies from the organization-backed `mission` and `vision` items.
- Shows the authoritative goal title and, when present, its published description, in the existing numbered two-column layout.
- Keeps the existing tab labels, tab interaction, keyboard arrows/Home/End handling, logo mark and PCDR visual identity.
- Adds localized empty-state messages for each tab and `role="status"` so a missing published body is announced without inventing institutional copy.
- Adds `tabindex="0"` to tabpanels and a scoped minimum panel height to reduce layout shift between tabs.
- Preserves RTL/LTR through the existing page direction and responsive behaviour through the existing prototype CSS plus a mobile/desktop scoped minimum height.

No hardcoded Mission, Vision or Strategic Goals copy remains in the component.

## Permissions and security

- Mission/Vision management requires `homepage.update`, enforced both by `VisionMissionController` and `UpdateVisionMissionRequest::authorize()`.
- Goals management uses the existing deny-by-default CMS access controls: `pillars.view`, `pillars.create`, `pillars.update`, `pillars.delete`, `pillars.publish` and `pillars.unpublish`, checked through `CmsAccess`.
- Public queries only read published content. Draft, scheduled, expired and soft-deleted goals are excluded by existing model scopes.
- Titles/descriptions are serialized with the existing exact-locale and rich-text sanitization rules. Vue interpolates Mission/Vision as text and uses interpolated goal fields, never `v-html`.

## Tests and verification

New coverage lives in `tests/Feature/HomepageMissionVisionGoalsIntegrationTest.php`. It verifies:

- Bilingual Mission/Vision bodies and authoritative goal titles in the homepage Inertia payload.
- Goal ordering and exclusion of draft goals.
- No seeded configuration fallback when organization translations are missing.
- Existing section visibility controls independently hide goals and statements.
- Dashboard edits reach the homepage payload and invalidate caches.
- Invalid dashboard submissions are rejected without changing homepage content.
- Unauthorized users cannot modify Mission/Vision or goals.
- The Vue component reads `pillar-*` items, contains empty states and keyboard/accessibility hooks, and contains no hardcoded Mission/Vision copy.

Existing suites that exercise the same architecture: `VisionMissionManagementTest`, `StrategicGoalsPublicPageTest`, `StrategicGoalsCmsTest`, `PrototypeHomepageTest`, `CentralizedCmsTest` and `HomepageBackendIntegrationTest`.

Commands used for verification are recorded in the final implementation report. `npm run lint` is not available in this project (no `lint` script), and `vue-tsc` is not installed and there is no `tsconfig.json`; `npm run build` is the available frontend validation.

## Limitations

- `value-*` items under the Vision tab are legacy inline homepage rows. They are backend-provided and publication-filtered, but they do not have a dedicated CMS editor. No duplicate editor was added.
- The homepage goals tab intentionally consumes the same published `StrategicPillar` records as `/about/objectives`; it does not create a separate “homepage goals” dataset.
- Browser-driven Playwright coverage was not added for this task; the dashboard-to-Inertia flow is covered by HTTP feature tests and the Vue rendering contract by source assertions.
