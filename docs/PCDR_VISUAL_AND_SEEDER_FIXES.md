# PCDR visual and seeder fixes

This document records the second UI repair set: homepage visuals, public section
numbering and the opt-in demo seed path.

## Board pages

Four board layouts now pass `showHeader: false` to their shared dashboard
layout:

- `resources/js/Pages/Admin/Board/Members/Index.vue`
- `resources/js/Pages/Admin/Board/Members/Form.vue`
- `resources/js/Pages/Admin/Board/Terms/Index.vue`
- `resources/js/Pages/Admin/Board/Terms/Form.vue`

The dashboard layout already renders the page title and actions, so the second
`PageHeader` inside each page was the cause of the duplicated header and the
unexpected page background.

## Goals presentation

The homepage Goals tab maps only the public title into its item list. The old
visual `small` description and its scoped style were removed. The CMS translation
field and the separate strategic-goals public page remain unchanged, so no
editorial data was deleted.

## Impact fingerprint

`ProImpact.vue` now renders the reconstructed `FingerprintMark` component in
place of the incomplete rings sketch. The component emits `intro-start` and the
section adds `is-intro`, which drives the existing heading-line and title intro
animations in `pcdr-prototype.css`. The rules include an RTL-correct transform
origin and a `prefers-reduced-motion` opt-out.

The fingerprint artwork, paths and generator are committed as a reconstruction
of the source prototype asset. `package.json` exposes the `fingerprint` script;
the unrelated `lint` script is preserved.

## Shared section numbering

`resources/js/Support/sectionNumbering.js` is now the single numbering
authority. It:

- excludes `hero`, `ticker`, `footer` and the unrendered `areas` section;
- ignores hidden, disabled, draft, archived and pending-review sections;
- orders by CMS `order`, then `sortOrder`, then the original payload order;
- derives zero-padded numbers only from sections that are actually rendered;
- returns an empty string for hidden sections instead of leaving a gap.

`useHomepageContent` exposes `content.sectionNumber(key)`, and the Impact,
News, Albums, About and Stories components use it. Standalone public pages use
the same helper for their own visible blocks and for goal-item numbering.
`About.vue`, `Contact.vue` and `About/Achievements.vue` now derive numbers from
their rendered blocks instead of hardcoding `02`–`07`.

## Seeder changes

`HomepagePrototypeContentSeeder` no longer stores two-digit eyebrow values. On
each run it clears only values matching `^\d{2}$`, leaving descriptive CMS copy
untouched. `DemoDatabaseSeeder` registers `DemoSuccessStoriesSeeder`, calls the
hero-media repair seeder, and calls `pcdr:permissions:sync` without options the
command does not define. The normal `DatabaseSeeder` still does not invoke the
demo dataset.

The demo dataset remains opt-in and idempotent through `DemoSeedManifest`. No
production or unidentified database was seeded. The 2027 achievements remain
`status=draft` and `report_type=target`; they are planning data, not published
results.

See `docs/DEMO_SEEDERS_EXECUTION_GUIDE.md` for safe commands and
`docs/DEMO_SEED_DATA.md` for the dataset inventory and media attribution.
