# Photo Gallery implementation

The Photo Gallery is a dedicated bilingual CMS module backed by normalized
database tables. Albums never copy or upload files: they only reference
existing public images from the shared Media Library. Removing an album or an
image association never deletes the original media record or file.

## Data model

- `gallery_albums`: unique slug, event date, cover media reference, status
  (`draft` or `published`), timestamps.
- `gallery_album_translations`: one Arabic and one English row per album, each
  with a required title and short description (maximum 500 characters).
- `gallery_album_images`: ordered associations to public Media Library images.
  `(album_id, media_id)` is unique and `(album_id, position)` is indexed.

The migration also promotes complete legacy `albums` section items into the new
tables when they have a public image cover, an event date and complete
bilingual copy. Incomplete prototype records remain untouched, and legacy item
routes still resolve through the public album controller as a fallback.

## Administration

- Route group: `/cms/gallery` with names `cms.gallery.index`, `cms.gallery.store`,
  `cms.gallery.update`, `cms.gallery.destroy` and `cms.gallery.status`.
- Authorization reuses existing capabilities: `homepage.view` to browse,
  `homepage.update` to change albums and publication status, and `media.view`
  to select images. No new permission namespace was introduced.
- The listing supports search, pagination, publication status, cover previews,
  image counts, empty/loading/error states, and create/edit/delete actions.
- The editor collects Arabic and English titles and short descriptions, the
  event date, ordered images, and a cover that must be one of the selected
  images. Images are chosen through the shared server-side media picker; only
  public image assets can be attached.
- Validation enforces both translations, `Y-m-d` event dates, the two supported
  statuses, 1–50 distinct existing image IDs, and an in-album cover. Success
  and validation messages are localized in Arabic and English.

## Public surface

- Listing: `/{locale}/media/albums` (`public.media.albums`).
- Detail: `/{locale}/media/albums/{album}` (`public.album.show`).
- Only published albums with complete copy for the requested locale and a
  public image cover are exposed. Draft albums return 404 on detail pages and
  are absent from listings and the homepage.
- Cards and detail pages use localized copy, native lazy-loaded `<img>`
  elements, RTL/LTR layout, and accessible lightbox controls with keyboard and
  touch navigation between album images and related albums.

## Homepage integration

Published gallery albums are merged into the existing visible `albums` homepage
section through `HomepageService`. Section visibility remains controlled by the
existing CMS setting. Duplicate keys are suppressed, gallery items receive
contiguous sort order, and both `short_description` and `shortDescription` are
serialized for compatibility with existing consumers. `PhotoGalleryService`
flushes the homepage cache after every create, update, status change and delete
so public and homepage payloads change immediately.

## Verification

Commands run against the current worktree unless noted:

| Check | Result |
| --- | --- |
| `vendor/bin/pint --dirty --format agent` | Completed; Photo Gallery PHP files formatted. |
| `php -d memory_limit=1G vendor/bin/phpunit tests/Feature/PhotoGalleryManagementTest.php` | 6 tests, 75 assertions, all passed. |
| `php -d memory_limit=1G vendor/bin/phpunit tests/Feature/PhotoGalleryPublicIntegrationTest.php` | 4 tests, 77 assertions, all passed. |
| Gallery tests plus `TranslationKeysTest` | 11 tests, 153 assertions, all passed. |
| Staged-tree smoke from a `git checkout-index` copy | Gallery, public integration, translation keys and navigation tests: 20 tests, 1,242 assertions, all passed. |
| Legacy/regression subset (`CmsContentArchitectureRefactorTest`, `PublicPagesTest`, `MediaPublicDeliveryTest`, `PrototypeHomepageTest`, `RedesignHomepageSeederTest`, `PublicChildPagesTest`) | 45 tests, 810 assertions; 43 passed, 2 failed for unrelated pre-existing work. |
| Full backend suite (`php -d memory_limit=1G vendor/bin/phpunit`) | 727 tests, 19,379 assertions; 704 passed, 20 failed, 3 errors. No Photo Gallery test failed. |
| `npm run build` | Succeeded; 868 modules transformed. Only optional Fontaine and chunk-size warnings. |
| `npm run test:auth-intro` | 10 tests, 10 passed. |
| `npm run test:selection` | 12 tests, 9 passed, 3 failed for pre-existing native-select/MultiSelect expectations. |
| `git diff --check` | Clean. |

The full-suite failures are pre-existing work in the same dirty worktree and
are outside this commit: success-story and board routing/navigation changes,
editorial/public-route expectations, CMS content form changes, media-picker
filter metadata, preview initialization, site-settings branding, theme hash,
role-permission catalog size, and three CMS workflow/redesign validation
errors. The two regression-subset failures are the editorial success-story URL
expectation and the modified `app.blade.php` Inertia payload marker. The
selection-suite failures are native `<select>` and `MultiSelect` expectations in
unrelated CMS components; the Photo Gallery admin uses `SelectionControl` and
adds no native select.
