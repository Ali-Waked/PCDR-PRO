# Board of Directors module — implementation plan

## Objective

Deliver the Board of Directors module end to end without replacing the application's
existing public shell or admin dashboard chrome. The public page stays at
`/about/board`; the admin tools live under `/admin/board`.

## Constraints

- Work on `main` in `/root/PCDR/pcdr-pro`; no branch, worktree, push, or destructive Git commands.
- Stage only task files with explicit paths; never `git add .` / `git add -A`.
- Preserve unrelated staged, unstaged, and untracked work.
- Reuse the existing public shell, admin layout, components, translations, media library,
  RbacService, and audit/cache conventions.
- No new packages and no new layouts.
- Seed only clearly marked sample people; never invent real officeholders.
- Publication requires recorded consent; private contact fields stay hidden unless `show_contact`.

## Phases

### Phase 0 — discovery and reference (done)

- Confirmed installed versions: Laravel 13.43, PHP 8.5.12, Inertia Laravel 3.7,
  Vue 3.5, Inertia Vue 3.11, Tailwind 4, PHPUnit 12.
- Confirmed absence of PHPStan, Pest, Ziggy, SSR, TypeScript, and Spatie packages.
- Saved Appendix A as `docs/reference/board-template.html`.
- Recorded discovery choices in `docs/DECISIONS.md`.
- Commit: `9c4232f docs(board): record discovery decisions and reference template`.

### Phase 1 — backend (done)

- Added `board_terms`, `board_term_translations`, `board_members`, and `board_member_translations`
  migrations with soft deletes and the project's translation convention.
- Added enums, models, resources, query/cache services, actions, requests, controller, seeder,
  sitemap coverage, and permission catalog entries.
- Routes use the exact names `board.index`, `admin.board.terms.*`, and `admin.board.members.*`.
- Public queries require consent and publication state; contact data is private by default.
- Commit: `4f35e57 feat(board): add board terms and members module backend`.

### Phase 2 — admin interface (done)

- Added bilingual Vue pages for terms and members using `AppLayout` / `CmsDashboardLayout`,
  `UiIcon`, `FormField`, `DataTable`, `EmptyState`, toast, and confirm components.
- Added permission-gated Board row to `AdminDashboardService` through `BoardQueryService`.
- Added sidebar entries with `board.view` gating and Arabic/English labels.
- Commit: `d85b7cf feat(board): add bilingual admin terms and members interface`.

### Phase 3 — public page (done)

- Replaced the placeholder public page with the Appendix A layout while reusing
  `ProTopStrip`, `ProPillHeader`, `ProPrototypeFooter`, `ProPrototypeSprite`, `Head`,
  and `pcdr-prototype.css`.
- Added term pills, chair highlight, member cards, biography dialog, consent-aware copy,
  bilingual page copy, escaped JSON-LD, and RTL/LTR support.
- Commit: `792acaa feat(board): port public board page to reference layout`.

### Phase 4 — verification and reporting (done)

- Added the missing dark `--stage` token and matched Appendix A's `#0E1830`.
- Updated existing contract tests affected by the new navigation entries, canonical
  public route name, and seven board permissions.
- Captured Firefox screenshots and metrics at 390px and 1280px in light and dark themes.
- Ran the available gates and recorded unavailable/failing gates honestly.
- Wrote `docs/BOARD_WIRING_REPORT.md` and appended Phase 3/4 choices to `docs/DECISIONS.md`.

## Verification status

| Gate | Status |
| --- | --- |
| `./vendor/bin/pint --test --format agent` (task files) | pass |
| Full Pint scan | blocked by an unrelated untracked test file with an unused import |
| `./vendor/bin/phpstan analyse` | unavailable (not installed) |
| `php -d memory_limit=1G vendor/bin/phpunit` | Board tests pass; full suite has 5 unrelated failures |
| `npm run lint` | unavailable (no script configured) |
| `npx vue-tsc --noEmit` | unavailable (no TypeScript config/dependency) |
| `npm run build` | pass |
| Firefox browser comparison | pass; deviations documented in the wiring report |

## Follow-up not in scope

- Resolve the five unrelated suite failures and the untracked `HomepageFirstSwiperImageTest.php`
  in separate work.
- Install PHPStan/TypeScript/vue-tsc only if the project chooses to adopt them; no packages
  were installed for this module.
