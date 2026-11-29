# Partners module

The partners directory is a CMS-managed, bilingual list of **logos only**. A partner record represents one uploaded logo plus the operational fields needed to place and publish it: category, display order, status and publication time. No partner name, description, website, contact detail, partnership year or other descriptive field is collected, required, rendered or exposed publicly.

## Data model

- `directory_partners` keeps `logo_media_id`, `directory_partner_category_id`, `status`, `published_at`, `display_order` and soft deletes.
- `media` stores the uploaded logo. Logos are public Media Library images (`is_restricted = false`, image MIME type).
- `directory_partner_translations` is no longer written by the partner form. Existing rows are preserved. The `2026_11_29_023611_make_partner_translation_fields_nullable` migration makes `name` and `slug` nullable so legacy rows no longer require invented display text. No data is deleted or rewritten.
- Legacy `website_url` and `partnership_year` columns remain in the database for historical records, but are not fillable, validated, serialized or displayed.

## CMS management

Routes live under `/{locale}/cms/partner-directory`.

- **Create** a partner with one required logo upload.
- **Replace** a logo by uploading a new file on edit. The previous Media Library record is intentionally retained, because it may be used elsewhere and deletion of in-use media is blocked by existing ownership rules.
- **Delete** a partner with soft deletion. Its logo media is not deleted.
- **Order** partners with `display_order`; the same inline control works for categories.
- **Publish / unpublish / archive** through the existing status endpoint and permission checks.
- **Categorize** partners using the same active categories that drive public filters. Uncategorized published partners appear under `other`.

Search matches partner IDs, category slugs/names and logo filenames. The CMS table identifies a partner as `Partner #:id` / `الشريك رقم :id` and shows its current logo. It never invents a name from translation data.

### Logo validation

The create endpoint requires a logo; update requires one only when the partner has no logo yet. Each uploaded file must:

- be an image of type PNG, JPEG, WebP or GIF;
- be no larger than `website.uploads.max_file_size_kb` (10 MB by default);
- measure between 64×32 and 4096×4096 pixels.

Uploads use the existing `UploadMedia` action, are public, and are recorded with `media.uploaded` and partner audit entries. Uploading requires the `media.upload` permission in addition to the partner create/update permission. Validation messages are localized in `lang/{en,ar}/website.php`.

## Public directory

`/{locale}/partners` is rendered from `PartnerDirectory::overview()` on every request. Only published partners with an active (or missing) category and a public image logo are included. Each partner serializes to exactly:

```json
{
  "logo": {
    "url": "…",
    "alt": "Partner logo",
    "width": 320,
    "height": 120
  }
}
```

No identifier, name, description, year, website, status or other metadata is included in the public payload. Images use `object-fit: contain` with intrinsic `width`/`height`, so aspect ratios are preserved. The grid is responsive, images are lazy-loaded, and navigation between category filters shows an animated skeleton while the Inertia visit is in flight.

Supported filters include `all`, every active category slug, and `other`, for example `/ar/partners?category=other` and `/en/partners?category=other`. Unknown slugs fall back to `all`. Arabic uses RTL layout and English uses LTR; all labels come from the `website.ui.partner_directory` translation group.

## Permissions and audit trail

Existing CMS permission keys continue to apply: `directory_partners.view`, `.create`, `.update`, `.delete`, `.publish`, `.unpublish`, plus `media.upload` for logo uploads. Create/update form requests also refuse to grant publication through a payload. Partner CRUD, status changes, ordering and logo uploads generate audit records with the same conventions as other CMS modules.

## Verification

The behaviour is covered by `tests/Feature/PartnerDirectoryTest.php`, with additional assertions in `tests/Feature/PublicPagesTest.php` and `tests/Feature/CentralizedCmsTest.php`. Run:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/PartnerDirectoryTest.php tests/Feature/PublicPagesTest.php tests/Feature/CentralizedCmsTest.php
npm run build
```
