<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\EmailTemplate;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\AccessManagementService;
use App\Services\SiteSettings;
use App\Support\SiteSettingsCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class AutomaticEmailSendingSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    private const COMPLAINT_KEY = 'email.complaint_confirmation_enabled';

    private const CONTACT_KEY = 'email.contact_confirmation_enabled';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private const VOLUNTEER_KEY = 'email.volunteer_application_notification_enabled';

    public function test_website_settings_page_exposes_automatic_email_switches_with_saved_values(): void
    {
        $owner = User::factory()->platformOwner()->create();
        $this->setSending(self::COMPLAINT_KEY, '0');
        $this->setSending(self::CONTACT_KEY, '1');
        $this->setSending(self::VOLUNTEER_KEY, '0');

        $this->actingAs($owner)->get(route('cms.settings.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Settings/Index')
                ->where('settings', function ($settings): bool {
                    $complaint = $settings->firstWhere('key', self::COMPLAINT_KEY);
                    $contact = $settings->firstWhere('key', self::CONTACT_KEY);
                    $volunteer = $settings->firstWhere('key', self::VOLUNTEER_KEY);

                    return $complaint === [
                        'key' => self::COMPLAINT_KEY,
                        'group' => 'email_automation',
                        'type' => 'boolean',
                        'localized' => false,
                        'public' => false,
                        'label' => 'إرسال تأكيد استلام الشكاوى',
                        'description' => 'إرسال رسالة تأكيد إلى صاحب الشكوى بعد حفظها. لا يغيّر هذا الخيار قالب تأكيد الشكاوى المحفوظ.',
                        'value' => '0',
                        'translations' => [],
                    ] && $contact === [
                        'key' => self::CONTACT_KEY,
                        'group' => 'email_automation',
                        'type' => 'boolean',
                        'localized' => false,
                        'public' => false,
                        'label' => 'إرسال تأكيد استلام رسائل التواصل',
                        'description' => 'إرسال رسالة تأكيد إلى صاحب الرسالة بعد حفظ رسالة التواصل. لا يغيّر هذا الخيار قالب تأكيد التواصل المحفوظ.',
                        'value' => '1',
                        'translations' => [],
                    ] && $volunteer === [
                        'key' => self::VOLUNTEER_KEY,
                        'group' => 'email_automation',
                        'type' => 'boolean',
                        'localized' => false,
                        'public' => false,
                        'label' => 'إرسال بريد إلكتروني تلقائي عند وصول طلب تطوع جديد',
                        'description' => 'يرسل إشعارًا داخليًا تلقائيًا بالبريد الإلكتروني عند استلام طلب تطوع جديد. تبقى الإشعارات داخل النظام مستقلة. الافتراضي: معطّل.',
                        'value' => '0',
                        'translations' => [],
                    ];
                })
                ->where('groups', fn ($groups): bool => $groups->contains(fn (array $group): bool => $group === [
                    'key' => 'email_automation',
                    'label' => 'إعدادات إرسال البريد الإلكتروني التلقائي',
                    'description' => 'تتحكم هذه المفاتيح في الإرسال التلقائي للبريد الإلكتروني. عدّل محتوى القوالب وتصميمها من صفحة قوالب البريد الإلكتروني، ثم احفظ هذه المفاتيح باستخدام حفظ التغييرات.',
                ])));
    }

    public function test_switches_are_persisted_independently_and_loaded_from_the_database(): void
    {
        $owner = User::factory()->platformOwner()->create();

        $this->actingAs($owner)->put(route('cms.settings.update', ['locale' => self::LOCALE]), [
            'settings' => [
                ['key' => self::COMPLAINT_KEY, 'value' => false],
                ['key' => self::CONTACT_KEY, 'value' => true],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('website_settings', [
            'key' => self::COMPLAINT_KEY,
            'group' => 'email_automation',
            'type' => 'boolean',
            'is_public' => false,
            'value' => '0',
        ]);
        $this->assertDatabaseHas('website_settings', [
            'key' => self::CONTACT_KEY,
            'group' => 'email_automation',
            'type' => 'boolean',
            'is_public' => false,
            'value' => '1',
        ]);
        $this->assertFalse(app(SiteSettings::class)->enabled(self::COMPLAINT_KEY));
        $this->assertTrue(app(SiteSettings::class)->enabled(self::CONTACT_KEY));

        $this->actingAs($owner)->put(route('cms.settings.update', ['locale' => self::LOCALE]), [
            'settings' => [
                ['key' => self::COMPLAINT_KEY, 'value' => true],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('1', $this->sending(self::COMPLAINT_KEY));
        $this->assertSame('1', $this->sending(self::CONTACT_KEY));
        $this->assertTrue(app(SiteSettings::class)->enabled(self::COMPLAINT_KEY));
        $this->assertTrue(app(SiteSettings::class)->enabled(self::CONTACT_KEY));
    }

    public function test_changing_sending_settings_does_not_change_templates_or_their_status(): void
    {
        $owner = User::factory()->platformOwner()->create();
        $complaint = EmailTemplate::query()->where('key', 'complaint_confirmation')->firstOrFail();
        $contact = EmailTemplate::query()->where('key', 'contact_confirmation')->firstOrFail();
        $complaint->translations()->updateOrCreate(['locale' => self::LOCALE], ['subject' => 'شكوى مخصصة']);
        $contact->update(['is_active' => false]);

        $this->actingAs($owner)->put(route('cms.settings.update', ['locale' => self::LOCALE]), [
            'settings' => [
                ['key' => self::COMPLAINT_KEY, 'value' => false],
                ['key' => self::CONTACT_KEY, 'value' => true],
            ],
        ])->assertRedirect();

        $this->assertSame('شكوى مخصصة', $complaint->fresh()->translationFor(self::LOCALE)->subject);
        $this->assertTrue((bool) $complaint->fresh()->is_active);
        $this->assertFalse((bool) $contact->fresh()->is_active);
    }

    public function test_template_editing_does_not_change_sending_settings(): void
    {
        $owner = User::factory()->platformOwner()->create();
        $template = EmailTemplate::query()->where('key', 'contact_confirmation')->firstOrFail();
        $this->setSending(self::COMPLAINT_KEY, '0');
        $this->setSending(self::CONTACT_KEY, '1');

        $this->actingAs($owner)->put(route('cms.email-templates.update', [
            'locale' => self::LOCALE,
            'template' => $template->id,
        ]), [
            'translations' => [
                'ar' => ['name' => 'تواصل', 'description' => 'وصف', 'subject' => 'موضوع مخصص', 'body' => 'محتوى مخصص'],
                'en' => ['name' => 'Contact', 'description' => 'Description', 'subject' => 'Custom subject', 'body' => 'Custom body'],
            ],
        ])->assertRedirect();

        $this->assertSame('موضوع مخصص', $template->fresh()->translationFor(self::LOCALE)->subject);
        $this->assertSame('0', $this->sending(self::COMPLAINT_KEY));
        $this->assertSame('1', $this->sending(self::CONTACT_KEY));
    }

    public function test_only_authorized_administrators_can_view_or_change_sending_settings(): void
    {
        $viewer = $this->userWith(['settings.view']);

        $this->actingAs($viewer)->get(route('cms.settings.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
        $this->actingAs($viewer)->put(route('cms.settings.update', ['locale' => self::LOCALE]), [
            'settings' => [['key' => self::COMPLAINT_KEY, 'value' => false]],
        ])->assertForbidden();

        $outsider = $this->userWith(['news.view']);

        $this->actingAs($outsider)->get(route('cms.settings.index', ['locale' => self::LOCALE]))->assertForbidden();
        $this->actingAs($outsider)->put(route('cms.settings.update', ['locale' => self::LOCALE]), [
            'settings' => [['key' => self::CONTACT_KEY, 'value' => false]],
        ])->assertForbidden();

        $this->assertSame('1', $this->sending(self::COMPLAINT_KEY));
        $this->assertSame('1', $this->sending(self::CONTACT_KEY));
    }

    public function test_old_submission_email_route_redirects_to_the_template_manager(): void
    {
        $owner = User::factory()->platformOwner()->create();

        $this->actingAs($owner)
            ->get(route('cms.submission-emails.index', ['locale' => 'en']))
            ->assertRedirect(route('cms.email-templates.index', ['locale' => 'en']));
    }

    public function test_private_sending_switches_are_not_exposed_to_the_public_site(): void
    {
        $this->get('/'.self::LOCALE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.public', function ($public): bool {
                    return ! $public->has(self::COMPLAINT_KEY)
                        && ! $public->has(self::CONTACT_KEY)
                        && ! $public->has(self::VOLUNTEER_KEY);
                }));
    }

    private function sending(string $key): ?string
    {
        return WebsiteSetting::query()->where('key', $key)->value('value');
    }

    private function setSending(string $key, string $value): void
    {
        $setting = WebsiteSetting::query()->firstOrNew(['key' => $key]);
        $meta = SiteSettingsCatalog::find($key);

        $setting->fill([
            'group' => $meta['group'] ?? 'email_automation',
            'type' => $meta['type'] ?? 'boolean',
            'is_public' => (bool) ($meta['public'] ?? false),
            'is_localized' => (bool) ($meta['localized'] ?? false),
            'value' => $value,
        ])->save();
    }

    /** @param list<string> $keys */
    private function userWith(array $keys): User
    {
        $role = Role::query()->create([
            'key' => 'automatic-email-test-'.count($keys).'-'.uniqid(),
            'name' => 'Automatic email test role',
        ]);

        foreach ($keys as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'content',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
