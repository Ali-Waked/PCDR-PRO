# News, Gallery, Partners, and Pillars Fixes

## Scope
- Repository: `/root/PCDR/pcdr-pro`
- Branch: `main` (no worktrees)
- Task covered: unified news/activities listing, news/success story detail behavior, gallery dialog CRUD, partner directory dialog CRUD, pillars create translation/duplicate-title fix.

## Root Causes
- **News/Activities split**: `/ar/media/news` was rendered as two separate blocks (`news`, `activities`) from `PublicContentService::mediaCenter()` and `standaloneChildPage.mediaNewsPage()`, even though both are Article records.
- **Story cards not navigable**: `ProStandalonePage.vue` stories block rendered static `<li>` content and ignored `item.url`, so success story cards could not open detail pages.
- **Detail back links**: editorial detail pages always used editorial index back URLs (`/news`, `/success-stories`) instead of the media listing pages requested (`/media/news`, `/media/stories`).
- **Gallery create/edit UX**: CMS gallery used an inline editor section in the page, not a dialog/modal.
- **Partner directory create/edit UX**: create/edit rendered the same index page with an inline form section; Add Partner opened a separate create route. Dialog behavior was required.
- **Pillars create translations**: `PillarController::$pageTranslationKey` was `goals`, so create/edit resolved `website.ui.cms_goals_page.*` instead of the requested `website.ui.cms_pillars_page.*` keys. The `cms_pillars_page` AR/EN keys already existed in `lang/*/website.php`.

## Previous Behavior
- `/media/news` showed separate News and Activities blocks.
- Success story cards on the media stories page were not clickable.
- News/success story detail pages returned to `/news` and `/success-stories` index routes.
- Gallery add/edit form appeared inline on the page.
- Partner directory add/edit form appeared inline on the page; create/edit had dedicated routes rendering the same index.
- Pillars create page title/description resolved through `cms_goals_page` keys.

## Implementation

### 1. News and Activities Unified Listing
- `app/Services/PublicContentService.php`: `mediaNews()` now uses `EditorialContentService::index('news', $locale)` and returns unified `items`; keeps `news`/`activities` keys for compatibility.
- `resources/js/Support/standaloneChildPage.js`: `mediaNewsPage()` renders one `editorial` block titled “الأخبار والأنشطة” / “News & Activities”, using `content.items` with fallback to `content.news`.
- Result: news and activity Article records appear in one listing, preserving records/metadata/images/dates/relationships. Projects/success stories are not included (EditorialContentService news query is Article-only).

### 2. News Detail Pages
- Existing detail route/controller reused: `public.news.show` -> `EditorialContentController::newsShow()` -> `EditorialContentService::detail('news', ...)` -> `Public/Editorial/Detail.vue`.
- `app/Http/Controllers/Public/EditorialContentController.php`: for news detail, back link now points to `/[locale]/media/news` with label “العودة إلى الأخبار والأنشطة” / “Back to News & Activities”.
- Detail includes existing supported fields: main image, title, short excerpt/lead, publication date, reading time, full rich-text content, goal/category metadata, and related items. Unpublished/missing records return 404 via existing service query (`published()` + locale translation required).

### 3. Success Stories Detail Pages
- Existing detail route/controller reused: `public.success-stories.show` -> `EditorialContentController::storyShow()` -> `EditorialContentService::detail('success-stories', ...)`.
- `app/Http/Controllers/Public/EditorialContentController.php`: back link now points to `/[locale]/media/stories`.
- `resources/js/Components/RedesignHome/ProStandalonePage.vue`: stories block items with `url` render as accessible links; `.story__link` CSS added in `resources/css/pcdr-prototype.css`.
- `PublicContentService::mediaStories()` already provides story `url`, summary, image, and published-only content; draft/unpublished are excluded by EditorialContentService published query.

### 4. Gallery Dialog Implementation
- `resources/js/Pages/Cms/Gallery/Index.vue`: converted inline editor to modal dialog (`role="dialog"`, `aria-modal`, labelled title, backdrop, Esc close, focus on open, body scroll lock).
- Unsaved changes prompt before closing when form is dirty.
- Existing backend endpoints/validation/payloads preserved (`store`, `update`, `destroy`, `status`); Inertia form submit refreshes listing through existing controller redirects.
- Existing image picker, cover selection, reorder, delete, publish/unpublish, and permissions preserved.

### 5. Partner Directory Dialog Implementation
- `resources/js/Pages/Cms/PartnerDirectory/Index.vue`: converted inline form section to modal dialog with Esc/backdrop close, dirty-change confirmation, focus, and scroll lock.
- Add Partner/Add Category now open dialogs client-side; existing create/edit routes still render the same Index with modal-open props for compatibility.
- Existing backend validation/persistence, logo upload, category/ordering/visibility/status/reorder/delete flows preserved. No new partner management system added.

### 6. Pillars Translation Fix
- `app/Http/Controllers/Cms/PillarController.php`: changed `pageTranslationKey` from `goals` to `pillars` so create/edit uses `website.ui.cms_pillars_page.title/description`.
- `lang/ar/website.php` and `lang/en/website.php` already contain `cms_pillars_page` keys; no new translation mechanism added.
- Create page title/description now resolve through controller-provided props in shared `Cms/Content/Edit.vue`.

## Database / Backend Changes
- No migrations.
- No destructive data changes.
- No new content sources/modules.
- Public news listing query now uses EditorialContentService news index; underlying Article records unchanged.

## Tests Executed
- `php -n -l app/Http/Controllers/Cms/PillarController.php` — PASS
- `php -n -l app/Services/PublicContentService.php` — PASS
- `php -n -l app/Http/Controllers/Public/EditorialContentController.php` — PASS
- `php -n -l tests/Feature/NewsGalleryPartnersPillarsFixesTest.php` — PASS

## Tests Added
- `tests/Feature/NewsGalleryPartnersPillarsFixesTest.php`
  - Unified media news listing includes news and activities, excludes success stories.
  - News detail shows selected record, localized routes/back URL, unpublished/missing return 404.
  - Success story cards expose detail URLs; detail page works; draft hidden.
  - Pillars create page returns translated `cms_pillars_page` title/description in AR/EN.

## Not Executed / Blockers
- `npm run build` — **BLOCKED in this sandbox**. Vite build crashed with `Assertion 'errno == EINTR' failed` / futex error in the proot environment; build could not be confirmed after latest changes.
- `php artisan test` / `vendor/bin/pint --dirty` — **NOT RUN** in this sandbox due previously observed PHP extension/bootstrap hangs/timeouts. New feature tests were added but not executed here.
- Browser/E2E/manual visual QA — **NOT RUN** in this sandbox. No screenshots captured.

## Files Modified
- `app/Http/Controllers/Cms/PillarController.php`
- `app/Http/Controllers/Public/EditorialContentController.php`
- `app/Services/PublicContentService.php`
- `resources/css/pcdr-prototype.css`
- `resources/js/Components/RedesignHome/ProStandalonePage.vue`
- `resources/js/Pages/Cms/Gallery/Index.vue`
- `resources/js/Pages/Cms/PartnerDirectory/Index.vue`
- `resources/js/Support/standaloneChildPage.js`
- `tests/Feature/NewsGalleryPartnersPillarsFixesTest.php`
- `docs/NEWS_GALLERY_PARTNERS_AND_PILLARS_FIXES.md`
