# Vision & Mission Management

## Scope

This feature makes the existing public Vision & Mission page database-backed without redesigning it. The page component, its prototype shell, icons, animations, responsive rules and RTL/LTR behavior are unchanged.

Public page:

- Route: `/{locale}/about/vision`
- Controller: `app/Http/Controllers/Public/AboutChildController.php`
- Inertia page: `resources/js/Pages/Public/About/Vision.vue`
- Presentation shell: `resources/js/Components/RedesignHome/ProStandalonePage.vue`
- Presentation mapping: `resources/js/Support/standaloneChildPage.js` (`aboutVisionPage()`)

The public page uses the `statements` block with a single fixed `id="vision"` section and two cards: Vision and Mission. The page titles, eyebrows and leads remain fixed interface copy in `standaloneChildPage.js`; only the statement titles and bodies are loaded from the database.

## Exact existing frontend content discovered

These were the published values in `config/website.php` before integration. They are now the exact one-time database initialization values.

### Arabic Vision (`الرؤية`)

`الريادة في العمل الإنساني والتنموي التشاركي، والمساهمة في بناء مجتمع فلسطيني أكثر قدرة على الصمود والتعافي، يتمتع فيه الأفراد والأسر بالكرامة والعدالة وتكافؤ الفرص.`

### English Vision (`Our vision`)

`To lead participatory humanitarian and development work and to contribute to building a Palestinian society more capable of resilience and recovery, in which individuals and families enjoy dignity, justice and equal opportunity.`

### Arabic Mission (`الرسالة`)

`تنسيق الجهود الإنسانية وتعزيز الشراكات المحلية والدولية، وتقديم الاستجابات الإغاثية والتنموية المتكاملة، وتمكين الفئات الأكثر هشاشة، وتحسين الظروف المعيشية للأسر المتضررة والفقيرة، من خلال برامج مهنية ومستدامة تقوم على المشاركة المجتمعية والشفافية والمساءلة.`

### English Mission (`Our mission`)

`To coordinate humanitarian efforts, strengthen local and international partnerships, deliver integrated relief and development responses, empower the most vulnerable groups and improve the living conditions of affected and poor families through professional and sustainable programmes founded on community participation, transparency and accountability.`

Supporting display copy discovered with the page:

| Locale | Eyebrow | Page title | Lead |
| --- | --- | --- | --- |
| `ar` | `تعارف` | `رؤيتنا` | `رؤية الجمعية ورسالتها كما تنشرها المصادر المعتمدة.` |
| `en` | `Who we are` | `Our vision` | `The published vision and mission of the association.` |

## Database architecture

No new content table or migration was introduced. An authoritative source already existed:

- `website_organizations` — single shared identity record.
- `website_organization_translations` — locale rows with `vision_title`, `vision`, `mission_title` and `mission`.
- Models: `App\Models\WebsiteOrganization`, `App\Models\WebsiteOrganizationTranslation`.
- Unique constraint: `(website_organization_id, locale)` prevents duplicate locale records.

`App\Services\VisionMissionService` is the single read/write boundary:

- `initialize()` seeds missing organization and locale rows using the exact values above.
- `translations()` returns safe administrative form values without writing.
- `payload($locale)` returns DB-only `vision`/`mission` titles and bodies for public rendering.
- `update()` writes only `vision` and `mission` for configured locales and flushes the homepage cache.

The same organization record already feeds the homepage About/Vision tabs through `HomepageService::applyOrganizationOverrides()` and the internal About content through `PublicContentService::about()`. No parallel storage was added.

## Admin management

Route: `/{locale}/cms/vision-mission`

| Method | Named route | Purpose |
| --- | --- | --- |
| `GET` | `cms.vision-mission.edit` | Render the management page |
| `PUT` | `cms.vision-mission.update` | Validate and save content |

Controller: `app/Http/Controllers/Cms/VisionMissionController.php`
Form Request: `app/Http/Requests/Cms/UpdateVisionMissionRequest.php`
Page: `resources/js/Pages/Cms/VisionMission/Edit.vue`

Navigation item `vision_mission` is in the existing `content` group in `config/admin_navigation.php`, labelled `الرؤية والرسالة` / `Vision & Mission`. It reuses the `UiIcon` `eye` icon in both sidebar renderers.

The editor provides four plain-text textareas (Arabic Vision, Arabic Mission, English Vision, English Mission), explicit `dir="rtl"` / `dir="ltr"` editing, per-field validation errors, a live two-locale preview, a spinner and disabled button while saving, an inline save confirmation, a generic submission error, and responsive two-column / single-column layout using existing dashboard classes.

The public page renders escaped plain text, so no rich-text editor or HTML sanitization layer is needed or introduced.

## Permissions and validation

The feature uses the existing `homepage.update` CMS permission only. There is no new permission or parallel authorization system.

Authorization is enforced in three places:

1. Route middleware `cms:homepage.update` on both admin routes.
2. `CmsAccess::allows($user, 'homepage.update')` in the controller.
3. `UpdateVisionMissionRequest::authorize()` using the same `CmsAccess` seam.

Validation requires non-empty strings for all four values (`translations.{ar,en}.{vision,mission}`), with a 10,000-character maximum. Only configured locales are written, and only `vision` and `mission` are fillable in the update path. Successful saves are recorded through `AuditService` as `cms.vision_mission.update`.

## Public rendering flow

```text
Admin editor
  -> UpdateVisionMissionRequest validation
  -> VisionMissionController::update()
  -> VisionMissionService::update()
  -> website_organization_translations
  -> VisionMissionService::payload(locale)
  -> PublicContentService::aboutVision()
  -> Public/About/Vision.vue
  -> ProStandalonePage.vue (unchanged)
```

`aboutVision()` now derives `vision` and `mission` strictly from `VisionMissionService::payload()`. `config/website.php` is used only by `initialize()` and is not a runtime fallback on the Vision page. If database rows are genuinely missing, the payload returns `null` bodies; the existing page then shows its fixed card title and empty-state behavior rather than silently reintroducing hardcoded institutional copy.

## Cache behavior

The public homepage caching strategy is unchanged. `VisionMissionService::initialize()` and `VisionMissionService::update()` both call `HomepageService::flush()`, which invalidates the locale-specific cached homepage section payloads. The Vision page itself reads the organization record directly on each request, so an admin save is immediately visible there.

## Initialization behavior

`CmsStructureSeeder::seedOrganization()` now delegates to `VisionMissionService::initialize()`. The service uses `firstOrCreate()` for the organization and each locale row, so:

- the first run writes the exact original frontend values;
- later runs do not overwrite administrator edits;
- no duplicate organization or locale rows are created.

No executed migration was modified.

## Tests performed

Focused Laravel suites (36 tests, 1,617 assertions) passed:

- `tests/Feature/VisionMissionManagementTest.php`
- `tests/Feature/AdminNavigationReorganizationTest.php`
- `tests/Feature/PublicChildPagesTest.php`
- `tests/Feature/CentralizedCmsTest.php`

Coverage includes exact initial values, idempotent seeding and preservation of edits, authorized page access and updates, unauthorized access denial, server-side validation, DB-only AR/EN public rendering, missing-data behavior without config fallback, updated public content, unchanged public component structure, duplicate prevention, routes, navigation and translations.

Full Laravel suite: 695 tests, 692 passed, 3 pre-existing unrelated failures:

- `GlobalUxRefinementTest::test_media_pagination_exposes_real_range_metadata_and_preserves_filters`
- `PreviewInitializationTest::test_preview_initialization_migrates_seeds_once_and_is_restart_safe`
- `ThemePreferenceTest::test_shell_remains_pinned_and_runtime_applies_the_theme`

Node tests: 63 tests, 60 passed, 3 pre-existing unrelated failures in `tests/global-ux.test.mjs` and `tests/selection-system.test.mjs`.

PHP syntax checks passed for all changed PHP files. `vendor/bin/pint --dirty --format agent` passed. `npm run build` succeeded.
