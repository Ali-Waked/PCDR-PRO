<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PublicSurfacePreservationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function localeProvider(): array
    {
        return [
            'arabic' => ['ar', 'rtl'],
            'english' => ['en', 'ltr'],
        ];
    }

    public function test_the_public_surface_exposes_only_the_supported_pages_and_asset_routes(): void
    {
        foreach ([
            'public.home', 'public.about', 'public.about.achievements', 'public.about.board',
            'public.about.objectives', 'public.about.vision',
            'public.media.legacy', 'public.media.albums', 'public.album.show',
            'public.media.news', 'public.media.stories',
            'public.indicators', 'public.maps.index', 'public.maps.show',
            'public.reports.index', 'public.reports.show',
            'public.funding.index', 'public.funding.show',
            'public.participate', 'public.volunteer.show', 'public.volunteer.apply',
            'public.work-areas', 'public.programs.index', 'public.programs.show',
            'public.partners', 'public.contact', 'public.contact.store',
            'public.complaints', 'public.complaints.store',
            'api.public.homepage', 'public.media.download',
            'public.news.index', 'public.news.show',
            'public.projects.index', 'public.projects.show',
            'public.success-stories.index', 'public.success-stories.show',
            'public.operational-documents.download',
        ] as $name) {
            $this->assertTrue(Route::has($name), $name.' is missing.');
        }

        $publicRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'public.'))
            ->map(fn ($route): string => (string) $route->getName())
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            'public.about', 'public.about.achievements', 'public.about.board',
            'public.about.objectives', 'public.about.vision', 'public.album.show',
            'public.complaints', 'public.complaints.store', 'public.contact', 'public.contact.store',
            'public.funding.index', 'public.funding.show', 'public.home', 'public.indicators',
            'public.maps.index', 'public.maps.show',
            'public.media.albums', 'public.media.download', 'public.media.legacy',
            'public.media.news', 'public.media.stories',
            'public.news.index', 'public.news.show',
            'public.operational-documents.download', 'public.participate', 'public.partners',
            'public.programs.index', 'public.programs.show',
            'public.projects.index', 'public.projects.show',
            'public.reports.index', 'public.reports.show',
            'public.success-stories.index', 'public.success-stories.show',
            'public.volunteer.apply', 'public.volunteer.show', 'public.work-areas',
        ], $publicRoutes);
    }

    #[DataProvider('localeProvider')]
    public function test_home_still_renders_in_both_locales(string $locale, string $direction): void
    {
        $this->get('/'.$locale)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('locale', $locale)
                ->where('meta.locale', $locale));
    }

    #[DataProvider('localeProvider')]
    public function test_partners_directory_renders_in_both_locales(string $locale, string $direction): void
    {
        $response = $this->get('/'.$locale.'/partners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Partners')
                ->where('locale', $locale)
                ->where('meta.locale', $locale)
                ->where('directory.activeCategory', 'all')
                ->has('directory.categories'));

        $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'"', (string) $response->getContent());
    }

    public function test_root_still_redirects_to_the_default_locale(): void
    {
        $this->get('/')->assertRedirect('/ar');
    }

    #[DataProvider('localeProvider')]
    public function test_auth_pages_still_render_for_guests(string $locale, string $direction): void
    {
        $login = $this->get('/'.$locale.'/login');
        $login->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'"', (string) $login->getContent());

        $this->get('/'.$locale.'/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        $this->get('/'.$locale.'/cms/login')->assertOk();
    }

    public function test_auth_route_names_are_still_registered(): void
    {
        foreach ([
            'login.show', 'login.store', 'logout', 'password.request', 'password.email',
            'password.store', 'password.reset', 'cms.login', 'cms.login.attempt', 'cms.logout',
        ] as $name) {
            $this->assertTrue(Route::has($name), $name.' is missing.');
        }
    }

    public function test_admin_cms_and_operations_routes_are_still_registered_and_protected(): void
    {
        foreach ([
            'dashboard', 'admin.users.index', 'admin.permissions.index',
            'cms.dashboard', 'cms.projects.index',
            'operations.dashboard', 'phase5.dashboard',
        ] as $name) {
            $this->assertTrue(Route::has($name), $name.' is missing.');
        }

        $this->get('/ar/dashboard')->assertRedirectContains('login');
        $this->get('/ar/admin/users')->assertRedirectContains('login');
        $this->get('/ar/cms/projects')->assertRedirectContains('login');
    }

    public function test_media_download_route_keeps_its_signature_gate(): void
    {
        $this->get(route('public.media.download', ['locale' => 'ar', 'uuid' => 'not-a-media-uuid']))
            ->assertForbidden();
    }
}
