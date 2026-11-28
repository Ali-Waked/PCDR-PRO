# CMS content architecture

## Scope

This refactor unifies the CMS authoring surface, the shared database records and
the public homepage renderer without introducing a parallel content system.

Baseline: `96bf6ee80395fe870ff59c7e8763d5078105142e` (committed `main` HEAD).
Working branch: `codex/pcdr-cms-content-refactor`.

The authoritative structure is `config/cms_structure.php`: pages and sections
are predefined, while the CMS edits their content and visibility. Content
continues to live in the existing `homepage_sections`,
`homepage_section_items`, `media` and editorial tables. Strategic Goals remain
physical `strategic_pillars` records; Publications remain a CMS-only module.

## Field audit

Group legend used for the audit:

- **A** — core authoring copy.
- **B** — media and presentation.
- **C** — publication, visibility and ordering.
- **D** — duplicated or derivable concepts.
- **E** — unused/unjustified additions.
- **F** — relations and stable identifiers.

| Area | Fields reviewed | Disposition | Reason |
| --- | --- | --- | --- |
| Section copy (`homepage_section_translations`) | **A** `eyebrow`, `title`, `body`, `cta_label`, `cta_link`, `ticker_label`, `tab_labels`, `video_caption` | Retained | All are read by the public serializers or fixed presentation containers. |
| Section control (`homepage_sections`) | **C** `is_enabled`, `status`, `published_at`, `display_order`, `page_key`; **F** `key`, `type` | Retained | Central visibility toggles and page-level filtering depend on them. |
| Item copy (`homepage_section_item_translations`) | **A** `label`, `title`, `body`, `summary`, `caption`, `alt_text`, `display_value`, `date_label`, `cta_label`, `unit`, `url` | Retained | Used by hero, ticker, impact, stories, albums, footer and program presentation. |
| Item control (`homepage_section_items`) | **C** `is_published`, `display_start_at`, `display_end_at`, `sort_order`, `is_featured`; **F** `homepage_section_id`, `item_type`, `item_id`, `parent_item_id`, `item_key` | Retained | Drive eligibility, ordering, album children and stable public URLs. |
| Media reference | **B/F** `media_id`, `media.disk`, `media.path`, `media.type`, `media.mime_type`, `media.extension`, `media.size_bytes`, `media.width`, `media.height`, `media.checksum`, `media.original_name`, `media.is_restricted`, `media.uuid`; **A** media `alt_text`, `caption` | Retained | Reused for hero images, album covers/children, article covers and rich-text images. Private/restricted files are resolved through signed URLs. |
| Presentation tokens | **B** `tab`, `motif_key` | Retained | Existing prototype tabs and motifs are still rendered; they are not a second CMS. |
| Section video | **B** `video_url` | Retained with validation | Stored URLs are allowlisted (`VideoEmbed`) and rebuilt into fixed provider embeds. Arbitrary iframe HTML is rejected. |
| Reading time | **D** `reading_time` column | Not introduced | Derived from localized body text by `App\Support\ReadingTime`, so edits cannot leave a stale estimate. |
| Hero/slide table | **D** separate hero table | Not introduced | Slides remain `HomepageSectionItem` rows with `media_id`; the legacy `slide-` prefix is no longer the sole classifier. |
| Success-story table | **D** separate story table | Not introduced | Stories remain authoritative inline `homepage_section_items` in the `stories` section. |
| Album table | **D** separate album table | Not introduced | Albums are inline parent items; images are child items with `parent_item_id` and `media_id`. |
| Unjustified removals | **E** none found | No destructive migration | No stored field was proven dead or duplicated enough to justify data loss. Legacy fields remain inert where their section no longer renders them. |

No schema columns were removed. All new behaviour is forward-compatible with
the committed schema and existing serialized content.

## Implemented

- **Centralized homepage settings** — `cms.homepage-settings.index` renders the
  seven defined sections (`hero`, `impact`, `vision_mission`, `news`, `stories`,
  `albums`, `programs`). Each toggle uses the existing
  `cms.content-management.sections.toggle` permission/audit path and hides
  presentation without deleting records.
- **Dynamic homepage** — `HomepageService` resolves section/page visibility,
  merges presentation containers from the fixed registry, derives reading time,
  signs private media URLs, resolves album children, and applies
  `WebsiteOrganization` vision/mission overrides over config fallbacks.
- **Shared editorial UX** — `ContentMediaField`, `MediaPickerModal` and
  `RichTextEditor` share one server-side Media Picker. The editor inserts media
  images and validated video embeds through CMS endpoints.
- **Safe rich text** — `App\Support\RichText` keeps only allowlisted markup.
  `iframe` is accepted only when `VideoEmbed` can rebuild it from an allowlisted
  YouTube/Facebook URL; arbitrary iframe attributes, scripts and event handlers
  are removed.
- **Media Picker** — server-side search/sort/type/pagination with `per_page`
  capped at 24 and restricted media excluded. Selections survive pagination.
- **Albums** — typed album editor, cover selection, multi-image attach/reorder,
  visibility controls and unlink-without-delete. Public album pages render a
  responsive grid with keyboard, touch and previous/next lightbox navigation.
- **Hero repair** — `HeroMediaRepairSeeder` is called from both seed entry
  points; only slides with no media are repaired. The backend record limit is
  24 slides, not four. Image bytes are streamed to avoid memory spikes.
- **Programmes** — the homepage program axes prefer authoritative linked
  `Program` records from `interventions` over stale inline axis text when a
  linked record exists.

## Verification status

- `npm run build` — passed (Vite 8.3.8). Only the existing large-chunk warning
  was reported.
- `php artisan test --compact tests/Feature/CmsContentArchitectureRefactorTest.php tests/Feature/PublicSurfacePreservationTest.php` —
  18 passed, 248 assertions.
- `php artisan test --compact tests/Feature/CmsContentArchitectureRefactorTest.php tests/Feature/CmsIntegrityAndHeroMediaTest.php tests/Feature/PublicSurfacePreservationTest.php` —
  23 passed, 753 assertions.
- `php -d memory_limit=512M vendor/bin/phpunit` — 650 of 653 tests passed.

Three failures remain at the pinned baseline and do not involve files changed
by this task:

- `GlobalUxRefinementTest` expects four media filter keys, while the committed
  `MediaController` returns `kind`, `date_from` and `date_to` as well.
- `ThemePreferenceTest` expects a stale `app.blade.php` hash; the committed file
  hashes to `31b58e5de3fa7d202682edf2f73329adf01206f3062b6ff8d88b5917e17cd936`.
- `PreviewInitializationTest` expects demo seeding without the documented
  `PCDR_DEMO_SEED` opt-in.

The default 128 MB PHP memory limit is insufficient for the full suite; the
verified full-suite command above raises it explicitly. The isolated
worktree also needs `php artisan storage:link` for the public media delivery
tests.
