# Board of Directors wiring report

Date: 2026-11-29

## Scope

This report records how the Board of Directors module was wired into the existing
application, what was verified, and where the rendered page differs from Appendix A
(`docs/reference/board-template.html`). No new layout, header, footer, or package was
introduced. No real person is represented by seed data.

## Wiring summary

| Area | Implementation |
| --- | --- |
| Public route | `GET /{locale}/about/board` named `board.index`; legacy `public.about.board` remains a `HEAD` alias on the same URI. |
| Admin routes | `admin.board.terms.*` and `admin.board.members.*`, including `terms.make-current`, `terms.start-next`, and `members.reorder`. |
| Permissions | `board.view`, `board.create`, `board.update`, `board.delete`, `board.publish`, `board.reorder`, `board.restore`. `content-editor` gets reorder but not publish. |
| Backend | `BoardTerm`, `BoardMember`, translations, `BoardQueryService`, `BoardCache`, save/publish/reorder actions, form requests, resources, controller, and sitemap integration. |
| Admin UI | `Pages/Admin/Board/Terms/*` and `Pages/Admin/Board/Members/*` using the existing `AppLayout`/`CmsDashboardLayout`, `UiIcon`, `FormField`, `DataTable`, `EmptyState`, toast, and confirm components. A permission-gated Board row was injected into `AdminDashboardService`. |
| Public UI | `Pages/Public/About/Board.vue` reuses `ProTopStrip`, `ProPillHeader`, `ProPrototypeFooter`, `ProPrototypeSprite`, `Head`, and `pcdr-prototype.css`. |
| i18n | Existing `useI18n()` / `useLocale()` helpers; page-level bilingual copy avoids edits to shared website dictionaries. |
| Privacy | Public queries require `consent_obtained`, non-null `consent_date`, and `published_at <= now()`. `email`, `phone`, `consent_note`, `consent_date`, and `consent_obtained` stay private; only contact fields appear when `show_contact` is true. |
| Sample data | `BoardSeeder` is explicitly demo-only. Names and biographies are labelled as sample/illustrative data. |

## Commits

- `9d89d92` `fix(ui): make login intro logo container circular`
- `9c4232f` `docs(board): record discovery decisions and reference template`
- `4f35e57` `feat(board): add board terms and members module backend`
- `d85b7cf` `feat(board): add bilingual admin terms and members interface`
- `792acaa` `feat(board): port public board page to reference layout`

The current Phase 4 commit adds the dark-stage token fix, the affected contract-test
updates, and the three documentation files required by the plan.

## Verification gates

| Gate | Command | Result | Notes |
| --- | --- | --- | --- |
| Pint (task files) | `./vendor/bin/pint --test --format agent tests/Feature/AdminNavigationReorganizationTest.php tests/Feature/LocalizedUrlFallbackTest.php tests/Feature/UnifiedRolesPermissionsTest.php tests/Feature/BoardModuleTest.php` | pass | No formatting issues in Board files. |
| Pint (full scan) | `./vendor/bin/pint --test --format agent` | fail | Only `tests/Feature/HomepageFirstSwiperImageTest.php`, an unrelated untracked file, has an unused import. It was left untouched because it is not part of this task. |
| PHPStan | `./vendor/bin/phpstan analyse` | unavailable | PHPStan is not installed or configured in this project. |
| PHPUnit (Board) | `php artisan test --compact tests/Feature/BoardModuleTest.php` | pass | 15 tests, 275 assertions. |
| PHPUnit (affected contracts) | `php artisan test --compact tests/Feature/AdminNavigationReorganizationTest.php tests/Feature/LocalizedUrlFallbackTest.php tests/Feature/UnifiedRolesPermissionsTest.php` | pass | 48 tests, 2192 assertions after updating expectations for board navigation, the canonical route name, and seven board permissions. |
| PHPUnit (full suite) | `php -d memory_limit=1G vendor/bin/phpunit` | partial | 741 tests, 736 passed, 20454 assertions, 5 unrelated failures. `php artisan test` still spawns children at PHP's default 128M and exhausted memory, so the direct runner was used with a 1G limit. |
| npm lint | `npm run lint` | unavailable | No `lint` script is configured in `package.json`. |
| Vue type check | `npx vue-tsc --noEmit` | unavailable | No TypeScript config or `vue-tsc` dependency; the project is JavaScript-only. |
| Build | `npm run build` | pass | 874 modules transformed. Warnings about optional `fontaine` and a >500 kB chunk are non-blocking and pre-existing. |
| Login-intro E2E | Firefox Playwright `npm run test:e2e -- --grep ...` for login intro | pass | 11 assertions passed for the circular-logo commit. Chromium was unusable in this environment due to `GPU process exited unexpectedly: exit_code=133`. |

### Full-suite failures unrelated to Board

1. `GlobalUxRefinementTest::test_media_pagination_exposes_real_range_metadata_and_preserves_filters` — extra media filters (`date_from`, `date_to`, `kind`) in the current media UI.
2. `HomepageFirstSwiperImageTest::test_example` — untracked test without `RefreshDatabase`; hits a missing `settings` table.
3. `PreviewInitializationTest::test_preview_initialization_migrates_seeds_once_and_is_restart_safe` — seed-once counter is 0 instead of 1.
4. `PublicSiteSettingsIntegrationTest::test_public_display_locations_all_consume_the_central_site_payload` — `BrandIntro.vue` no longer contains `site.value?.logo`.
5. `ThemePreferenceTest::test_shell_remains_pinned_and_runtime_applies_the_theme` — expected theme hash does not match the current shell hash.

None of these files or behaviours were changed by the Board module.

## Browser comparison

Firefox was used at 390px and 1280px in light and dark themes. Screenshots are in
`/tmp/opencode/board-visual/` (`ref-*.png`, `app-*.png`) and raw metrics are in
`/tmp/opencode/board-visual/results.json`. The app was served with an explicit
`APP_ENV=e2e APP_URL=http://127.0.0.1:8070 DB_CONNECTION=sqlite DB_DATABASE=/tmp/opencode/board-e2e.sqlite CACHE_STORE=array SESSION_DRIVER=array php -S ...`
server because `php artisan serve` spawned a child that ignored the environment overrides.

| Target | Width | Theme | Stage background | Stage top | Grid columns | Terms | Cards | Horizontal overflow | Console errors |
| --- | ---: | --- | --- | ---: | ---: | ---: | ---: | --- | --- |
| Reference | 390 | light | `rgb(22, 35, 62)` | 245 | 1 | 2 | 5 | no | none |
| Reference | 390 | dark | `rgb(14, 24, 48)` | 245 | 1 | 2 | 5 | no | none |
| Reference | 1280 | light | `rgb(22, 35, 62)` | 246 | 2 | 2 | 5 | no | none |
| Reference | 1280 | dark | `rgb(14, 24, 48)` | 246 | 2 | 2 | 5 | no | none |
| App | 390 | light | `rgb(22, 35, 62)` | 331 | 1 | 2 | 7 | no | none |
| App | 390 | dark | `rgb(14, 24, 48)` | 331 | 1 | 2 | 7 | no | none |
| App | 1280 | light | `rgb(22, 35, 62)` | 348 | 2 | 2 | 7 | no | none |
| App | 1280 | dark | `rgb(14, 24, 48)` | 348 | 2 | 2 | 7 | no | none |

The initial app dark stage was `rgb(22, 35, 62)` because the built CSS still carried the
light value. Adding `--stage: #0E1830` to both dark blocks in `resources/css/pcdr-prototype.css`
and rebuilding produced the reference value `rgb(14, 24, 48)` in both dark viewports.

## Deviations from Appendix A

- The app renders the real top strip, pill header, footer, and sprite instead of the
  reference's static stubs. This is required by the reuse constraint.
- Because the real public shell is taller, `stageTop` is 331px at 390px and 348px at
  1280px, versus 245px/246px in the reference. The Board content itself remains aligned
  to the same grid and token system.
- The browser `<title>` is `مجلس الإدارة | PCDR — PCDR`; it comes from the existing
  `Head` + site-name convention, while the reference stub uses a bare `مجلس الإدارة`.
- The app displays 7 clearly marked sample member cards; the reference has 5 placeholder
  cards. Card count is data-driven and has no layout impact beyond page length.
- Term count (2), grid columns (1 at 390px, 2 at 1280px), RTL direction, absence of
  horizontal overflow, and absence of console errors match the reference.

## Conclusion

The Board module is wired into the real application shell and passes all Board-specific
and directly affected contract tests. The remaining full-suite failures, Pint finding,
and unavailable static-analysis gates are pre-existing/environmental and are documented
above rather than silently patched or suppressed.
