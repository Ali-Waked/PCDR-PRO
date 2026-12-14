<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', '12345678901234567890123456789012');

        $this->withoutVite();
    }

    public function test_guest_receives_the_system_theme_prop(): void
    {
        $this->get('/ar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'system'));
    }

    public function test_shell_seeds_the_theme_from_the_cookie_and_runtime_keeps_the_local_choice(): void
    {
        $shell = (string) file_get_contents(resource_path('views/app.blade.php'));

        $this->assertStringContainsString("request()->cookie('theme')", $shell);
        $this->assertStringContainsString('data-theme=', $shell);
        $this->assertStringContainsString("localStorage.getItem('theme')", $shell);
        $this->assertStringContainsString('document.cookie.match', $shell);
        $this->assertStringNotContainsString('@viteReactRefresh', $shell);

        $app = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('applyThemePreference(readStoredPreference(), { persist: false, transition: false })', $app);
        $this->assertStringContainsString('readStoredPreference()', $app);
    }

    public function test_runtime_applies_the_resolved_theme_and_syncs_across_tabs(): void
    {
        $composable = (string) file_get_contents(resource_path('js/composables/useTheme.js'));

        $this->assertStringContainsString('root.dataset.theme = resolved', $composable);
        $this->assertStringContainsString('root.dataset.themePreference = preference', $composable);
        $this->assertStringContainsString("themePreference.value === 'system'", $composable);
        $this->assertStringContainsString('prefers-color-scheme: dark', $composable);
        $this->assertStringContainsString("window.addEventListener('storage'", $composable);
        $this->assertStringContainsString('readStoredPreference()', $composable);
    }

    public function test_selector_reads_translations_from_the_shared_locale_helper(): void
    {
        $selector = (string) file_get_contents(resource_path('js/Components/Dashboard/ThemeSelector.vue'));

        $this->assertStringContainsString("from '../../Composables/useLocale.js'", $selector);
        $this->assertStringContainsString('const { t, localePath } = useLocale()', $selector);
        $this->assertStringContainsString(':aria-label="t(option.labelKey)"', $selector);
    }

    public function test_selector_labels_are_localized(): void
    {
        $expected = [
            'en' => ['Appearance', 'Light', 'Dark', 'System'],
            'ar' => ['المظهر', 'فاتح', 'داكن', 'النظام'],
        ];

        foreach ($expected as $locale => $labels) {
            /** @var array{account_profile: array<string, mixed>} $translations */
            $translations = require lang_path($locale.'/ui.php');
            $keys = ['theme', 'theme_light', 'theme_dark', 'theme_system'];

            foreach ($keys as $index => $key) {
                $this->assertSame($labels[$index], $translations['account_profile'][$key]);
            }
        }
    }

    public function test_light_theme_text_tokens_avoid_the_axe_contrast_failures(): void
    {
        $tokens = (string) file_get_contents(resource_path('css/tokens.css'));
        $identity = (string) file_get_contents(resource_path('css/pcdr-identity-tokens.css'));
        $chrome = (string) file_get_contents(resource_path('js/Components/Dashboard/DashboardChrome.vue'));

        $this->assertStringContainsString('--pcdr-text-secondary: #5f6a7d;', $tokens);
        $this->assertStringContainsString('--pcdr-muted: #5f6a7d;', $tokens);
        $this->assertStringContainsString('--pcdr-secondary: var(--pcdr-teal-ink);', $tokens);
        $this->assertStringContainsString('--pcdr-id-brand-teal: var(--pcdr-teal-ink);', $identity);
        $this->assertStringContainsString('--pcdr-id-brand-teal: var(--pcdr-teal);', $identity);
        $this->assertStringContainsString('const userTriggerLabel = computed(() => {', $chrome);
        $this->assertStringContainsString(':aria-label="userTriggerLabel"', $chrome);
    }

    public function test_authenticated_user_can_persist_a_theme_without_resubmitting_other_profile_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Theme User',
            'email' => 'theme@example.test',
            'locale' => 'ar',
        ]);

        $this->actingAs($user)
            ->put(route('account.profile.update', ['locale' => 'ar']), [
                'theme' => 'dark',
            ])
            ->assertRedirect();

        $this->assertSame('dark', $user->fresh()->theme);

        $this->actingAs($user)
            ->get('/ar/dashboard/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('theme', 'dark')
                ->where('auth.user.theme', 'dark')
                ->where('profile.theme', 'dark')
            );
    }

    public function test_system_theme_is_stored_as_null_and_resolved_to_system(): void
    {
        $user = User::factory()->create([
            'locale' => 'ar',
            'theme' => 'dark',
        ]);

        $this->actingAs($user)
            ->put(route('account.profile.update', ['locale' => 'ar']), [
                'theme' => 'system',
            ])
            ->assertRedirect();

        $this->assertNull($user->fresh()->theme);

        $this->actingAs($user)
            ->get('/en/dashboard/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'system'));
    }

    public function test_invalid_theme_values_are_rejected(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);

        $this->actingAs($user)
            ->from(route('account.profile.show', ['locale' => 'ar']))
            ->put(route('account.profile.update', ['locale' => 'ar']), [
                'theme' => 'high-contrast',
            ])
            ->assertRedirect(route('account.profile.show', ['locale' => 'ar']))
            ->assertSessionHasErrors('theme');

        $this->assertSame(User::THEME_SYSTEM, $user->fresh()->theme ?: User::THEME_SYSTEM);
    }
}
