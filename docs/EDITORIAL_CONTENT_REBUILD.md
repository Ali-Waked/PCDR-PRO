# Editorial content rebuild

> **Programs module removed (2026-11-30):** Projects now use `projects.*`; see `docs/PROGRAMS_MODULE_REMOVAL.md`.

News, Projects and Success Stories now share one bilingual authoring contract while
keeping the authoritative CMS tables as the only public source of truth.

## Source of truth and storage

- News continues to use `articles` and `article_translations`.
- Projects continue to use `projects` and `project_translations`.
- Success Stories use the new first-class `success_stories` and
  `success_story_translations` tables.
- Legacy columns remain authoritative; no destructive rename was performed:
  - News: `event_date` is the publication date, `excerpt` is the short
    description, `body` is the rich content and `cover_media_id` is the cover.
  - Projects: `summary` is the short description, `description` is the rich
    content, `featured_image_id` is the cover, `strategic_pillar_id` is the
    strategic goal and `status` is the lifecycle state.
  - Success Stories: `short_description`, `content`, `cover_media_id` and
    `is_featured` are used directly.
- The migration copies eligible inline homepage `stories` into the new tables
  and marks the originals unpublished. It is forward-only and preserves
  historical rows.

The canonical editor payload contains exactly `title`, `short_description` and
`content` for both `ar` and `en`, plus the module-specific shared fields listed
below. `EditorialContentRequest` accepts legacy aliases for older integrations,
normalizes them to canonical names, sanitizes rich text with `RichText`, and
drops unknown top-level fields before validation. Validation messages always
identify the locale and field, for example
`translations.ar.short_description`.

## Module fields and permissions

| Module | Required module fields | Optional module fields | Permissions |
| --- | --- | --- | --- |
| News | publication date | authoritative strategic goal, cover image, featured flag | `news.*` |
| Projects | start date, end date with valid range, lifecycle status | authoritative strategic goal, cover image | `projects.*` |
| Success Stories | none beyond the shared bilingual fields | cover image, featured flag | `homepage.view` for reads; `homepage.update` for every write |

Projects have no featured field. Success Stories have no strategic goal. No new
permission namespace was introduced.

All CRUD routes enforce permissions both at the route layer and in the
controller/FormRequest. Status transitions continue to use the existing
publish and unpublish permissions, with Success Stories staying inside the
homepage namespace.

## Editor and rich text

`resources/js/Pages/Cms/Content/Edit.vue` uses
`resources/js/Support/editorialEditor.js` as the small helper for the canonical
field list, locale-scoped error keys, tab error indicators and reading-time
hints. Arabic and English panes remain mounted with `v-show`, so switching tabs
never discards unsaved input. Field errors are rendered beneath the exact field
and a locale tab shows an error dot when that locale is invalid.

`RichTextEditor.vue` supports paragraphs, headings, bold, italic, ordered and
unordered lists, links, text alignment, Media Library images with stable
`data-media-id` markers, and YouTube/Facebook embeds. Only allowlisted video
URLs become embeds; arbitrary iframes, markup and `javascript:` links are
rejected. `RichText::cleanForStorage()` applies the server-side HTML allowlist
on every write, and public rendering uses `RichText::render()`.

## Public pages

All public pages are Inertia pages rendered from database records through
`EditorialContentService`; no hardcoded or placeholder records remain.

- `/{locale}/news` and `/{locale}/news/{slug}`
- `/{locale}/projects` and `/{locale}/projects/{slug}`
- `/{locale}/success-stories` and `/{locale}/success-stories/{slug}`

Index and detail queries load only the requested locale's translation. A
missing translation never falls back to another language; detail pages return
404 when the record, locale or slug does not exist. Existing page visibility
keys `media_news`, `projects` and `media_stories` still control availability.

The public shell is `ProStandalonePage.vue`. It renders editorial cards and
sanitized rich-body blocks from the server payload. Browser-side URL filtering
allows real editorial routes while continuing to reject unsafe or removed
destinations.

## Homepage integration

`config/cms_structure.php` maps the `news`, `media_news`, `latest_projects`,
`projects`, `projects_list` and `stories` sections to their authoritative
sources. `HomepageService` excludes inline or mismatched items from those
sections, emits real record slugs and detail URLs, and filters nested
translations to the exact requested locale. Editorial writes flush the public
content cache, so a warmed homepage immediately reflects saved records.

## Verification

- `vendor/bin/pint --dirty --format agent`: passed.
- Focused Laravel suite (`EditorialContentRebuildTest` plus the affected CMS,
  public and route tests): 81 tests, 1477 assertions, all passing.
- Frontend tests (`editorial-content.test.mjs`, `homepage-content.test.mjs`,
  `videoEmbed.test.mjs`): 18 tests, all passing.
- `npm run build`: passed with only the existing large-chunk and optional
  `fontaine` warnings.
- Full Laravel suite: 739 tests, 729 passing, 20022 assertions. The remaining
  failures belong to unrelated board/gallery/media/fingerprint/auth work and
  are outside this rebuild.
