# Vision, Goals, Mission Tabs and Complaint Form Fixes

## Scope
- Repository: `/root/PCDR/pcdr-pro`
- Branch: `main` (no worktrees)
- Preserved unrelated dirty/untracked work; task commit stages only task-related files.

## Root Causes

### Vision / Goals / Mission homepage tabs
- `config/cms_structure.php` registered `vision_mission` as a combined section and `objectives` as a separate section, but Content Management hid `objectives` and exposed the combined `vision_mission` entry; Goals had no independent CMS management entry.
- `WebsiteStructureService::hiddenFromContentManagement()` hid `objectives`, preventing Goals visibility control in Content Management.
- `HomepageService::mergeSourceSections()` added default about tab labels without verifying that the Vision/Mission/Goals source sections were available when dedicated sections existed.
- `ProAboutTabs.vue` rendered tabs in Mission/Objectives/Vision order and defaulted to Mission.
- Vision/Mission content and principles were tied to legacy `vision_mission`/`about` item ownership, so splitting visibility required compatibility handling.

### Complaint preferred reply language
- `resources/js/Pages/Public/Complaints.vue` always showed `locale` as “Preferred reply language”.
- `StoreComplaintRequest` required `locale` for every submission, including anonymous submissions with no contact details.
- Anonymous submission cleared identity fields but still implied a direct-reply language preference was needed.

### Vision page cards
- `ProStandalonePage.vue` rendered `statements` blocks with `.standalone-grid`, and `resources/css/pcdr-prototype.css` defined `.standalone-grid` as `repeat(auto-fill,minmax(min(100%,260px),1fr))`, producing narrow cards, leftover row space, small text, and extra empty space.
- The statements rendering was shared by `ProStandalonePage`; only the Vision page uses `type: 'statements'` (`resources/js/Support/standaloneChildPage.js`), so the fix was scoped as a statements variant.

### Principles section
- Principles already existed in backend/admin as `HomepageSectionItem` `value-*` records managed by `Cms/VisionMissionController` under `/cms/vision-mission`; they were rendered on the homepage Mission tab but not on the public `/about/vision` page.

## Previous Behavior
- Homepage tabs order was Mission, Goals, Vision; Goals visibility was not independently manageable in Content Management.
- Disabling combined Vision/Mission did not provide independent Vision and Mission controls.
- Complaint form always displayed and required preferred reply language, even for anonymous no-contact submissions.
- Vision page showed two narrow white statement cards not filling the row.
- Public Vision page showed no Principles section.

## Implemented Changes

### CMS structure / visibility
- Added dedicated homepage sections in `config/cms_structure.php`: `vision`, `objectives` (Goals label), `mission`; kept legacy `vision_mission` for compatibility but hidden from Content Management.
- Updated presentation merge: `about => [vision_mission, vision, objectives, mission]`.
- Added item prefixes for `vision`/`mission` while keeping legacy `vision_mission` prefixes.
- `WebsiteStructureService` now unhides `objectives` and hides legacy `vision_mission` from Content Management; adds manage URLs for `vision`, `mission`, `vision_mission` to `cms.vision-mission.edit`.
- `WebsiteStructureService` idempotently ensures registry sections exist when loading CMS structure; new `vision`/`mission` sections inherit enabled state from legacy `vision_mission` when present.
- `CmsStructureSeeder` seeds `vision`/`mission` sections idempotently and inherits legacy `vision_mission` enabled state; no longer moves `value-*` out of `about` to avoid breaking principle management.

### Homepage tabs
- `ProAboutTabs.vue` tab order is now **Vision, Goals, Mission**; default active tab is Vision.
- Tab buttons render only for available/enabled tabs. If all three tabs are unavailable, the section is not rendered (no empty tab-navigation container).
- Enabled tabs with no published content keep existing empty-state messages.
- `HomepageService::shouldAddDefaultTabLabel()` / `aboutTabAvailable()` only adds Vision/Mission tab labels when their dedicated section is available, or falls back to legacy `vision_mission` only when the dedicated DB section does not exist.

### Principles management / public display
- Kept existing admin module: `Cms\VisionMissionController` + `/cms/vision-mission` routes + `HomepageSectionItem` `value-*` records. No new CMS module created.
- `VisionMissionController` principle payload/resolve/reorder made compatible with `value-*` records in `about` and legacy `vision_mission`.
- Public `PublicContentService::aboutVision()` now returns `principles` (published only, ordered by `sort_order` then `id`, localized with fallback flag, no admin-only fields).
- Added `public.principles.{locale}` cache in `PublicContentService`; invalidated by `HomepageService::flush()` and principle CRUD in `VisionMissionController`.
- `standaloneChildPage.aboutVisionPage()` adds a `principles` block only when published principles exist.
- `ProStandalonePage.vue` renders principles block with spec-compliant design: sand-100 container, 4px start sand accent, h3 heading, intro, wrapping pills, disclosure panels only when descriptions exist, keyboard/Esc/focus handling, logical CSS, focus ring, reduced-motion handling.

### Complaint form preferred reply language
- `Complaints.vue` hides preferred reply language field when `is_anonymous` is true (no contact info).
- Anonymous hint updated in AR/EN to clearly state: complaint can be submitted without identifying information; if no contact details are provided, organization cannot send a direct response or request additional information.
- `StoreComplaintRequest` makes `locale` required only when reply is possible (identified submission; anonymous submissions with no usable contact method do not require it). Locale, when provided, is validated against configured locales.
- `StoreComplaintRequest` defaults missing anonymous locale to app locale for internal record safety; identity fields remain cleared for anonymous submissions.
- `ComplaintService` keeps `preferred_locale` null for anonymous submissions and stores locale for internal processing/confirmation context.

### Vision page card layout
- Replaced statements `standalone-grid` usage with a scoped `standalone-statements` variant in `ProStandalonePage.vue`.
- Layout: 1 column <640px, 16px gap; >=640px two columns `repeat(2,minmax(0,1fr))`, 24px gap; >=1024px 32px gap; equal stretched heights; 100% content width.
- Vision card: `#DAC3A3` bg, `#25334B` text/heading. Mission card: `#3E5172` bg, `#DAC3A3` heading, `#FFFFFF` body.
- Radius 6px, no shadow, padding 28/36/40px, heading 30px/clamp 36-40px, 48x3px accent line, body 17/18px, line-height 2, start-aligned, `text-wrap:pretty`, ~70ch max.
- No fixed height/min-height/extra bottom space. No changes to shared `standalone-grid` used by articles/editorial/members/goals blocks.

## CMS Data Mapping
- **Vision tab**: section key `vision` (presentation `about`), visibility controls homepage Vision tab; content comes from shared WebsiteOrganization vision via existing payload and merged items.
- **Goals tab**: section key `objectives` (presentation `about`), visibility controls homepage Goals tab; content comes from published StrategicPillars/hydrated `pillar-*` items.
- **Mission tab**: section key `mission` (presentation `about`), visibility controls homepage Mission tab; content comes from shared WebsiteOrganization mission via existing payload and merged items.
- **Principles**: `HomepageSectionItem` records with `item_key` like `value-%`, stored in `about` section (legacy compatibility for `vision_mission`), managed through `/cms/vision-mission` principle CRUD; public page reads published items only.
- **Legacy compatibility**: `vision_mission` section remains in registry/DB for compatibility and merge fallback, hidden from Content Management.

## Tab Visibility Rules
- Disabled tab: tab button hidden completely; no empty/clickable tab; no disabled-tab empty state.
- Enabled tab with no published content: existing empty-state message shown.
- All three Vision/Goals/Mission tabs unavailable: about tabs section is not rendered.
- News/Projects tabs: unchanged from previous fix (disabled hidden, enabled empty shows empty state, section hidden if all unavailable).

## Complaint Anonymity / Contact / Preferred Reply Language
- Anonymous complaints can be submitted without identifying information.
- If no contact details are provided, organization cannot send a direct response or request additional information; preferred reply language field is hidden and not required.
- Identified submissions provide contact method/details and select preferred reply language (validated against configured locales).
- Backend enforces validation rules; frontend hiding is not the only control.
- Confidential identity/contact fields remain hidden from public/unauthorized surfaces by existing model/request rules.

## Principles Step A Report (Existing Backend)
- Admin routes: `routes/web.php` CMS group under `/cms/vision-mission` - edit/update vision-mission, and principles store/update/delete/toggle/reorder (`cms.vision-mission.*`).
- Controller: `app/Http/Controllers/Cms/VisionMissionController.php`.
- Model/table: `App\Models\HomepageSectionItem` / `homepage_section_items` with `HomepageSectionItemTranslation` / `homepage_section_item_translations`.
- Fields used by principles: `item_key` (`value-*`), `sort_order`, `is_published`, `tab`, translations `title`/`label` per locale; admin form edits AR/EN title, enabled state, order via reorder.
- Permissions: `cms.homepage.view` for edit, `cms.homepage.update` for mutations (via route middleware); also controller checks `homepage.view/update`.
- Workflow/public visibility: public includes only eligible/published items (`isEligibleNow()` and `is_published` true) from enabled/published `about`/legacy `vision_mission` sections.
- Public consumption pattern: controllers use `PublicContentService`/service payloads passed as Inertia props; Vue reads from props and maps through support helpers/components.
- Existing records: not queried in this sandbox (DB not inspected directly); code supports existing `value-*` records in `about` or legacy `vision_mission`.
- Gaps addressed: public Vision page had no principles prop/rendering; cache invalidation for public principles added. No migrations required.

## Duplicate Heading (Report Only - Not Removed)
- Public Vision page: `resources/js/Pages/Public/About/Vision.vue` renders `ProStandalonePage` with page title from `standaloneChildPage.aboutVisionPage()`.
- `resources/js/Support/standaloneChildPage.js` sets `title: copy.vision` (used by hero h1) and also creates block `kicker: copy.vision, title: vision.title || copy.vision`, rendered as section h2 by `resources/js/Components/RedesignHome/ProStandalonePage.vue` around block header rendering.
- Result: hero h1 and first section h2/eyebrow repeat "رؤيتنا / Our vision". Not changed in this task per instructions.

## Tests Executed and Results
- `php -n -l` on touched PHP files: **PASS**.
- `npm run build`: **running/completed status recorded in final report** (background in sandbox; see command output).
- `vendor/bin/pint --dirty` / `php artisan test`: **BLOCKED in this sandbox** - PHP with normal ini/extensions hangs/timeouts; only `php -n -l` is reliable.
- Browser/E2E: **not executed** in this sandbox due environment/runtime constraints; no claims made.

## Principles Seeder (Unexecuted)
- Created: `database/seeders/PrinciplesSeeder.php`
- Idempotent: `firstOrCreate`/`updateOrCreate`-style safe creation by stable keys; does not overwrite existing records/translations.
- Run manually only if needed: `php artisan db:seed --class=Database\\Seeders\\PrinciplesSeeder`
