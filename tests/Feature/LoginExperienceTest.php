<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class LoginExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_uses_one_generic_response_for_every_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'known@example.test']);

        $this->from('/ar/forgot-password')->post('/ar/forgot-password', [
            'email' => $user->email,
        ])->assertSessionHas('success', __('passwords.sent'));

        $knownMessage = session('success');

        $this->from('/ar/forgot-password')->post('/ar/forgot-password', [
            'email' => 'unknown@example.test',
        ])->assertSessionHas('success', __('passwords.sent'))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame($knownMessage, session('success'));
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
        Notification::assertCount(1);
    }

    public function test_forgot_password_success_flash_reaches_the_inertia_page(): void
    {
        $this->withSession(['success' => __('passwords.sent')])
            ->get('/ar/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ForgotPassword')
                ->where('flash.success', __('passwords.sent')));
    }

    public function test_login_page_renders_the_navy_boot_intro_before_vue_mounts(): void
    {
        $login = $this->get('/en/login');

        $login->assertOk()
            ->assertSee('id="pcdr-boot-intro"', false)
            ->assertSee('data-pcdr-boot-intro', false)
            ->assertSee('background:#3E5172', false)
            ->assertSee('href="/assets/pcdr-homepage/logo/pcdr-logo-animated.svg"', false)
            ->assertSee('animation:pcdr-boot-out 500ms cubic-bezier(.2,0,0,1) 2400ms both', false)
            ->assertSee('url(/assets/pcdr-homepage/logo/pcdr-logo.png)', false)
            ->assertSee('@media(prefers-reduced-motion:reduce){.pcdr-boot-intro{display:none}', false)
            ->assertSee('media="print" onload="this.media=\'all\'"', false);

        $this->get('/en/forgot-password')
            ->assertOk()
            ->assertDontSee('id="pcdr-boot-intro"', false);
    }

    public function test_login_intro_reuses_the_exact_official_logo_assets(): void
    {
        $staticLogo = public_path('assets/pcdr-homepage/logo/pcdr-logo.png');
        $animatedLogo = public_path('assets/pcdr-homepage/logo/pcdr-logo-animated.svg');

        $this->assertFileExists($staticLogo);
        $this->assertFileExists($animatedLogo);
        $this->assertSame(
            '5834fb72446a75cd56ed6a51a06ae1dafcaa56559c62e6906603978eb27ecb9e',
            hash_file('sha256', $staticLogo),
        );
        $this->assertSame(
            '7dc83babf9f49f13e49d381d4c928e616cb41bf1285a6ead3310488aca98a80b',
            hash_file('sha256', $animatedLogo),
        );

        $loginSource = file_get_contents(resource_path('js/Pages/Auth/Login.vue'));
        $introSource = file_get_contents(resource_path('js/Components/Auth/BrandIntro.vue'));
        $layoutSource = file_get_contents(resource_path('js/Layouts/AuthLayout.vue'));
        $supportSource = file_get_contents(resource_path('js/Support/authIntro.js'));

        $this->assertStringContainsString('BrandIntro.vue', $loginSource);
        $this->assertStringContainsString('ANIMATED_LOGO_SRC', $introSource);
        $this->assertStringContainsString('STATIC_LOGO_SRC', $introSource);
        $this->assertStringContainsString("provide('pcdr-auth-ready', { isReady, readyPromise })", $layoutSource);
        $this->assertStringContainsString("inject('pcdr-auth-ready', null)", $introSource);
        $this->assertStringContainsString('pcdr-logo-animated.svg', $supportSource);
        $this->assertStringContainsString('pcdr-logo.png', $supportSource);
    }

    public function test_login_intro_uses_the_official_navy_canvas_and_gated_fade(): void
    {
        $intro = (string) file_get_contents(resource_path('js/Components/Auth/BrandIntro.vue'));
        $gate = (string) file_get_contents(resource_path('js/Support/authIntro.js'));
        $css = (string) file_get_contents(resource_path('css/dashboard.css'));
        $tokens = (string) file_get_contents(resource_path('css/tokens.css'));
        $matches = [];
        $matched = preg_match('/\.auth-intro\s*\{(.*?)\n\}/s', $css, $matches);
        $introBlock = $matches[1] ?? '';

        $this->assertSame(1, $matched);
        $this->assertStringNotContainsString('--auth-', $introBlock);

        foreach (['--intro-canvas:', '--intro-navy:', '--intro-teal-wash:', '--intro-wheat-line:'] as $token) {
            $this->assertStringContainsString($token, $introBlock);
        }

        $this->assertStringContainsString('--intro-canvas: var(--pcdr-navy-700)', $introBlock);
        $this->assertStringContainsString('background-color: var(--intro-canvas);', $introBlock);
        $this->assertStringContainsString('--intro-logo-surface: var(--pcdr-white)', $introBlock);
        $this->assertStringContainsString('--pcdr-navy-700: #3e5172;', $tokens);
        $this->assertStringNotContainsString('--intro-canvas-warm', $css);

        $this->assertStringContainsString('AUTH_INTRO_MIN_VISIBLE_MS = 2400', $gate);
        $this->assertStringContainsString('AUTH_INTRO_LEAVE_MS = 500', $gate);
        $this->assertStringContainsString('AUTH_INTRO_READY_FALLBACK_MS = 4500', $gate);
        $this->assertStringContainsString('if (!painted || !fontsSettled || !logoSettled)', $gate);
        $this->assertStringContainsString("doc.querySelector('#pc-auth-main form')", $gate);
        $this->assertStringContainsString('createAuthIntroGate({', $intro);
        $this->assertStringContainsString("leaving ? 'leaving' : 'visible'", $intro);
        $this->assertStringContainsString('claimLoginIntro()', $intro);
        $this->assertStringContainsString('data-auth-intro-identity', $intro);
        $this->assertStringContainsString('data-auth-intro-tagline', $intro);
        $this->assertStringNotContainsString('sessionStorage', $intro.$gate);
        $this->assertStringNotContainsString('LEAVE_AT', $intro);
        $this->assertStringContainsString('(prefers-reduced-motion: reduce)', $intro);
        $this->assertStringContainsString('.auth-intro,', $css);

        foreach (['Auth/ForgotPassword.vue', 'Auth/ResetPassword.vue', 'Auth/VerifyEmail.vue', 'Cms/Login.vue'] as $page) {
            $this->assertStringNotContainsString('BrandIntro', (string) file_get_contents(resource_path("js/Pages/{$page}")), $page);
        }
    }

    public function test_the_login_intro_claim_is_released_only_when_leaving_login(): void
    {
        $support = (string) file_get_contents(resource_path('js/Support/authIntro.js'));
        $app = (string) file_get_contents(resource_path('js/app.js'));
        $intro = (string) file_get_contents(resource_path('js/Components/Auth/BrandIntro.vue'));
        $layout = (string) file_get_contents(resource_path('js/Layouts/AuthLayout.vue'));

        $this->assertStringContainsString('logoSource: ANIMATED_LOGO_SRC', $layout);
        $this->assertStringContainsString("export const AUTH_INTRO_PAGE = 'Auth/Login'", $support);
        $this->assertStringContainsString('export function claimLoginIntro()', $support);
        $this->assertStringContainsString('export function releaseLoginIntro()', $support);
        $this->assertStringContainsString("router.on('navigate'", $app);
        $this->assertStringContainsString(
            'activePageComponent === AUTH_INTRO_PAGE && nextPageComponent !== AUTH_INTRO_PAGE',
            $app,
        );
        $this->assertStringContainsString('releaseLoginIntro()', $app);
        $this->assertStringNotContainsString('sessionStorage', $support.$app.$intro);
    }

    public function test_login_pages_receive_the_exact_official_identity_and_tagline(): void
    {
        $this->get('/ar/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('site.name', 'جمعية العمل التشاركي في الأزمات والكوارث الخيرية')
                ->where('site.region', 'قطاع غزة')
                ->where('site.slogan', 'من الاستجابة الإنسانية إلى التعافي والتنمية المستدامة'));

        $this->get('/en/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('site.name', 'Participatory Community for Disaster Response')
                ->where('site.region', 'Gaza Strip')
                ->where('site.slogan', 'From humanitarian response to recovery and sustainable development'));
    }

    public function test_login_branding_uses_institutional_messaging_in_arabic_and_english(): void
    {
        $arabicEyebrow = 'بوابة الإدارة والعمل المؤسسي';
        $arabicDescription = 'مساحة موحّدة لإدارة أعمال الجمعية، وتنظيم مواردها، وتعزيز كفاءة العمل المؤسسي.';
        $englishEyebrow = 'Institutional Management Portal';
        $englishDescription = 'A unified workspace to manage the association\'s operations, organize its resources, and strengthen institutional effectiveness.';

        $this->get('/ar/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('direction', 'rtl')
                ->where('ui.dashboard_secure_workspace', $arabicEyebrow)
                ->where('ui.dashboard_auth_title', $arabicDescription)
                ->where('site.slogan', 'من الاستجابة الإنسانية إلى التعافي والتنمية المستدامة'));

        $this->get('/en/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('direction', 'ltr')
                ->where('ui.dashboard_secure_workspace', $englishEyebrow)
                ->where('ui.dashboard_auth_title', $englishDescription)
                ->where('site.slogan', 'From humanitarian response to recovery and sustainable development'));

        $layout = (string) file_get_contents(resource_path('js/Layouts/AuthLayout.vue'));

        $this->assertStringContainsString("t('ui.dashboard_secure_workspace')", $layout);
        $this->assertStringContainsString("t('ui.dashboard_auth_title')", $layout);
        $this->assertStringContainsString('class="pc-auth__description"', $layout);
        $this->assertStringNotContainsString($arabicDescription, $layout);
        $this->assertStringNotContainsString($englishDescription, $layout);

        foreach (['ar', 'en'] as $locale) {
            $translations = (string) file_get_contents(lang_path("{$locale}/website.php"));

            $this->assertStringNotContainsString('وصول تحريري آمن', $translations);
            $this->assertStringNotContainsString('أمِن السردية. اختم خدمة المجتمع.', $translations);
            $this->assertStringNotContainsString('Secure editorial access', $translations);
            $this->assertStringNotContainsString('Steward the story. Serve the community.', $translations);
        }
    }

    public function test_rebranded_login_still_authenticates_active_users(): void
    {
        $user = User::factory()->create([
            'email' => 'institutional-login@example.test',
            'password' => 'institutional-password-123',
        ]);

        $this->post('/ar/login', [
            'email' => $user->email,
            'password' => 'institutional-password-123',
        ])->assertRedirect('/ar/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_debug_console_is_hidden_on_auth_pages_and_still_available_elsewhere(): void
    {
        $previousEnvironment = app()->environment();
        app()->detectEnvironment(fn () => 'local');

        try {
            foreach (['/ar/login', '/en/forgot-password', '/en/reset-password/example-token', '/en/cms/login'] as $path) {
                $response = $this->get($path);

                $response->assertOk();
                $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/eruda', $response->getContent(), $path);
            }

            $this->get('/en')
                ->assertOk()
                ->assertSee('cdn.jsdelivr.net/npm/eruda', false);
        } finally {
            app()->detectEnvironment(fn () => $previousEnvironment);
        }

        $devtools = (string) file_get_contents(resource_path('views/components/devtools.blade.php'));

        $this->assertStringContainsString("app()->environment('local') && config('app.debug')", $devtools);
        $this->assertStringContainsString("'login.*'", $devtools);
        $this->assertStringContainsString("'password.*'", $devtools);
        $this->assertStringContainsString("'verification.*'", $devtools);
        $this->assertStringContainsString("'cms.login*'", $devtools);
    }

    public function test_all_existing_auth_pages_share_the_unified_design_system(): void
    {
        $pages = [
            'js/Pages/Auth/Login.vue',
            'js/Pages/Auth/ForgotPassword.vue',
            'js/Pages/Auth/ResetPassword.vue',
            'js/Pages/Auth/VerifyEmail.vue',
            'js/Pages/Cms/Login.vue',
        ];

        foreach ($pages as $page) {
            $source = file_get_contents(resource_path($page));

            $this->assertStringContainsString('AuthLayout.vue', $source, $page);
            $this->assertStringContainsString('AuthHeader.vue', $source, $page);
            $this->assertStringContainsString('pc-auth__links', $source, $page);
        }

        $passwordPages = [
            'js/Pages/Auth/Login.vue',
            'js/Pages/Auth/ResetPassword.vue',
            'js/Pages/Cms/Login.vue',
        ];

        foreach ($passwordPages as $page) {
            $this->assertStringContainsString(
                'PasswordInput.vue',
                file_get_contents(resource_path($page)),
                $page,
            );
        }
    }

    public function test_new_auth_interface_strings_are_localized_in_arabic_and_english(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (['show_password', 'hide_password', 'check_email_title'] as $key) {
                $this->assertNotEmpty(__("ui.auth.{$key}", [], $locale), "{$locale}.{$key}");
            }
        }

        $this->assertNotSame(__('ui.auth.show_password', [], 'ar'), __('ui.auth.show_password', [], 'en'));
    }

    public function test_password_reset_still_uses_the_laravel_broker_and_rejects_invalid_tokens(): void
    {
        $user = User::factory()->create(['email' => 'reset-experience@example.test']);
        $token = Password::broker()->createToken($user);

        $this->post('/ar/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'brand-new-password-123',
            'password_confirmation' => 'brand-new-password-123',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('brand-new-password-123', $user->fresh()->password));

        $this->post('/ar/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password-123',
            'password_confirmation' => 'brand-new-password-123',
        ])->assertRedirect('/ar/login');

        $this->assertTrue(Hash::check('brand-new-password-123', $user->fresh()->password));
    }

    public function test_email_verification_signature_is_still_enforced(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get("/ar/verify-email/{$user->id}/".sha1($user->email))
            ->assertForbidden();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'locale' => 'ar',
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect('/ar/dashboard');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
