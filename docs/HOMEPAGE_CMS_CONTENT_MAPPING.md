# Homepage / Public Content CMS Mapping

This document reflects the implemented mapping in `config/cms_structure.php` and `app/Services/WebsiteStructureService.php` (main branch).

## Source of truth

- Registry: `config/cms_structure.php` (`pages`, `sections`, `homepage_settings`, `editable_sections`, `editorial_sections`, `authoritative_sections`).
- Runtime/visibility/manage URLs: `app/Services/WebsiteStructureService.php`.
- Content Management UI: `resources/js/Pages/Cms/ContentManagement/Index.vue` (route `cms.content-management.index`).

## Public homepage sections (actual rendered/integrated)

| Home section key | Frontend component (Home.vue) | Data source | CMS management destination | Route name | Status |
|---|---|---|---|---|---|
| `hero` | `ProHeroCarousel.vue` | `HomepageSection`/items (slides) | Shared section content editor | `cms.content.index` (`section=hero`) | CMS-managed (visibility + content) |
| `ticker` | `ProTicker.vue` | `HomepageSection`/items (announcements, optional article source) | Managed by section/content architecture (no separate module link in structure map) | n/a in structure map; section visibility managed in Content Management | CMS-managed visibility; content via existing section records |
| `impact` | `ProImpact.vue` | `HomepageSection` inline items + achievements payload | Shared section content editor | `cms.content.index` (`section=impact`) | CMS-managed (visibility + content) |
| `programs` | `ProPrograms.vue` | Published `Program` records (`HomepageService`/program source) + section metadata | Programs module | `cms.programs.index` | CMS-managed via Programs module; section visibility managed in Content Management |
| `news` | `ProNewsTabs.vue` | Published articles/projects (authoritative sources) | News module (primary) | `cms.news.index` | CMS-managed via authoritative modules |
| `albums` | `ProMediaGallery.vue` | Editorial album/media-library section records | Editorial albums (Media Library) | `cms.editorial.index` (`section=albums`) | CMS-managed |
| `about` | `ProAboutTabs.vue` | Organization/section items (vision/mission/pillars/goals) | Vision/Mission editor (primary) | `cms.vision-mission.edit` | CMS-managed (primary editor) + section visibility |
| `stories` | `ProStories.vue` | Published `SuccessStory` records | Success Stories module | `cms.success-stories.index` | CMS-managed |
| `knowledge_center` | `KnowledgeCenterSection.vue` (manual section in `Home.vue`) | Published reports/publications, humanitarian indicators, map layers (`PublicationsService::homepage`) | Publications module (primary); indicators/maps managed in their own CMS modules | `cms.publications.index` | CMS-managed via existing modules; aggregate section has no single form |
| `footer` | `ProPrototypeFooter.vue` | Footer section items + shared site settings/footer video | Site settings (primary) | `cms.settings.index` | Managed through shared settings + section records; visibility managed in Content Management |

## Public pages/sections represented in structure registry

| Page key | Public route | Section keys (registry) | Notes |
|---|---|---|---|
| `home` | `public.home` | hero, ticker, stories, about, vision, objectives, mission, vision_mission, albums, news, latest_projects, program_areas, knowledge_center, footer, intro, areas, impact, programs, framework, targets, community, partners, knowledge, cta | Legacy/duplicate home keys hidden from Content Management UI: intro, framework, targets, community, knowledge, cta, program_areas, partners, vision_mission, vision, mission, areas. |
| `about` | `public.about` | about_intro, about_identity | Managed via Vision/Mission editor. |
| `projects` | `public.projects.index` | areas_intro, areas_list, projects_list | Areas/pillars and projects modules. |
| `partners` | `public.partners` | partners_list | Partner directory module. |
| `media_center` | `public.media.center` | media_news, media_albums | News/editorial modules. |
| `contact` | `public.contact` | contact_form | Shared settings / contact configuration. |

## Static / not-applicable / external behavior

- Homepage "Knowledge Center" is an aggregate display: it renders only published indicators/reports/maps; empty blocks/section are hidden.
- Some public child pages exist as routes/controllers but are not separate CMS "page" rows in the structure registry (managed by module/content systems directly): e.g. programs listing/detail, reports listing/detail, information center, media stories listing.
- System/admin tools (users, roles, settings, monitoring, audit, backups, etc.) are intentionally outside Content Management.

## Homepage behavior notes

- **Programs**: homepage shows published programs only, ordered by display order, limited to 6; card numbering is display-order based (`01..`) from the rendered collection; CTA links to `/[locale]/programs`; cards link to program detail routes.
- **Success Stories**: homepage shows published/visible stories from existing section/service; "View All Success Stories" CTA links to existing public route `public.media.stories` (`/[locale]/media/stories`); no duplicate route added.
- **Card actions**: shared `resources/js/Components/Public/CardActionLink.vue` is used for the Stories CTA; `StoryCard.vue` keeps its own action styling but now uses 44px tap target and RTL arrow correction. Reuse further only where it does not change card-specific behavior.

## Verification

- Automated tests added: `tests/Feature/HomepageCmsMappingAndContentTest.php` (CMS mapping/visibility/route targets, programs published-only/order, stories published-only + listing route name).
- Execution in this environment: `php -l` passed for changed PHP files; `vendor/bin/phpunit` / `php artisan test` did not complete because PHPUnit bootstrap hung before running tests (environment blocker). See final handoff for exact command status.
- Browser visual verification was not completed in this pass.
