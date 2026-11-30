# Demo seed data: news, projects and success stories

This document describes the opt-in preview dataset for public editorial modules.
It uses the existing demo ownership system (`DemoSeedManifest`), the existing
Media Library (`media` / `media_translations`) and the existing public retrieval
services. No new tables, second media library, hardcoded frontend data or
runtime external image URLs are introduced.

## Seeder and cleanup commands

```bash
# Requires an explicit non-production preview environment.
PCDR_PREVIEW_INIT=true PCDR_DEMO_SEED=true php artisan db:seed --class=DemoDatabaseSeeder

# Inspect exactly what is demo-owned before deleting anything.
PCDR_DEMO_SEED=true php artisan pcdr:demo:cleanup --dry-run

# Delete only internally tracked demo rows and exclusively owned copied files.
PCDR_DEMO_SEED=true php artisan pcdr:demo:cleanup --force
```

`DemoSeedManifest::assertSeedable()` refuses to run when `APP_ENV=production`
unless both `PCDR_PREVIEW_INIT=true` and `PCDR_DEMO_SEED=true` are set, and also
requires both flags in every other environment. Cleanup refuses production and
requires `PCDR_DEMO_SEED=true`. The seeder never truncates tables, runs
migrations, overwrites untracked records or deletes source photographs. Copied
media files are removed only when their checksum still matches the manifest.

## Records created

| Module | Records | Notes |
| --- | --- | --- |
| News (`articles`) | 12 | Bilingual, published, varied event dates, featured flags, strategic-goal links and local covers. |
| Projects (`projects`) | 8 | Bilingual, valid lifecycle statuses, start/end dates with `end_date >= start_date`, strategic-goal links and local covers. |
| Success stories (`success_stories`) | 8 | Bilingual, published, illustrative narratives with local covers and varied featured flags. |

The module counts are deliberately close to the requested targets: 12 news
records keep the existing realistic dataset intact rather than deleting two
tracked records, while projects and success stories are exactly eight.

## Strategic Goal relationships

News and projects reference only existing `strategic_pillars` rows resolved by
`display_order`. `DemoContentSeeder` never creates or modifies a Strategic
Goal. Success stories intentionally have no Strategic Goal column in the
existing schema and therefore do not invent one.

## Ethical notice for success stories

**The eight success stories are internal demonstration records. They are not
verified beneficiary stories, testimonials or documented interventions.** They
contain no real names, identifiable details, exact beneficiary statistics,
fabricated quotes or claims that a specific activity happened. Reviewers must
review and replace every story with consented, verified content before any
production publication. The public copy uses an illustrative, professional
register; this warning is kept in the seeder docblock and this document.

## Media Library integration

`DemoMediaSeeder` is the single image pipeline. It reads committed JPEG source
files from `storage/app/public/media/demo/images/`, validates them as real
JPEGs, copies them to deterministic paths under `media/2026/11/stock-<slug>.jpg`
on the configured public disk and registers `media` plus bilingual
`media_translations` rows. The SHA-256 checksum is stored in the private demo
manifest. `DemoContentSeeder` and `DemoSuccessStoriesSeeder` only reference the
resulting media IDs through `cover_media_id` / `featured_image_id` and the
existing relationship helpers. No runtime code fetches images from the network.

Public image URLs resolve through the existing `MediaUrl` support used by the
homepage and editorial detail pages.

## Image attribution

Pexels photographs are used under the [Pexels License](https://www.pexels.com/license/),
which permits free use and does not require attribution. Wikimedia Commons
photographs are used under the linked Creative Commons licenses, with creator
and license retained. All source files are committed locally so seeding works
offline.

| Local file | Original URL / source | Photographer | License | Demo records using the image |
| --- | --- | --- | --- | --- |
| `adult-education.jpg` | [Pexels 7983565](https://www.pexels.com/photo/7983565/) — *Retirees Enjoying Adult Education* | Kampus Production | Pexels License | PRG-003, PRJ-005, ART-005, STORY-003 |
| `classroom.jpg` | [Pexels 7395893](https://www.pexels.com/photo/7395893/) — *Students Sitting Inside the Classroom* | cottonbro studio | Pexels License | PRG-005, PRJ-007, ART-008, STORY-004 |
| `community-garden.jpg` | [Pexels 39778110](https://www.pexels.com/photo/39778110/) — *Community Gardening Project in Bloomington* | Zack Gilbert | Pexels License | PRJ-003, ART-003, ART-012, STORY-002 |
| `donation-sorting.jpg` | [Pexels 6590915](https://www.pexels.com/photo/6590915/) — *Man and Woman Checking Goods in the Box* | cottonbro studio | Pexels License | ART-011 |
| `farmer-harvest.jpg` | [Pexels 4975362](https://www.pexels.com/photo/4975362/) — *Elderly Farmer Collecting Vegetables on Farm* | Gustavo Fring | Pexels License | PRG-002 |
| `food-donations.jpg` | [Pexels 6994946](https://www.pexels.com/photo/6994946/) — *A Close-Up Shot of Food Donations* | Julia M Cameron | Pexels License | PRG-001, PRJ-001, ART-001, STORY-006 |
| `food-handover.jpg` | [Pexels 6995221](https://www.pexels.com/photo/6995221/) — *A Person Handing Over a Box with Food* | Julia M Cameron | Pexels License | ART-010, STORY-001 |
| `food-packing.jpg` | [Pexels 6591165](https://www.pexels.com/photo/6591165/) — *Volunteers Boxing Foods to Be Distributed* | cottonbro studio | Pexels License | PRJ-002, ART-002 |
| `handwashing.jpg` | [Pexels 545013](https://www.pexels.com/photo/545013/) — *Person Washing Hands* | Burst | Pexels License | PRG-004, ART-007, STORY-005 |
| `health-check.jpg` | [Pexels 7659564](https://www.pexels.com/photo/7659564/) — *Healthcare Worker Measuring a Patient's Blood Pressure* | Thirdman | Pexels License | Available in the demo Media Library for future records |
| `lecture.jpg` | [Pexels 8199141](https://www.pexels.com/photo/8199141/) — *Students Sitting Inside a Classroom* | Yan Krukau | Pexels License | PRJ-004, ART-004 |
| `olive-farming.jpg` | [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Palestinian_farmer_plants_olive_trees_in_Beit_Omman_(2010).jpg) — *Palestinian farmer plants olive trees in Beit Omman (2010)* | Palestine Solidarity Project | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/) | Available in the demo Media Library for future records |
| `planting.jpg` | [Pexels 5029923](https://www.pexels.com/photo/5029923/) — *People Planting Plant Together* | Anna Shvets | Pexels License | Available in the demo Media Library for future records |
| `soap.jpg` | [Pexels 10221840](https://www.pexels.com/photo/10221840/) — *Washing Hands with Soap* | Ron Lach | Pexels License | Available in the demo Media Library for future records |
| `tree-planting.jpg` | [Pexels 7656721](https://www.pexels.com/photo/7656721/) — *Volunteers on Tree Planting* | Thirdman | Pexels License | PRG-006, PRJ-008, ART-009, STORY-007 |
| `vegetable-harvest.jpg` | [Pexels 6447910](https://www.pexels.com/photo/6447910/) — *People Harvesting Green Leafy Vegetables* | Wim Van den Brande | Pexels License | STORY-008 |
| `water-well.jpg` | [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:IHM_water-well_1.jpeg) — *IHM water-well 1* | hatul | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | PRJ-006, ART-006 |

Full file checksums are recorded in
[`docs/demo/IMAGE_SOURCES_AND_LICENSES.md`](demo/IMAGE_SOURCES_AND_LICENSES.md).
The captions and alt text in `media_translations` describe only the visible
subject; they never claim that the photograph documents a real PCDR activity,
beneficiary, partner or field visit.

## Homepage and public pages

`HomepageService::authoritativeItems()` reads published editorial rows directly
from the CMS tables, filtered by exact locale and current visibility rules.
`EditorialContentService` provides the listing and detail payloads for news,
projects and success stories, ordering featured records first where the module
supports featured content. Demo records use `published` status with dates in
the past, valid covers and locale-specific slugs, so they are eligible without
changing any public query or adding frontend fallback data.

## Idempotency and preservation

`DemoSeedManifest::ensureRow()` keys every record by a stable natural key and
tracks only rows it inserted. Untracked administrator-created rows are reused
but never adopted as demo-owned. Repeated seeding therefore neither duplicates
records nor overwrites real content. Cleanup reverses tracked rows and pivots
and deletes copied files only after checksum verification.
