# Website Structure and Content Management Rebuild

> **Programs module removed (2026-11-30):** the `/programs` page and Programs sections below are historical. Use `/projects` and the neutral `areas` section; see `docs/PROGRAMS_MODULE_REMOVAL.md`.

## Summary

This rebuild removes Menu Builder from the active application, cleans public navigation, simplifies the Partners page, and reconstructs CMS Content Management around the approved public website structure. The public website remains the source of truth; CMS controls only approved pages/sections already defined by the application.

## Approved public page structure

Approved public pages are defined in `config/cms_structure.php` and mirrored in `website_pages`:

| Public Page | Route | Approved Sections | CMS Controls | Public Rendering Component |
| --- | --- | --- | --- | --- |
| Home (`/`) | `public.home` | `hero`, `intro`, `areas`, `impact`, `framework`, `program`, `targets`, `community`, `partners`, `news`, `cta`, `footer` | Visibility, section content/editors, homepage settings where supported | `resources/js/Pages/Public/Home.vue` + `resources/js/Components/RedesignHome/*` |
| About (`/about`) | `public.about` | `about_hero`, `vision_mission`, `objectives`, `about_areas`, `about_partners` | Visibility, section content/editors, authoritative/shared content modules | `resources/js/Pages/Public/About.vue` + `resources/js/Components/Public/*` |
| Board (`/board`) | `public.board` | `board_intro` | Visibility, section/content management where configured | `resources/js/Pages/Public/Board.vue` |
| Programs (`/programs`) | `public.programs` | `programs_intro`, `program_areas`, `interventions` | Visibility, authoritative program/pillar records, section content | `resources/js/Pages/Public/Programs.vue` |
| Projects (`/projects`) | `public.projects` | `projects_intro`, `latest_projects` | Visibility, authoritative project records, section content | `resources/js/Pages/Public/Projects.vue` |
| News (`/news`) | `public.news` | `news_intro`, `news_list` | Visibility, authoritative article records, section content | `resources/js/Pages/Public/News.vue` |
| Success Stories (`/stories`) | `public.stories` | `stories_intro`, `stories_list` | Visibility, authoritative success story records, section content | `resources/js/Pages/Public/Stories.vue` |
| Partners (`/partners`) | `public.partners` | `partners_intro`, `partners_list` | Visibility, Partner Directory records, section content | `resources/js/Pages/Public/Partners.vue` |
| Media (`/media`) | `public.media` | `media_intro`, `albums` | Visibility, album/gallery records, section content | `resources/js/Pages/Public/Media.vue` |
| Contact (`/contact`) | `public.contact` | `contact_intro`, `contact_form` | Visibility, section content, site/contact settings | `resources/js/Pages/Public/Contact.vue` |
| Complaints (`/complaints`) | `public.complaints` | `complaints_intro`, `complaints_form` | Visibility, section content, complaints workflow | `resources/js/Pages/Public/Complaints.vue` |

> Note: The exact approved sections are those registered in `config/cms_structure.php`. CMS Content Management filters displayed pages/sections to this registry. Sections not in the registry are not presented as approved CMS-manageable sections.

## Removed navigation links

Removed from public navigation, desktop/mobile/dropdowns, and seeded navigation cleanup:

- Arabic: `العطاءات`, `الوظائف`, `التطوع`, `الإصدارات`
- English: `Tenders`, `Jobs`, `Volunteer`, `Publications`

Implementation:
- `database/seeders/WebsiteSeeder.php` no longer seeds these items and disables legacy rows for `tenders`, `jobs`, `volunteer`, `media_publications`, and old publication keys.
- `app/Models/NavigationItem.php` no longer aliases removed keys to contact/topic routes.
- `resources/js/Components/Public/SiteHeader.vue` and `resources/js/Support/headerNavigation.js` render only the shared navigation payload; no legacy CTA fallback is injected for removed links.

## Menu Builder removal

Removed from active application:
- Frontend: `resources/js/Pages/Cms/MenuBuilder/`, Menu Builder route/nav entries, old Menu Builder tests.
- Backend: `App\Http\Controllers\Cms\MenuBuilderController`, `App\Http\Requests\Cms\UpdateMenuItemsRequest`, `App\Http\Resources\NavigationItemResource`, routes in `routes/web.php`, config entry in `config/admin_navigation.php`.
- Permissions: no Menu Builder-exclusive permission was added by this rebuild; existing `website_structure.view/update` remains the CMS structure permission.

Preserved:
- Shared navigation infrastructure used by public layout: `navigation_menus`, `navigation_items`, `NavigationService`, `NavigationItem`, and nav presentation columns (`location`, `style`, `is_active`, `open_in_new_tab`, `sort_order`) added by existing migration.
- Public navigation remains data-driven through `NavigationService` and Inertia shared `menu`/`navigation`.

## Partners page changes

- Public title is exactly `الشركاء` / `Partners`.
- Removed old terminology: “دليل الشركاء المؤسسيين”, “Institutional partners directory”, and similar directory wording from active translations.
- Arabic description:
  `تؤمن الجمعية بأهمية التعاون والعمل المشترك في تحقيق أثر إنساني وتنموي مستدام. وتعتز بعلاقات الشراكة والتعاون مع المؤسسات والجهات التي تتقاطع أهدافها مع رسالتها في خدمة المجتمع ودعم الفئات الأكثر احتياجًا.`
- English description:
  `The Association believes in the importance of collaboration and collective action in creating sustainable humanitarian and development impact. We value our partnerships and cooperation with organizations and institutions whose goals align with our mission to serve communities and support those most in need.`
- Existing partner records, logos, Media Library integration, and publication/visibility behavior preserved.

## CMS architecture changes

- `WebsiteStructureService` now filters CMS structure to pages/sections registered in `config/cms_structure.php`.
- Content Management UI is page-oriented, with page visibility, per-section visibility, section status/counts, available-field summary, edit action, and page preview link.
- Section content editor remains the canonical editor for section records (`SectionContentController` / `SectionContentService`).
- Visibility toggles remain authoritative through `WebsitePage.is_enabled` and `HomepageSection.is_enabled`; public controllers/services respect visibility.

## Page-to-section mapping

Source of truth:
- Registry: `config/cms_structure.php`
- CMS structure: `App\Services\WebsiteStructureService`
- CMS UI: `resources/js/Pages/Cms/ContentManagement/Index.vue`
- Section editors: `resources/js/Pages/Cms/ContentManagement/{Section,HeroSection,TickerSection,AlbumSection,DefaultSection}.vue`
- Public rendering: `resources/js/Pages/Public/*.vue` and `resources/js/Components/RedesignHome/*`

## Shared versus localized field rules

Shared (single field): URLs/links, destination URLs, phone/email/date/boolean/numeric values, image/media references, order, visibility, schedule boundaries, and other language-independent configuration.

Localized (bilingual): titles, descriptions, body/summary/rich text, captions, labels, CTA text, and other language-dependent text.

### URL consolidation

`homepage_section_items.url` was added as a shared language-independent URL field.

- Migration: `database/migrations/2026_11_30_120000_add_shared_url_to_homepage_section_items_table.php`
- Existing translation URLs are migrated into the shared item URL when missing.
- If Arabic/English translation URLs are identical, translation URL values are cleared to avoid duplication.
- If localized URLs differ, the Arabic/primary value is preserved as shared URL and legacy translation URLs remain for backward compatibility/audit; this is treated as a localized exception and should be reviewed manually.
- CMS editors now expose one shared URL field for section items/ticker announcements.

## Visibility behavior

- Page visibility: `website_pages.is_enabled` via `StructureController@togglePage`.
- Section visibility: `homepage_sections.is_enabled` via `StructureController@toggleSection`.
- Record visibility/scheduling: `homepage_section_items.is_published`, `display_start_at`, `display_end_at`.
- Hiding preserves content; re-enabling restores it.
- CMS structure and public queries use the same visibility flags.

## Tests performed

Run and record results in the final report. Expected checks:

- `vendor/bin/pint --dirty --format agent`
- Targeted PHPUnit for touched areas
- Full PHPUnit: `php -d memory_limit=1G vendor/bin/phpunit --colors=never`
- `npm run build`
- Translation parity checks where applicable
- Route/permission/migration checks
- `git diff --check`

## Remaining limitations

- Historical report/docs may still contain old terminology or Menu Builder references; active functionality was cleaned.
- Legacy translation URL columns remain in schema for backward compatibility after shared URL migration; UI no longer duplicates them.
- A full browser visual pass is recommended for desktop/mobile nav after rebuilding frontend assets.
