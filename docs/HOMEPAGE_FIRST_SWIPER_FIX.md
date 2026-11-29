# Homepage first Swiper image fix

## Root cause

The first homepage Swiper is `ProHeroCarousel.vue`. It receives the public `sections` prop from `HomeController`, filters hero items by the backend-provided `slide === true` flag, and passes each item through `useHomepageContent().mediaUrl(item)` before binding the result to `<img :src="slide.media">`.

The CMS save path was already correct:

1. `HeroSection.vue` saves the selected Media Library record as `media_id`.
2. `SaveSectionContentRequest` validates that ID with `Media::query()->images()->public()->whereKey($mediaId)->exists()`.
3. `SectionContentService::save()` stores the association on the existing `homepage_section_items` row and flushes the homepage cache.
4. `HomepageService::serializeItem()` calls `serializeMedia()`, which emits `MediaUrl::for()` / `Storage::disk()->url()`.
5. `HomeController` passes that payload to `Home.vue` as Inertia `sections`.

The break was in step 5's frontend consumer. `useHomepageContent().mediaUrl()` reused `safeUrl()`, the link policy that deliberately allows only `https://` absolute URLs. Public storage URLs are generated from `APP_URL`; in local and staging installations `APP_URL` uses `http://`, so a valid URL such as `http://localhost:8000/storage/media/hero/slide-1.jpg` was rejected and returned as an empty string. The slide element rendered with no usable `src`, which made the selected CMS image appear missing even though the association, serialization, and cache invalidation were all working.

## Fix

`resources/js/composables/useHomepageContent.js` now has a dedicated `safeMediaUrl()` validator used only by `mediaUrl()`:

- accepts `http://` and `https://` absolute media URLs;
- accepts same-origin relative URLs, including signed private download routes;
- rejects non-string values, blank or whitespace-padded values, other schemes, protocol-relative URLs, backslashes, encoded backslashes, and control characters;
- leaves the existing `safeUrl()` link policy unchanged, so editorial links remain restricted to approved internal paths, anchors, and `https://` destinations.

No backend, database, migration, role, permission, or dependency changes were required. No production data was changed. No duplicate Media Library record or file is created; the CMS item continues to reference the existing media row. `ProMediaGallery.vue` and `ProStories.vue` also use this shared helper and benefit from the same correction.

The existing component behavior was preserved unchanged: backend-controlled slide membership and ordering, `object-fit:cover` responsive image styling, empty state, image-error fallback, play/pause control, pagination bars, keyboard/touch navigation, and autoplay.

## Files changed for this fix

- `resources/js/composables/useHomepageContent.js` — separate media URL validation from the link validator.
- `tests/homepage-content.test.mjs` — frontend regressions for public/signed media URLs, unsafe URL rejection, slide ordering, and unchanged Swiper/CMS/CSS behavior.
- `tests/Feature/HomepageFirstSwiperImageTest.php` — end-to-end CMS-to-public-Inertia coverage.
- `docs/HOMEPAGE_FIRST_SWIPER_FIX.md` — this report.

## Verification

### Frontend

`node --test tests/homepage-content.test.mjs`

- 11 tests, 11 passed, 0 failed.
- Includes a failing-before-fix case for `http://localhost:8000/storage/...` and checks that unsafe schemes remain rejected.
- Checks that CMS slide order produces the expected ordered image URLs.
- Checks the existing carousel source for empty state, fallback, controls, pagination, autoplay, keyboard/touch navigation, backend slide membership, CMS media binding, and responsive `object-fit:cover` CSS.

### Backend and integration

`php artisan test --compact tests/Feature/HomepageFirstSwiperImageTest.php tests/Feature/CmsIntegrityAndHeroMediaTest.php tests/Feature/HeroAndTickerCmsTest.php tests/Feature/RedesignHomepageFrontendTest.php tests/Feature/PrototypeHomepageTest.php`

- 26 tests, 26 passed, 1335 assertions.
- The new suite drives the real CMS editor routes and then the anonymous public Inertia homepage:
  - warms the homepage cache before saving, proving `SectionContentService` invalidates it without a manual flush;
  - verifies the CMS editor lists the selected media and shows the saved association on reopen;
  - verifies the public payload contains the selected media ID, `http://` storage URL, alt text, title, and `slide: true`;
  - verifies saved order and reorder changes in the public payload;
  - verifies deleting a slide removes it publicly while the Media Library row and stored file remain;
  - verifies authorization and rejection of missing, restricted, and non-image media IDs;
  - verifies a slide without media stays safely in the payload with `media: null` instead of inventing a placeholder.

### Formatting, build, and diff

- `vendor/bin/pint tests/Feature/HomepageFirstSwiperImageTest.php --format agent` — passed after removing one unused import.
- `npm run build` — succeeded; only pre-existing advisory warnings about optional `fontaine` fallback optimization, a large JS chunk, and plugin timings.
- `git diff --check` on the task files — clean.

### Full suite

`php -d memory_limit=512M vendor/bin/phpunit --colors=never`

- 745 tests, 741 passed, 20610 assertions, 4 failed.
- The four failures are unrelated to this fix and match the pre-existing failure areas:
  - `GlobalUxRefinementTest::test_media_pagination_exposes_real_range_metadata_and_preserves_filters` — extra media filter keys in the paginator metadata.
  - `PreviewInitializationTest::test_preview_initialization_migrates_seeds_once_and_is_restart_safe` — preview initialization seed count.
  - `PublicSiteSettingsIntegrationTest::test_public_display_locations_all_consume_the_central_site_payload` — `BrandIntro.vue` does not consume the central logo setting.
  - `ThemePreferenceTest::test_shell_remains_pinned_and_runtime_applies_the_theme` — fingerprint hash mismatch.
- No homepage, Swiper, `useHomepageContent`, CMS content save, or media URL test failed.

## Scope and limitations

- `ProHeroCarousel.vue`, `Home.vue`, `MediaUrl.php`, `HomepageService.php`, `SectionContentService.php`, and the CMS editor were inspected but intentionally not redesigned or changed.
- The Node frontend test uses source-level assertions for template/CSS behavior because this project does not include a Vue component test renderer. Actual URL behavior and ordering are exercised directly through the composable; the public HTTP Inertia test proves the backend emits a renderable image URL.
- The integration test uses `Storage::fake('public')` with an explicit `http://localhost:8000/storage` base URL so no real media file or production data is touched.
