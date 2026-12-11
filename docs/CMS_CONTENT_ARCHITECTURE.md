# CMS content architecture

> **Programs module removed (2026-11-30):** Programs references below are historical. Projects and the neutral `areas` section are authoritative; see `docs/PROGRAMS_MODULE_REMOVAL.md`.

## Source of truth

The predefined registry in `config/cms_structure.php` owns pages, sections,
section membership, ordering metadata, and the mapping from public sections to
authoritative CMS modules. The CMS edits content and visibility inside that
registry; it does not create arbitrary pages, sections, or parallel content
stores.

Existing tables remain authoritative:

- `homepage_sections` and `homepage_section_translations` hold section-level
  presentation and visibility.
- `homepage_section_items` and `homepage_section_item_translations` hold inline
  content, curated links, success stories, albums, and album images.
- `media` and `media_translations` are the only image/document library.
- News, projects, strategic goals, and partners stay in their existing
  editorial tables.

The only schema additions are `event_date`, `album_status`, and
`strategic_pillar_id` on `homepage_section_items`. Programs-owned columns and
tables were removed by a forward migration; no separate hero, story, album,
gallery, or media table was introduced.

## Homepage authoring boundary

`cms.homepage-settings.index` exposes exactly two editable sections: `hero` and
`impact`. Their content is managed through the typed section routes.

Every other public section has only a centralized visibility switch. Its
`manageUrl` points to the module that owns the records:

| Public area | Authoritative module |
| --- | --- |
| News and media news | News (`Article`) |
| Latest projects and project lists | Projects (`Project`) |
| Programme areas, objectives, and area lists | Strategic goals (`StrategicPillar`) |
| Neutral `areas` section | Pillar-backed axis items in `homepage_section_items` |
| Partners list | Partner directory (`DirectoryPartner`) |
| Success stories | Stories editorial surface |
| Albums and media albums | Albums editorial surface |

`HomepageService` hydrates public sections from those modules on every cache
build. Curated `homepage_section_items` links may order published records, but
cannot replace them or raise draft, scheduled, archived, soft-deleted, or
restricted records into public output. Ineligible links are suppressed. If the
authoritative module has no published records, the public section is empty.
Success stories are featured-only on the public homepage.

Presentation merges are performed server-side: `about` combines vision/mission
and objectives, and `news` combines news and latest projects. The neutral
`areas` section renders pillar-backed axis items directly. Vision and mission
bodies always follow `WebsiteOrganization`; config values are fallbacks only.

## Editorial fields

News, projects, and stories share the same editorial model: a media-library
cover, title, short description, sanitized rich text, and a derived reading
time. Module-specific fields remain in their own records.

Stories are stored as inline `homepage_section_items` in the predefined
`stories` section. The stories editor manages:

- cover image from the shared media library;
- localized title, short description, and rich text body;
- strategic goal selection from published `strategic_pillars` records;
- featured flag and publication/schedule controls;
- derived reading time shown in the CMS list and public output.

Rich text bodies are cleaned with `RichText::cleanForStorage()` before they are
written. Public and CMS serializers call `RichText::render()` so stored media
markers resolve to current URLs at read time.

## Galleries and albums

Albums are inline parent items in the predefined `albums` or `media_albums`
section. Gallery images are child `homepage_section_items` rows with
`parent_item_id` and `media_id`; they are references to existing media records,
never copies.

The album editor supports:

- cover selection, title, short description, rich text, event date, and status
  (`upcoming`, `ongoing`, `completed`, `archived`);
- stable, validated URL keys used by public album pages;
- attaching multiple existing images through the shared media picker;
- reordering, publishing, unpublishing, deleting albums, and detaching images;
- preview links to the public album page.

Detaching or deleting an album removes only its section links; the underlying
media records remain in the library. Public album pages render a responsive
grid and a lightbox with keyboard, touch, and RTL-aware navigation. Album
status and event date are rendered on both the homepage cards and album detail
page.

## Rich text and embeds

`App\Support\RichText` is the single allowlist boundary for content rendered
with `v-html`. It removes scripts, event handlers, dangerous elements, unsafe
links, and arbitrary iframe markup.

Images inserted from the media library keep a stable `data-media-id` marker.
Storage records `src="media-id:<id>"`; rendering resolves that marker to the
current `MediaUrl`, including signed URLs for private or restricted files.

Video embeds are created only from a server endpoint that validates the URL and
returns markup generated by `VideoEmbed` from allowlisted YouTube/Facebook
identifiers and fixed provider endpoints. Administrator-entered iframe HTML is
not accepted as source markup. The editor can replace or remove an inserted
image at the cursor.

## Media Picker

One shared picker serves covers, inline content, rich text images, and album
images. It is server-side paginated (`per_page` capped at 24), searchable by
file name, path, caption, and alt text, and supports type filtering and
`newest`, `oldest`, and `name` sorting. Restricted files are excluded.

When opened for an album, the picker sends `album_id` and supports `all`,
`attached`, and `available` filters. It exposes loading, empty, and error
states, preserves single/multiple selections across pages, and is localized
for RTL and LTR.

## Reading time

`App\Support\ReadingTime` derives minutes from localized rich text on each
read. It strips markup and media before counting words, uses Arabic and English
word rates, and never stores a manually editable estimate. Derived values are
recalculated whenever content changes.

## Serialization and cache invalidation

`HomepageService` produces the camelCase payload consumed by the Vue homepage,
including `shortDescription`, `readingTime`, `publishedAt`, `strategicGoal`,
`eventDate`, and `albumStatus`. The public API uses the same payload through
`HomepageResource`, and emits the same derived fields.

Writes invalidate the caches that can contain affected content:

- editorial saves and status transitions flush the homepage snapshot;
- strategic-goal saves, status changes, reorder, and delete flush both the
  homepage snapshot and the derived public goals cache;
- partner and structure changes flush their public caches;
- content/section writes flush the homepage snapshot.

## Verification

Commands executed in the isolated CMS worktree:

- `vendor/bin/pint --dirty --format agent` — passed; formatting normalized the
  expanded architecture test file.
- `php -d memory_limit=512M vendor/bin/phpunit tests/Feature/CmsContentArchitectureRefactorTest.php tests/Feature/CmsIntegrityAndHeroMediaTest.php tests/Feature/CentralizedCmsTest.php tests/Feature/HeroAndTickerCmsTest.php tests/Feature/PrototypeHomepageTest.php tests/Feature/RedesignHomepageApiTest.php --colors=never`
  — 46 tests, 1,110 assertions, all passed.
- `php -d memory_limit=512M vendor/bin/phpunit --colors=never` — 660 tests;
  657 passed, 18,610 assertions; three pre-existing failures listed below.
- `npm run build` — passed with Vite 8.3.8. The existing large-chunk warning
  was reported.
- `git diff --check` — passed.

Three full-suite failures are pre-existing and outside this task's files:

- `GlobalUxRefinementTest::test_media_pagination_exposes_real_range_metadata_and_preserves_filters`
  expects four filter keys while committed `MediaController` returns `kind`,
  `date_from`, and `date_to` as well.
- `ThemePreferenceTest::test_shell_remains_pinned_and_runtime_applies_the_theme`
  expects stale hash `2a7affa19d09acda482e3d3dbce2ef97d374c259eaaa677848145c24ba871765`;
  the committed `resources/views/app.blade.php` hashes to
  `31b58e5de3fa7d202682edf2f73329adf01206f3062b6ff8d88b5917e17cd936`.
- `PreviewInitializationTest::test_preview_initialization_migrates_seeds_once_and_is_restart_safe`
  expects demo seeding without the documented `PCDR_DEMO_SEED` opt-in.

The default 128 MB PHP memory limit is insufficient for the full suite; the
verified command raises it explicitly. A production asset build and automated
feature tests were run; no browser automation was available for a visual
interaction pass.

## Public page visibility synchronization (reports / knowledge center)

- **Source of truth:** `App\Models\WebsitePage::isVisible()` / `WebsitePage::isPathVisible()` (admin dashboard page settings). `WebsiteStructureService::publicPage($key, $locale)` resolves a registered page key to its localized URL + enabled state for public cards/navigation.
- **Navigation:** `NavigationService` already filters menu items by `WebsitePage::isPathVisible()`.
- **Homepage knowledge center:** `PublicationsService::homepage()` returns `cards[]` with visibility-resolved destinations (reports/publications -> `public.reports.index` when Reports page is enabled; indicators/maps -> information center anchors when Information Center page is enabled). Featured/latest report teasers are omitted when Reports page is disabled. `WebsiteStructureService` flush clears homepage/navigation caches on visibility changes.
- **Information Center (`/ar|en/information-center`):** `KnowledgeCenterController@informationCenter` provides backend-filtered `resourceCards` and `reportsEnabled/reportsUrl`; cards linking to a disabled destination page are not rendered. The reports/publications card targets the actual Reports route (`public.reports.index`); funding/partnership targets Partners (`public.partners`); maps/indicators target Information Center sections (real public page sections, no standalone maps/publications routes exist). The latest-reports block is hidden when Reports page is disabled.
- **Reports listing:** `PublicationsService::list()` / `typeCounts()` apply public title guards at query level (exclude placeholder/internal-draft titles) so totals and items stay consistent; the UI shows the empty state only when there is no visible featured/list result for the current state (not when a featured report is shown).
- **Independence:** Page visibility (destination page enabled/disabled) is independent from homepage section visibility (`knowledge_center` section). Disabling Reports hides Reports-related cards/links; it does not disable the whole Information Center section/page.
