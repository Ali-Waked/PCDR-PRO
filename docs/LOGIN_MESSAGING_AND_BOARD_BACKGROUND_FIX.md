# Login Messaging And Board Background Fix

## Scope

- Refined the login branding copy to institutional portal messaging.
- Fixed the Board page final pre-footer content section to use the shared white/surface background treatment.
- Preserved authentication behavior, routes, sessions, security, logo/SVG assets, organization identity, slogan, and footer.

## Previous Login Text

### Arabic
- Eyebrow: `وصول تحريري آمن`
- Title/supporting statement: `أمِن السردية. اختم خدمة المجتمع.`
- Supporting text: `سجّل الدخول لإدارة الموقع العام والمحتوى التحريري والرسائل ضمن سير عمل واضح ومسؤول.`

### English
- Eyebrow: `Secure editorial access`
- Title/supporting statement: `Steward the story. Serve the community.`
- Supporting text: `Sign in to manage the public website, editorial content and inquiries with a clear, accountable workflow.`

## Replacement Login Text

### Arabic
- Brand: `PCDR`
- Organization: `جمعية العمل التشاركي في الأزمات والكوارث الخيرية – قطاع غزة`
- Eyebrow / Section Label: `بوابة الإدارة والعمل المؤسسي`
- Supporting Description: `مساحة موحّدة لإدارة أعمال الجمعية، وتنظيم مواردها، وتعزيز كفاءة العمل المؤسسي.`
- Strategic Slogan: `من الاستجابة الإنسانية إلى التعافي والتنمية المستدامة`

### English
- Brand: `PCDR`
- Organization: `Participatory Community for Disaster Response`
- Eyebrow / Section Label: `Institutional Management Portal`
- Supporting Description: `A unified workspace to manage the association's operations, organize its resources, and strengthen institutional effectiveness.`
- Strategic Slogan: `From humanitarian response to recovery and sustainable development`

## Translation And Implementation Notes

- Translation architecture preserved; text remains in translation/config sources, not hardcoded in Vue.
- Arabic/English login messaging updated in `lang/ar/website.php` and `lang/en/website.php`:
  - `ui.dashboard_secure_workspace`
  - `ui.dashboard_auth_title`
  - `ui.dashboard_auth_text` (kept aligned with the new supporting description)
- Login branding markup updated in `resources/js/Layouts/AuthLayout.vue` to render the supporting description with a dedicated class (`pc-auth__description`) for appropriate hierarchy/spacing.
- Strategic slogan continues to come from existing site identity/config (`config/website.php` / shared Inertia site props); no slogan text change was made.
- `BrandIntro.vue` logo, animation, and identity rendering were preserved; it still uses `t('site.slogan')`.

## Board Background Root Cause

- Board page: `resources/js/Pages/Public/About/Board.vue` rendered its final content section as `section.board-stage` with `background: var(--stage)` and deep/on-deep text colors. `PageHero` also passed `next="stage"`, making the hero curve blend into the stage color.
- Objectives page reference: `resources/js/Pages/Public/About/Objectives.vue` uses `ProStandalonePage.vue`. The final `.standalone-section` sits on the standalone body/surface styling; even sections use `var(--surface)` and the surface token resolves to `#FFFFFF` in the light theme (`resources/css/pcdr-prototype.css`).
- The discrepancy was caused by Board-specific final-section styling using the dark stage token instead of the shared surface treatment.

## Styling Changes

- `resources/js/Pages/Public/About/Board.vue`
  - Changed `PageHero` from `next="stage"` to `next="surface"`.
  - Changed `.board-stage` from `background: var(--stage); color: var(--on-deep)` to `background: var(--surface); color: var(--ink)`.
  - Updated Board stage-local controls/cards for contrast on white/surface:
    - term chips: line/ink-soft/accent colors
    - chair role/title/button: sand-ink/rule/surface contrast
    - member cards: surface background, line border, ink/rule text, soft hover
    - empty state: ink-soft
  - Did not change global footer, sheet/modal styling, or unrelated Board sections.
- `resources/css/dashboard.css`
  - Added `.pc-auth__description` styling for the new supporting description.
  - Included RTL letter-spacing normalization for `.pc-auth__description`.
  - Adjusted 820px and 560px auth responsive rules so the new institutional description remains readable on mobile while preserving compact layout.

## Tests

### Added/Updated
- `tests/Feature/LoginExperienceTest.php`
  - Added Arabic/English institutional messaging assertions for login Inertia props.
  - Added assertion that AuthLayout uses translation keys and description class, and that old inappropriate strings are absent from locale website translations.
  - Added authentication-preservation test for rebranded login.
- `tests/Feature/BoardModuleTest.php`
  - Added source/CSS contract test asserting Board final section uses shared white surface and no stage background, and that PageHero next is `surface`.

### Executed
- `php -l lang/ar/website.php lang/en/website.php tests/Feature/LoginExperienceTest.php tests/Feature/BoardModuleTest.php` — passed.
- `php artisan test --compact tests/Feature/LoginExperienceTest.php --filter='institutional_messaging|rebranded_login_still'` — started but timed out in this environment before completion.
- `php vendor/bin/phpunit --filter='institutional_messaging|rebranded_login_still' tests/Feature/LoginExperienceTest.php` — timed out in this environment before completion.
- `vendor/bin/pint` on touched PHP files — timed out in this environment before completion; PHP syntax checks passed.

## Visual Verification

- Attempted browser automation/Playwright screenshots in this environment; Chromium/Firefox/Playwright runs timed out or did not produce output before timeout.
- Inspected existing local screenshot artifacts for comparison references:
  - `tests/Browser/screenshots/page-hero/ar-1280-light-ar-about-board.png`
  - `tests/Browser/screenshots/page-hero/ar-1280-light-ar-about-objectives.png`
- Code-level rendered structure was inspected via source and local HTTP responses from `php artisan serve` (`/ar/login`, `/ar/about/board`, `/ar/about/objectives` returned 200), but this is **not** full rendered visual verification.
- Status: **Not fully visually verified in a live browser session due environment browser timeouts**.

## Files Modified

- `lang/ar/website.php`
- `lang/en/website.php`
- `resources/js/Layouts/AuthLayout.vue`
- `resources/css/dashboard.css`
- `resources/js/Pages/Public/About/Board.vue`
- `tests/Feature/LoginExperienceTest.php`
- `tests/Feature/BoardModuleTest.php`
- `docs/LOGIN_MESSAGING_AND_BOARD_BACKGROUND_FIX.md`
