<?php

declare(strict_types=1);

use App\Http\Controllers\Account\AvatarController;
use App\Http\Controllers\Account\EmailChangeController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\AccessController;
use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AuditArchiveController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BoardMemberController;
use App\Http\Controllers\Admin\BoardTermController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Cms\ArticleController;
use App\Http\Controllers\Cms\AuthController;
use App\Http\Controllers\Cms\ComplaintController as CmsComplaintController;
use App\Http\Controllers\Cms\DashboardController;
use App\Http\Controllers\Cms\DirectoryPartnerCategoryController;
use App\Http\Controllers\Cms\DirectoryPartnerController;
use App\Http\Controllers\Cms\EmailTemplateController;
use App\Http\Controllers\Cms\FundingOpportunityController as CmsFundingOpportunityController;
use App\Http\Controllers\Cms\GalleryController as CmsGalleryController;
use App\Http\Controllers\Cms\IndicatorController as CmsIndicatorController;
use App\Http\Controllers\Cms\InquiryController;
use App\Http\Controllers\Cms\MapController as CmsMapController;
use App\Http\Controllers\Cms\MapLayerController as CmsMapLayerController;
use App\Http\Controllers\Cms\MediaController as CmsMediaController;
use App\Http\Controllers\Cms\MediaPickerController;
use App\Http\Controllers\Cms\PillarController as CmsPillarController;
use App\Http\Controllers\Cms\PreviewController;
use App\Http\Controllers\Cms\ProgramController as CmsProgramController;
use App\Http\Controllers\Cms\ProjectController as CmsProjectController;
use App\Http\Controllers\Cms\PublicationController;
use App\Http\Controllers\Cms\RichTextMediaController;
use App\Http\Controllers\Cms\SectionContentController;
use App\Http\Controllers\Cms\SettingController;
use App\Http\Controllers\Cms\StructureController;
use App\Http\Controllers\Cms\SubmissionEmailController;
use App\Http\Controllers\Cms\SuccessStoryController;
use App\Http\Controllers\Cms\VisionMissionController;
use App\Http\Controllers\Cms\VolunteerApplicationController as CmsVolunteerApplicationController;
use App\Http\Controllers\Cms\VolunteerOpportunityController as CmsVolunteerOpportunityController;
use App\Http\Controllers\Phase5\WebhookController;
use App\Http\Controllers\Public\AboutChildController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\AchievementsController as PublicAchievementsController;
use App\Http\Controllers\Public\ComplaintController as PublicComplaintController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\EditorialContentController;
use App\Http\Controllers\Public\GalleryController as PublicGalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\HomepageApiController;
use App\Http\Controllers\Public\KnowledgeCenterController;
use App\Http\Controllers\Public\MapsController;
use App\Http\Controllers\Public\MediaCenterController;
use App\Http\Controllers\Public\MediaChildController;
use App\Http\Controllers\Public\MediaController;
use App\Http\Controllers\Public\ParticipationController;
use App\Http\Controllers\Public\PartnersController;
use App\Http\Controllers\Public\ProgramsController;
use App\Http\Controllers\Public\PublicBoardController;
use App\Http\Controllers\Public\RobotsController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\WorkAreasController;
use App\Http\Middleware\EnsureDashboardFeatureAvailable;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectToLocalizedUrl;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetWebsiteLocale;
use App\Services\SiteSettings;
use Illuminate\Support\Facades\Route;

// Installation and destructive maintenance endpoints are intentionally not
// exposed over HTTP. Privileged setup is performed only through the CLI with
// explicit operator access to the server. The former unauthenticated
// `/_run/` migration/seeding endpoint was a critical security defect.

$sectionPattern = implode('|', array_map(
    static fn (string $key): string => preg_quote($key, '/'),
    array_keys((array) config('cms_structure.sections', [])),
));

$editorialPattern = implode('|', array_map(
    static fn (string $key): string => preg_quote($key, '/'),
    array_keys((array) config('cms_structure.editorial_sections', [])),
));

Route::get('/', function () {
    $locale = app(SiteSettings::class)->value(
        'website.default_language',
        (string) config('website.default_locale', 'ar'),
    );

    return redirect()->to('/'.(in_array($locale, (array) config('website.locales', ['ar', 'en']), true) ? $locale : 'ar'));
})->name('root');

// Legacy unprefixed authentication URLs redirect to the Arabic default.
Route::get('/login', fn () => redirect()->route('login.show', ['locale' => 'ar']));
Route::get('/forgot-password', fn () => redirect()->route('password.request', ['locale' => 'ar']));
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// First read-only public JSON surface. It is deliberately isolated from the
// localized Inertia routes and serves published homepage content only.
Route::get('/api/public/homepage', HomepageApiController::class)
    ->middleware('throttle:60,1')
    ->name('api.public.homepage');

// Signed, rate-limited inbound webhook receiver. CSRF is replaced by HMAC
// verification inside the controller and the route fails closed when webhooks
// are disabled in config/phase5.php.
Route::post('/webhooks/inbound/{integration:key}', [WebhookController::class, 'inbound'])
    ->middleware('throttle:30,1')
    ->name('phase5.webhooks.inbound');

Route::prefix('{locale}')
    ->where(['locale' => 'ar|en'])
    ->group(function () use ($sectionPattern, $editorialPattern): void {
        // Single route registration: a duplicate same-URI route overwrites the
        // method/URI match and can drop the earlier name from the route collection.
        Route::get('/', HomeController::class)->name('public.home');

        Route::get('/media/{uuid}/download', [MediaController::class, 'download'])->name('public.media.download');

        Route::get('/about', [AboutController::class, 'index'])->name('public.about');
        Route::get('/about/vision', [AboutChildController::class, 'vision'])->name('public.about.vision');
        Route::get('/about/objectives', [AboutChildController::class, 'objectives'])->name('public.about.objectives');
        Route::get('/about/achievements', PublicAchievementsController::class)->name('public.about.achievements');
        Route::get('/about/board', [PublicBoardController::class, 'index'])->name('board.index');
        // Legacy name kept for existing links. Laravel keeps a single name per
        // method + URI, so the alias is registered as HEAD on the same URI and
        // generates the identical localized URL.
        Route::match(['HEAD'], '/about/board', [PublicBoardController::class, 'index'])
            ->name('public.about.board');
        Route::get('/media', [MediaCenterController::class, 'index'])->name('public.media.center');
        Route::get('/media/news', [MediaChildController::class, 'news'])->name('public.media.news');
        Route::get('/media/albums', [PublicGalleryController::class, 'index'])->name('public.media.albums');
        Route::get('/media/stories', [MediaChildController::class, 'stories'])->name('public.media.stories');
        Route::get('/media/albums/{album}', [PublicGalleryController::class, 'show'])
            ->where('album', '[A-Za-z0-9_-]+')
            ->name('public.album.show');

        // Authoritative localized editorial pages. Their records, translations
        // and detail links come exclusively from the CMS tables.
        Route::get('/news', [EditorialContentController::class, 'news'])->name('public.news.index');
        Route::get('/news/{news}', [EditorialContentController::class, 'newsShow'])->name('public.news.show');
        Route::get('/projects', [EditorialContentController::class, 'projects'])->name('public.projects.index');
        Route::get('/projects/{project}', [EditorialContentController::class, 'projectShow'])->name('public.projects.show');
        Route::get('/success-stories', [EditorialContentController::class, 'successStories'])
            ->name('public.success-stories.index');
        Route::get('/success-stories/{story}', [EditorialContentController::class, 'storyShow'])
            ->name('public.success-stories.show');

        Route::get('/work-areas', [WorkAreasController::class, 'index'])->name('public.work-areas');
        Route::get('/programs', [ProgramsController::class, 'index'])->name('public.programs.index');
        Route::get('/programs/{program}', [ProgramsController::class, 'show'])->name('public.programs.show');
        Route::get('/reports', [KnowledgeCenterController::class, 'reports'])->name('public.reports.index');
        Route::get('/reports/{slug}', [KnowledgeCenterController::class, 'reportShow'])->name('public.reports.show');
        Route::get('/information-center', [KnowledgeCenterController::class, 'informationCenter'])->name('public.information-center');
        Route::get('/maps', [MapsController::class, 'index'])->name('public.maps.index');
        Route::get('/maps/{slug}', [MapsController::class, 'show'])
            ->where('slug', '[A-Za-z0-9_-]+')
            ->name('public.maps.show');
        Route::get('/funding-opportunities', [KnowledgeCenterController::class, 'funding'])->name('public.funding.index');
        Route::get('/funding-opportunities/{slug}', [KnowledgeCenterController::class, 'fundingShow'])->name('public.funding.show');
        Route::get('/participate', [ParticipationController::class, 'index'])->name('public.participate');
        Route::get('/participate/{opportunity}', [ParticipationController::class, 'show'])
            ->name('public.volunteer.show');
        Route::post('/participate/{opportunity}/apply', [ParticipationController::class, 'apply'])
            ->middleware('throttle:6,10')
            ->name('public.volunteer.apply');

        Route::get('/partners', PartnersController::class)->name('public.partners');
        Route::get('/contact', [ContactController::class, 'index'])->name('public.contact');
        Route::post('/contact', [ContactController::class, 'store'])
            ->middleware('throttle:10,5')
            ->name('public.contact.store');
        Route::get('/complaints', [PublicComplaintController::class, 'index'])->name('public.complaints');
        Route::post('/complaints', [PublicComplaintController::class, 'store'])
            ->middleware('throttle:10,5')
            ->name('public.complaints.store');

        Route::prefix('cms')->name('cms.')->group(function () use ($sectionPattern, $editorialPattern): void {
            Route::middleware('throttle:10,5')->group(function (): void {
                Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
                Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
            });
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            // Every CMS route is protected by the `cms` middleware below,
            // which redirects guests to the real localized `cms.login` route.
            // Account status is enforced before permission evaluation.
            Route::middleware('account.active')->group(function () use ($sectionPattern, $editorialPattern): void {
                Route::get('/', DashboardController::class)->middleware('cms:pillars.view')->name('dashboard');

                // Homepage content is managed exclusively through the centralized
                // structure and typed section routes below. The legacy standalone
                // /cms/homepage editor has been removed; public rendering and its
                // shared services remain untouched.

                // Centralized website structure: fixed pages and sections only.
                Route::get('/content-management', [StructureController::class, 'index'])
                    ->middleware('cms:website_structure.view')->name('content-management.index');

                // Dedicated editor for the shared Vision and Mission copy. It uses
                // the existing homepage.update permission and the same organization
                // translations that feed the public page.
                Route::get('/vision-mission', [VisionMissionController::class, 'edit'])
                    ->middleware('cms:homepage.update')->name('vision-mission.edit');
                Route::put('/vision-mission', [VisionMissionController::class, 'update'])
                    ->middleware('cms:homepage.update')->name('vision-mission.update');
                Route::post('/vision-mission/principles', [VisionMissionController::class, 'storePrinciple'])
                    ->middleware('cms:homepage.update')->name('vision-mission.principles.store');
                Route::put('/vision-mission/principles/{homepageSectionItem}', [VisionMissionController::class, 'updatePrinciple'])
                    ->middleware('cms:homepage.update')->name('vision-mission.principles.update');
                Route::delete('/vision-mission/principles/{homepageSectionItem}', [VisionMissionController::class, 'destroyPrinciple'])
                    ->middleware('cms:homepage.update')->name('vision-mission.principles.destroy');
                Route::patch('/vision-mission/principles/{homepageSectionItem}/toggle', [VisionMissionController::class, 'togglePrinciple'])
                    ->middleware('cms:homepage.update')->name('vision-mission.principles.toggle');
                Route::post('/vision-mission/principles/reorder', [VisionMissionController::class, 'reorderPrinciples'])
                    ->middleware('cms:homepage.update')->name('vision-mission.principles.reorder');

                // Dedicated Photo Gallery management. Albums only link assets
                // from the shared Media Library managed by /cms/media.
                Route::get('/gallery', [CmsGalleryController::class, 'index'])
                    ->middleware('cms:homepage.view')->name('gallery.index');
                Route::post('/gallery', [CmsGalleryController::class, 'store'])
                    ->middleware('cms:homepage.update')->name('gallery.store');
                Route::put('/gallery/{album}', [CmsGalleryController::class, 'update'])
                    ->middleware('cms:homepage.update')->name('gallery.update');
                Route::delete('/gallery/{album}', [CmsGalleryController::class, 'destroy'])
                    ->middleware('cms:homepage.update')->name('gallery.destroy');
                Route::patch('/gallery/{album}/status', [CmsGalleryController::class, 'status'])
                    ->middleware('cms:homepage.update')->name('gallery.status');

                Route::patch('/content-management/pages/{websitePage:key}/toggle', [StructureController::class, 'togglePage'])
                    ->middleware('cms:website_structure.update')->name('content-management.pages.toggle');
                Route::patch('/content-management/sections/{homepageSection:key}/toggle', [StructureController::class, 'toggleSection'])
                    ->middleware('cms:website_structure.update')->name('content-management.sections.toggle');
                Route::post('/content-management/sections/reorder', [StructureController::class, 'reorder'])
                    ->middleware('cms:website_structure.update')->name('content-management.sections.reorder');

                // Typed content editing for predefined sections. The homepage
                // settings surface exposes only hero and impact; other sections
                // are linked from their authoritative CMS modules.
                Route::get('/content/{section}', [SectionContentController::class, 'index'])
                    ->middleware('cms:homepage.view')->name('content.index')->where('section', $sectionPattern);
                Route::post('/content/{section}', [SectionContentController::class, 'store'])
                    ->middleware('cms:homepage.update')->name('content.store')->where('section', $sectionPattern);
                Route::post('/content/{section}/reorder', [SectionContentController::class, 'reorder'])
                    ->middleware('cms:homepage.update')->name('content.reorder')->where('section', $sectionPattern);
                Route::put('/content/{section}/organization', [SectionContentController::class, 'organization'])
                    ->middleware('cms:homepage.update')->name('content.organization')->where('section', $sectionPattern);
                Route::put('/content/{section}/presentation', [SectionContentController::class, 'presentation'])
                    ->middleware('cms:homepage.update')->name('content.presentation')->where('section', $sectionPattern);
                Route::put('/content/{section}/{sectionItem}', [SectionContentController::class, 'update'])
                    ->middleware('cms:homepage.update')->name('content.update')->where('section', $sectionPattern);
                Route::delete('/content/{section}/{sectionItem}', [SectionContentController::class, 'destroy'])
                    ->middleware('cms:homepage.update')->name('content.destroy')->where('section', $sectionPattern);
                Route::patch('/content/{section}/{sectionItem}/toggle', [SectionContentController::class, 'toggle'])
                    ->middleware('cms:homepage.update')->name('content.toggle')->where('section', $sectionPattern);
                Route::post('/content/{section}/{sectionItem}/images', [SectionContentController::class, 'attachAlbumImages'])
                    ->middleware('cms:homepage.update')->name('content.album.images')->where('section', 'albums');

                // Stories and albums are edited in dedicated surfaces that reuse
                // the same typed section storage. No parallel table is created.
                Route::prefix('editorial/{section}')->name('editorial.')->group(function () use ($editorialPattern): void {
                    Route::get('/', [SectionContentController::class, 'index'])
                        ->middleware('cms:homepage.view')->name('index')->where('section', $editorialPattern);
                    Route::post('/', [SectionContentController::class, 'store'])
                        ->middleware('cms:homepage.update')->name('store')->where('section', $editorialPattern);
                    Route::post('/reorder', [SectionContentController::class, 'reorder'])
                        ->middleware('cms:homepage.update')->name('reorder')->where('section', $editorialPattern);
                    Route::put('/{sectionItem}', [SectionContentController::class, 'update'])
                        ->middleware('cms:homepage.update')->name('update')->where('section', $editorialPattern);
                    Route::delete('/{sectionItem}', [SectionContentController::class, 'destroy'])
                        ->middleware('cms:homepage.update')->name('destroy')->where('section', $editorialPattern);
                    Route::patch('/{sectionItem}/toggle', [SectionContentController::class, 'toggle'])
                        ->middleware('cms:homepage.update')->name('toggle')->where('section', $editorialPattern);
                    Route::post('/{sectionItem}/images', [SectionContentController::class, 'attachAlbumImages'])
                        ->middleware('cms:homepage.update')->name('album.images')->where('section', 'albums');
                });

                Route::middleware('cms:pillars.view')->group(function (): void {
                    Route::get('/pillars', [CmsPillarController::class, 'index'])->name('pillars.index');
                    Route::get('/pillars/create', [CmsPillarController::class, 'create'])->name('pillars.create');
                    Route::post('/pillars', [CmsPillarController::class, 'store'])->name('pillars.store');
                    Route::get('/pillars/{content}/edit', [CmsPillarController::class, 'edit'])->name('pillars.edit');
                    Route::put('/pillars/{content}', [CmsPillarController::class, 'update'])->name('pillars.update');
                    Route::delete('/pillars/{content}', [CmsPillarController::class, 'destroy'])->name('pillars.destroy');
                    Route::post('/pillars/reorder', [CmsPillarController::class, 'reorder'])->name('pillars.reorder');
                    Route::post('/pillars/{content}/status', [CmsPillarController::class, 'status'])->name('pillars.status');
                });

                Route::middleware('cms:programs.view')->group(function (): void {
                    Route::get('/programs', [CmsProgramController::class, 'index'])->name('programs.index');
                    Route::get('/programs/create', [CmsProgramController::class, 'create'])->name('programs.create');
                    Route::post('/programs', [CmsProgramController::class, 'store'])->name('programs.store');
                    Route::get('/programs/{content}/edit', [CmsProgramController::class, 'edit'])->name('programs.edit');
                    Route::put('/programs/{content}', [CmsProgramController::class, 'update'])->name('programs.update');
                    Route::delete('/programs/{content}', [CmsProgramController::class, 'destroy'])->name('programs.destroy');
                    Route::post('/programs/reorder', [CmsProgramController::class, 'reorder'])->name('programs.reorder');
                    Route::post('/programs/{content}/status', [CmsProgramController::class, 'status'])->name('programs.status');
                });

                Route::middleware('cms:projects.view')->group(function (): void {
                    Route::get('/projects', [CmsProjectController::class, 'index'])->name('projects.index');
                    Route::get('/projects/create', [CmsProjectController::class, 'create'])->name('projects.create');
                    Route::post('/projects', [CmsProjectController::class, 'store'])->name('projects.store');
                    Route::get('/projects/{content}/edit', [CmsProjectController::class, 'edit'])->name('projects.edit');
                    Route::put('/projects/{content}', [CmsProjectController::class, 'update'])->name('projects.update');
                    Route::delete('/projects/{content}', [CmsProjectController::class, 'destroy'])->name('projects.destroy');
                    Route::post('/projects/{content}/status', [CmsProjectController::class, 'status'])->name('projects.status');
                });

                Route::middleware('cms:news.view')->group(function (): void {
                    Route::get('/news', [ArticleController::class, 'index'])->name('news.index');
                    Route::get('/news/create', [ArticleController::class, 'create'])->name('news.create');
                    Route::post('/news', [ArticleController::class, 'store'])->name('news.store');
                    Route::get('/news/{content}/edit', [ArticleController::class, 'edit'])->name('news.edit');
                    Route::put('/news/{content}', [ArticleController::class, 'update'])->name('news.update');
                    Route::delete('/news/{content}', [ArticleController::class, 'destroy'])->name('news.destroy');
                    Route::post('/news/{content}/status', [ArticleController::class, 'status'])->name('news.status');
                });

                Route::middleware('cms:publications.view')->group(function (): void {
                    Route::get('/publications', [PublicationController::class, 'index'])->name('publications.index');
                    Route::get('/publications/create', [PublicationController::class, 'create'])->name('publications.create');
                    Route::post('/publications', [PublicationController::class, 'store'])->name('publications.store');
                    Route::get('/publications/{publication}/edit', [PublicationController::class, 'edit'])->name('publications.edit');
                    Route::put('/publications/{publication}', [PublicationController::class, 'update'])->name('publications.update');
                    Route::delete('/publications/{publication}', [PublicationController::class, 'destroy'])->name('publications.destroy');
                    Route::post('/publications/{publication}/status', [PublicationController::class, 'status'])->name('publications.status');
                });

                Route::middleware('cms:indicators.view')->group(function (): void {
                    Route::get('/indicators', [CmsIndicatorController::class, 'index'])->name('indicators.index');
                    Route::get('/indicators/create', [CmsIndicatorController::class, 'create'])->name('indicators.create');
                    Route::post('/indicators', [CmsIndicatorController::class, 'store'])->name('indicators.store');
                    Route::get('/indicators/{record}/edit', [CmsIndicatorController::class, 'edit'])->name('indicators.edit');
                    Route::put('/indicators/{record}', [CmsIndicatorController::class, 'update'])->name('indicators.update');
                    Route::delete('/indicators/{record}', [CmsIndicatorController::class, 'destroy'])->name('indicators.destroy');
                    Route::post('/indicators/{record}/status', [CmsIndicatorController::class, 'status'])->name('indicators.status');
                });

                Route::middleware('cms:map_layers.view')->group(function (): void {
                    Route::get('/maps', [CmsMapController::class, 'index'])->name('maps.index');
                    Route::get('/maps/create', [CmsMapController::class, 'create'])->name('maps.create');
                    Route::post('/maps', [CmsMapController::class, 'store'])->name('maps.store');
                    Route::get('/maps/{record}/edit', [CmsMapController::class, 'edit'])->name('maps.edit');
                    Route::put('/maps/{record}', [CmsMapController::class, 'update'])->name('maps.update');
                    Route::delete('/maps/{record}', [CmsMapController::class, 'destroy'])->name('maps.destroy');
                    Route::post('/maps/{record}/status', [CmsMapController::class, 'status'])->name('maps.status');
                    Route::get('/maps/{record}/preview', [CmsMapController::class, 'preview'])->name('maps.preview');
                });

                Route::middleware('cms:map_layers.view')->group(function (): void {
                    Route::get('/map-layers', [CmsMapLayerController::class, 'index'])->name('map-layers.index');
                    Route::get('/map-layers/create', [CmsMapLayerController::class, 'create'])->name('map-layers.create');
                    Route::post('/map-layers', [CmsMapLayerController::class, 'store'])->name('map-layers.store');
                    Route::get('/map-layers/{record}/edit', [CmsMapLayerController::class, 'edit'])->name('map-layers.edit');
                    Route::put('/map-layers/{record}', [CmsMapLayerController::class, 'update'])->name('map-layers.update');
                    Route::delete('/map-layers/{record}', [CmsMapLayerController::class, 'destroy'])->name('map-layers.destroy');
                    Route::post('/map-layers/{record}/status', [CmsMapLayerController::class, 'status'])->name('map-layers.status');
                });

                // Funding opportunities CMS is consolidated into Partner Directory (nav removed).
                // Legacy routes remain functional for backward compatibility/bookmarks; index redirects.
                Route::middleware('cms:funding_opportunities.view')->group(function (): void {
                    Route::get('/funding-opportunities', fn (string $locale) => redirect()->route('cms.partner-directory.index', ['locale' => $locale]))->name('funding-opportunities.index');
                    Route::get('/funding-opportunities/create', [CmsFundingOpportunityController::class, 'create'])->name('funding-opportunities.create');
                    Route::post('/funding-opportunities', [CmsFundingOpportunityController::class, 'store'])->name('funding-opportunities.store');
                    Route::get('/funding-opportunities/{record}/edit', [CmsFundingOpportunityController::class, 'edit'])->name('funding-opportunities.edit');
                    Route::put('/funding-opportunities/{record}', [CmsFundingOpportunityController::class, 'update'])->name('funding-opportunities.update');
                    Route::delete('/funding-opportunities/{record}', [CmsFundingOpportunityController::class, 'destroy'])->name('funding-opportunities.destroy');
                    Route::post('/funding-opportunities/{record}/status', [CmsFundingOpportunityController::class, 'status'])->name('funding-opportunities.status');
                });

                Route::middleware('cms:volunteer_opportunities.view')->group(function (): void {
                    Route::get('/volunteer-opportunities', [CmsVolunteerOpportunityController::class, 'index'])->name('volunteer-opportunities.index');
                    Route::get('/volunteer-opportunities/create', [CmsVolunteerOpportunityController::class, 'create'])->name('volunteer-opportunities.create');
                    Route::post('/volunteer-opportunities', [CmsVolunteerOpportunityController::class, 'store'])->name('volunteer-opportunities.store');
                    Route::get('/volunteer-opportunities/{record}/edit', [CmsVolunteerOpportunityController::class, 'edit'])->name('volunteer-opportunities.edit');
                    Route::put('/volunteer-opportunities/{record}', [CmsVolunteerOpportunityController::class, 'update'])->name('volunteer-opportunities.update');
                    Route::delete('/volunteer-opportunities/{record}', [CmsVolunteerOpportunityController::class, 'destroy'])->name('volunteer-opportunities.destroy');
                    Route::post('/volunteer-opportunities/{record}/status', [CmsVolunteerOpportunityController::class, 'status'])->name('volunteer-opportunities.status');
                });

                // Volunteer applications are unified into the Inquiries CMS UI.
                Route::middleware('cms:volunteer_applications.view')->group(function (): void {
                    Route::get('/volunteer-applications', fn (string $locale) => redirect()->route('cms.inquiries.index', ['locale' => $locale, 'type' => 'volunteer_applications']))->name('volunteer-applications.index');
                    Route::get('/volunteer-applications/{application}', [CmsVolunteerApplicationController::class, 'show'])->name('volunteer-applications.show');
                    Route::patch('/volunteer-applications/{application}', [CmsVolunteerApplicationController::class, 'update'])->name('volunteer-applications.update');
                    Route::delete('/volunteer-applications/{application}', [CmsVolunteerApplicationController::class, 'destroy'])->name('volunteer-applications.destroy');
                });

                // Success stories reuse the existing homepage permissions instead
                // of introducing a new namespace. The controller applies the same
                // action-level authorization as a second boundary.
                Route::prefix('success-stories')->name('success-stories.')->group(function (): void {
                    Route::get('/', [SuccessStoryController::class, 'index'])
                        ->middleware('cms:homepage.view')->name('index');
                    Route::get('/create', [SuccessStoryController::class, 'create'])
                        ->middleware('cms:homepage.update')->name('create');
                    Route::post('/', [SuccessStoryController::class, 'store'])
                        ->middleware('cms:homepage.update')->name('store');
                    Route::get('/{content}/edit', [SuccessStoryController::class, 'edit'])
                        ->middleware('cms:homepage.view')->name('edit');
                    Route::put('/{content}', [SuccessStoryController::class, 'update'])
                        ->middleware('cms:homepage.update')->name('update');
                    Route::delete('/{content}', [SuccessStoryController::class, 'destroy'])
                        ->middleware('cms:homepage.update')->name('destroy');
                    Route::post('/{content}/status', [SuccessStoryController::class, 'status'])
                        ->middleware('cms:homepage.update')->name('status');
                });

                Route::get('/media/picker', MediaPickerController::class)->middleware('cms:media.view')->name('media.picker');
                Route::post('/rich-text/video', [RichTextMediaController::class, 'video'])
                    ->middleware('account.active')->name('rich-text.video');
                Route::get('/media', [CmsMediaController::class, 'index'])->middleware('cms:media.view')->name('media.index');
                Route::post('/media', [CmsMediaController::class, 'store'])->middleware('cms:media.upload')->name('media.store');
                Route::put('/media/{media}', [CmsMediaController::class, 'update'])->middleware('cms:media.update')->name('media.update');
                Route::delete('/media/{media}', [CmsMediaController::class, 'destroy'])->middleware('cms:media.delete')->name('media.destroy');
                Route::get('/media/{media}/signed', [CmsMediaController::class, 'signed'])->middleware('cms:media.view')->name('media.signed');

                Route::prefix('partner-directory')->as('partner-directory.')->middleware('cms:directory_partners.view')->group(function (): void {
                    Route::get('/', [DirectoryPartnerController::class, 'index'])->name('index');
                    Route::get('/categories', [DirectoryPartnerCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/partners/create', [DirectoryPartnerController::class, 'create'])->middleware('cms:directory_partners.create')->name('partners.create');
                    Route::post('/partners', [DirectoryPartnerController::class, 'store'])->middleware('cms:directory_partners.create')->name('partners.store');
                    Route::get('/partners/{partner}/edit', [DirectoryPartnerController::class, 'edit'])->name('partners.edit');
                    Route::put('/partners/{partner}', [DirectoryPartnerController::class, 'update'])->middleware('cms:directory_partners.update')->name('partners.update');
                    Route::delete('/partners/{partner}', [DirectoryPartnerController::class, 'destroy'])->middleware('cms:directory_partners.delete')->name('partners.destroy');
                    Route::post('/partners/{partner}/status', [DirectoryPartnerController::class, 'status'])->name('partners.status');
                    Route::post('/partners/reorder', [DirectoryPartnerController::class, 'reorder'])->middleware('cms:directory_partners.update')->name('partners.reorder');

                    Route::get('/categories/create', [DirectoryPartnerCategoryController::class, 'create'])->middleware('cms:directory_partners.create')->name('categories.create');
                    Route::post('/categories', [DirectoryPartnerCategoryController::class, 'store'])->middleware('cms:directory_partners.create')->name('categories.store');
                    Route::get('/categories/{category}/edit', [DirectoryPartnerCategoryController::class, 'edit'])->name('categories.edit');
                    Route::put('/categories/{category}', [DirectoryPartnerCategoryController::class, 'update'])->middleware('cms:directory_partners.update')->name('categories.update');
                    Route::delete('/categories/{category}', [DirectoryPartnerCategoryController::class, 'destroy'])->middleware('cms:directory_partners.delete')->name('categories.destroy');
                    Route::post('/categories/{category}/status', [DirectoryPartnerCategoryController::class, 'status'])->name('categories.status');
                    Route::post('/categories/reorder', [DirectoryPartnerCategoryController::class, 'reorder'])->middleware('cms:directory_partners.update')->name('categories.reorder');
                });

                Route::get('/settings', [SettingController::class, 'index'])->middleware('cms:settings.view')->name('settings.index');
                Route::put('/settings', [SettingController::class, 'update'])->middleware('cms:settings.update')->name('settings.update');
                Route::post('/settings/video-preview', [SettingController::class, 'previewVideo'])->middleware('cms:settings.update')->name('settings.video-preview');
                Route::post('/settings/image', [SettingController::class, 'uploadImage'])->middleware('cms:settings.update')->name('settings.upload-image');

                Route::get('/preview/{resource}/{content}', PreviewController::class)->name('preview');

                Route::get('/inquiries', [InquiryController::class, 'index'])->middleware('cms:inquiries.view')->name('inquiries.index');
                Route::get('/inquiries/{type}/{inquiry}', [InquiryController::class, 'show'])
                    ->whereIn('type', ['contact', 'complaint'])
                    ->whereNumber('inquiry')
                    ->middleware('cms:inquiries.view')
                    ->name('inquiries.show');
                Route::put('/inquiries/{type}/{inquiry}/status', [InquiryController::class, 'status'])
                    ->whereIn('type', ['contact'])
                    ->whereNumber('inquiry')
                    ->middleware('cms:inquiries.update')
                    ->name('inquiries.status');
                Route::put('/inquiries/{type}/{inquiry}/assign', [InquiryController::class, 'assign'])
                    ->whereIn('type', ['contact'])
                    ->whereNumber('inquiry')
                    ->middleware('cms:inquiries.assign')
                    ->name('inquiries.assign');
                Route::post('/inquiries/{type}/{inquiry}/notes', [InquiryController::class, 'note'])
                    ->whereIn('type', ['contact'])
                    ->whereNumber('inquiry')
                    ->middleware('cms:inquiries.add_internal_note')
                    ->name('inquiries.note');
                Route::post('/inquiries/{type}/{inquiry}/reply', [InquiryController::class, 'reply'])
                    ->whereIn('type', ['contact'])
                    ->whereNumber('inquiry')
                    ->middleware('cms:inquiries.reply')
                    ->name('inquiries.reply');

                // Complaints share the inquiries management surface but keep their
                // own authorization and private data boundaries.
                Route::prefix('complaints')->as('complaints.')->group(function (): void {
                    Route::put('/{complaint}/status', [CmsComplaintController::class, 'status'])
                        ->whereNumber('complaint')->middleware('cms:complaints.update')->name('status');
                    Route::put('/{complaint}/priority', [CmsComplaintController::class, 'priority'])
                        ->whereNumber('complaint')->middleware('cms:complaints.update')->name('priority');
                    Route::put('/{complaint}/assign', [CmsComplaintController::class, 'assign'])
                        ->whereNumber('complaint')->middleware('cms:complaints.assign')->name('assign');
                    Route::post('/{complaint}/notes', [CmsComplaintController::class, 'note'])
                        ->whereNumber('complaint')->middleware('cms:complaints.add_internal_note')->name('notes');
                    Route::post('/{complaint}/resolve', [CmsComplaintController::class, 'resolve'])
                        ->whereNumber('complaint')->middleware('cms:complaints.resolve')->name('resolve');
                });

                Route::middleware('cms:email_templates.view')->group(function (): void {
                    Route::get('/email-templates', [EmailTemplateController::class, 'index'])->name('email-templates.index');
                    Route::post('/email-templates/preview', [EmailTemplateController::class, 'preview'])->name('email-templates.preview');
                    Route::get('/email-templates/mail-health', [EmailTemplateController::class, 'mailStatus'])->name('email-templates.mail-health');
                    Route::post('/email-templates/mail-health/test', [EmailTemplateController::class, 'testMailStatus'])->name('email-templates.mail-health.test');
                    Route::post('/email-templates/send-test', [EmailTemplateController::class, 'sendTest'])
                        ->middleware('throttle:email-test')
                        ->name('email-templates.send-test');
                });
                Route::post('/email-templates', [EmailTemplateController::class, 'store'])->middleware('cms:email_templates.create')->name('email-templates.store');
                Route::post('/email-templates/{template}/duplicate', [EmailTemplateController::class, 'duplicate'])->middleware('cms:email_templates.create')->name('email-templates.duplicate');
                Route::patch('/email-templates/{template}/status', [EmailTemplateController::class, 'setStatus'])->middleware('cms:email_templates.update')->name('email-templates.status');
                Route::post('/email-templates/{template}/restore', [EmailTemplateController::class, 'restoreDefault'])->middleware('cms:email_templates.update')->name('email-templates.restore');
                Route::put('/email-templates/{template}', [EmailTemplateController::class, 'update'])->middleware('cms:email_templates.update')->name('email-templates.update');
                Route::delete('/email-templates/{template}', [EmailTemplateController::class, 'destroy'])->middleware('cms:email_templates.delete')->name('email-templates.destroy');

                Route::get('/submission-emails', [SubmissionEmailController::class, 'redirect'])
                    ->middleware('cms:email_templates.view')
                    ->name('submission-emails.index');
            });
        });

        // Phase 2 authentication and platform administration routes.
        Route::middleware('guest')->group(function (): void {
            Route::get('/login', [AuthenticatedSessionController::class, 'show'])->name('login.show');
            Route::post('/login', [AuthenticatedSessionController::class, 'store'])
                ->middleware('throttle:login')
                ->name('login.store');

            Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
            Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
                ->middleware('throttle:password-reset')
                ->name('password.email');
            Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
            Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.store');
        });

        Route::middleware('auth')->group(function (): void {
            Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

            Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
            Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');
            Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
                ->middleware('throttle:6,1')
                ->name('verification.resend');
        });

        Route::middleware(['auth', 'account.active'])->group(function (): void {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

            // Self-service account security lives under the profile page's
            // #security anchor; there is no separate security page route.
            Route::get('/dashboard/profile', [ProfileController::class, 'show'])->name('account.profile.show');
            Route::put('/dashboard/profile', [ProfileController::class, 'update'])->name('account.profile.update');

            Route::get('/dashboard/profile/email/confirm/{token}', [EmailChangeController::class, 'confirm'])
                ->middleware(['signed', 'throttle:6,1'])
                ->name('account.email.change.confirm');
            Route::post('/dashboard/profile/email', [EmailChangeController::class, 'store'])
                ->middleware('throttle:account-email')
                ->name('account.email.change.request');
            Route::delete('/dashboard/profile/email', [EmailChangeController::class, 'destroy'])
                ->middleware('throttle:account-email')
                ->name('account.email.change.cancel');

            Route::post('/dashboard/profile/password', [PasswordController::class, 'update'])
                ->middleware('throttle:account-sensitive')
                ->name('account.password.update');
            Route::delete('/dashboard/profile/sessions/{reference}', [PasswordController::class, 'revokeSession'])
                ->middleware('throttle:account-sensitive')
                ->name('account.sessions.destroy');
            Route::delete('/dashboard/profile/sessions', [PasswordController::class, 'revokeOtherSessions'])
                ->middleware('throttle:account-sensitive')
                ->name('account.sessions.destroy-others');
            Route::get('/dashboard/profile/sessions', [PasswordController::class, 'sessionsJson'])
                ->middleware('throttle:60,1')
                ->name('account.sessions.index');

            Route::post('/dashboard/profile/avatar', [AvatarController::class, 'store'])
                ->middleware(['throttle:account-avatar', 'throttle:account-avatar-hour'])
                ->name('account.avatar.store');
            Route::delete('/dashboard/profile/avatar', [AvatarController::class, 'destroy'])
                ->middleware('throttle:account-sensitive')
                ->name('account.avatar.destroy');
            Route::get('/dashboard/profile/avatar/{media}/download', [AvatarController::class, 'download'])
                ->middleware(['signed', 'throttle:60,1'])
                ->name('account.avatar.download');

            Route::prefix('admin')->as('admin.')->group(function (): void {
                Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
                Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
                Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
                Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:users.view')->name('users.show');
                Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('users.edit');
                Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
                Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
                Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->middleware('permission:users.update')->name('users.status');
                Route::put('users/{user}/roles', [UserController::class, 'syncRoles'])->middleware('permission:users.assign_roles')->name('users.roles');
                Route::post('users/{user}/reset-password', [UserController::class, 'sendPasswordReset'])->middleware(['permission:users.reset_password', 'throttle:3,1'])->name('users.reset-password');

                // One canonical Roles & Permissions page. The old role and
                // permission index URLs remain as bookmark-compatible redirects.
                Route::get('access', [AccessController::class, 'index'])->middleware('can:access.view')->name('access.index');
                Route::get('roles', [RoleController::class, 'index'])->middleware('can:access.view')->name('roles.index');
                Route::get('roles/create', [RoleController::class, 'create'])->middleware('permission:roles.create')->name('roles.create');
                Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
                Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('can:access.view')->name('roles.edit');
                Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.update')->name('roles.update');
                Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.delete')->name('roles.destroy');
                Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->middleware('permission:roles.update')->name('roles.permissions');

                Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:permissions.view')->name('permissions.index');

                Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit_logs.view')->name('audit-logs.index');
                Route::get('audit-logs/export', [AuditLogController::class, 'export'])->middleware('permission:audit_logs.export')->name('audit-logs.export');
                Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->middleware('permission:audit_logs.view')->name('audit-logs.show');

                Route::get('audit-archives', [AuditArchiveController::class, 'index'])->middleware('permission:audit_archives.view')->name('audit-archives.index');
                Route::post('audit-archives', [AuditArchiveController::class, 'store'])->middleware('permission:audit_archives.manage')->name('audit-archives.store');
                Route::get('audit-archives/{archive}', [AuditArchiveController::class, 'show'])->middleware('permission:audit_archives.view')->name('audit-archives.show');
                Route::put('audit-archives/{archive}', [AuditArchiveController::class, 'update'])->middleware('permission:audit_archives.manage')->name('audit-archives.update');
                Route::get('audit-archives/{archive}/download', [AuditArchiveController::class, 'download'])->middleware('permission:audit_archives.download')->name('audit-archives.download');
                Route::post('audit-archives/{archive}/transition', [AuditArchiveController::class, 'transition'])->middleware('permission:audit_archives.manage')->name('audit-archives.transition');
                Route::post('audit-archives/{archive}/verify', [AuditArchiveController::class, 'verify'])->middleware('permission:audit_archives.manage')->name('audit-archives.verify');

                Route::get('settings', [AdminSettingController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
                Route::put('settings', [AdminSettingController::class, 'update'])->middleware('permission:settings.update')->name('settings.update');

                // Board of directors management. Policies and FormRequests
                // provide a second authorization boundary behind these gates.
                Route::prefix('board')->as('board.')->group(function (): void {
                    Route::get('terms', [BoardTermController::class, 'index'])
                        ->middleware('permission:board.view')->name('terms.index');
                    Route::get('terms/create', [BoardTermController::class, 'create'])
                        ->middleware('permission:board.create')->name('terms.create');
                    Route::post('terms', [BoardTermController::class, 'store'])
                        ->middleware('permission:board.create')->name('terms.store');
                    Route::get('terms/{term}/edit', [BoardTermController::class, 'edit'])
                        ->middleware('permission:board.update')->name('terms.edit');
                    Route::put('terms/{term}', [BoardTermController::class, 'update'])
                        ->middleware('permission:board.update')->name('terms.update');
                    Route::delete('terms/{term}', [BoardTermController::class, 'destroy'])
                        ->middleware('permission:board.delete')->name('terms.destroy');
                    Route::post('terms/{term}/restore', [BoardTermController::class, 'restore'])
                        ->middleware('permission:board.restore')->name('terms.restore')->withTrashed();
                    Route::post('terms/{term}/make-current', [BoardTermController::class, 'makeCurrent'])
                        ->middleware('permission:board.update')->name('terms.make-current');
                    Route::post('terms/{term}/start-next', [BoardTermController::class, 'startNext'])
                        ->middleware('permission:board.create')->name('terms.start-next');

                    Route::get('members', [BoardMemberController::class, 'index'])
                        ->middleware('permission:board.view')->name('members.index');
                    Route::get('members/create', [BoardMemberController::class, 'create'])
                        ->middleware('permission:board.create')->name('members.create');
                    Route::post('members', [BoardMemberController::class, 'store'])
                        ->middleware('permission:board.create')->name('members.store');
                    Route::post('members/photo', [BoardMemberController::class, 'uploadPhoto'])
                        ->middleware('permission:board.create')->name('members.photo');
                    Route::post('members/{term}/reorder', [BoardMemberController::class, 'reorder'])
                        ->middleware('permission:board.reorder')->name('members.reorder');
                    Route::get('members/{member}/edit', [BoardMemberController::class, 'edit'])
                        ->middleware('permission:board.update')->name('members.edit');
                    Route::put('members/{member}', [BoardMemberController::class, 'update'])
                        ->middleware('permission:board.update')->name('members.update');
                    Route::delete('members/{member}', [BoardMemberController::class, 'destroy'])
                        ->middleware('permission:board.delete')->name('members.destroy');
                    Route::post('members/{member}/restore', [BoardMemberController::class, 'restore'])
                        ->middleware('permission:board.restore')->name('members.restore')->withTrashed();
                    Route::post('members/{member}/publish', [BoardMemberController::class, 'publish'])
                        ->middleware('permission:board.publish')->name('members.publish');
                    Route::post('members/{member}/archive', [BoardMemberController::class, 'archive'])
                        ->middleware('permission:board.update')->name('members.archive');
                });

                Route::prefix('achievements')->as('achievements.')->group(function (): void {
                    Route::get('/', [AchievementController::class, 'index'])->middleware('permission:achievements.view')->name('index');
                    Route::get('create', [AchievementController::class, 'create'])->middleware('permission:achievements.create')->name('create');
                    Route::post('/', [AchievementController::class, 'store'])->middleware('permission:achievements.create')->name('store');
                    Route::get('{year}/edit', [AchievementController::class, 'edit'])->middleware('permission:achievements.update')->name('edit');
                    Route::put('{year}', [AchievementController::class, 'update'])->middleware('permission:achievements.update')->name('update');
                    Route::delete('{year}', [AchievementController::class, 'destroy'])->middleware('permission:achievements.delete')->name('destroy');
                    Route::post('{year}/publish', [AchievementController::class, 'publish'])->middleware('permission:achievements.publish')->name('publish');
                    Route::post('{year}/unpublish', [AchievementController::class, 'unpublish'])->middleware('permission:achievements.publish')->name('unpublish');
                    Route::post('{year}/archive', [AchievementController::class, 'archive'])->middleware('permission:achievements.update')->name('archive');
                    Route::post('{year}/default', [AchievementController::class, 'makeDefault'])->middleware('permission:achievements.publish')->name('default');
                    Route::post('{year}/metrics', [AchievementController::class, 'storeMetric'])->middleware('permission:achievements.update')->name('metrics.store');
                    Route::put('{year}/metrics/{metric}', [AchievementController::class, 'updateMetric'])->middleware('permission:achievements.update')->name('metrics.update');
                    Route::delete('{year}/metrics/{metric}', [AchievementController::class, 'destroyMetric'])->middleware('permission:achievements.update')->name('metrics.destroy');
                    Route::post('{year}/metrics/reorder', [AchievementController::class, 'reorderMetrics'])->middleware('permission:achievements.update')->name('metrics.reorder');
                });
            });
        });

        // Phase 4 institutional operational modules.
        require __DIR__.'/operations.php';

        // Phase 5 institutional operating layer.
        require __DIR__.'/phase5.php';

    });

// Unmatched requests may map to an existing localized page. A controller class
// keeps the fallback serializable under `route:cache`. The fallback skips the
// settings/user-data middleware so 404 and redirect responses stay independent
// of database-backed navigation, settings and Inertia shared props.
// `Route::fallback()` is GET/HEAD only; registering the same fallback route
// through `match()` lets non-GET unmatched requests render the normal 404 too.
$localizedFallback = Route::match(
    ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    '{fallbackPlaceholder}',
    RedirectToLocalizedUrl::class,
)
    ->where('fallbackPlaceholder', '.*')
    ->fallback()
    ->withoutMiddleware([
        SetLocale::class,
        SetWebsiteLocale::class,
        EnsureDashboardFeatureAvailable::class,
        HandleInertiaRequests::class,
    ]);
