<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\EmailDeliveryLog;
use App\Models\EmailTemplate;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CmsEmailTemplateTestMail;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CmsSubmissionEmailsTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    private const BOOTSTRAP_EMAIL = 'submission-email-admin@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cms.bootstrap.email', self::BOOTSTRAP_EMAIL);
        config()->set('cms.local_auth_enabled', true);
        $this->withoutVite();
    }

    public function test_administrator_can_open_page_and_edit_both_workflows_independently(): void
    {
        $editor = $this->userWith(['email_templates.view', 'email_templates.update']);

        $this->actingAs($editor)->get(route('cms.submission-emails.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/SubmissionEmails/Index')
                ->where('workflows', fn ($workflows): bool => count($workflows) === 2
                    && $workflows[0]['key'] === 'complaint_confirmation'
                    && $workflows[1]['key'] === 'contact_confirmation')
                ->where('workflows.0.variables.submitter_name.key', 'submitter_name')
                ->where('workflows.0.variables.submission_type.key', 'submission_type')
                ->missing('workflows.0.variables.sender_email')
                ->where('can.update', true));

        $complaint = $this->template('complaint_confirmation');
        $contact = $this->template('contact_confirmation');

        $this->actingAs($editor)->put(route('cms.submission-emails.update', ['locale' => self::LOCALE, 'template' => $complaint->id]), [
            'is_active' => false,
            'translations' => [
                'ar' => ['name' => 'شكاوى مخصصة', 'description' => 'وصف', 'subject' => ' subject {{ submitter_name }} ', 'body' => '<p>مرحباً {{ submitter_name }}</p><script>alert(1)</script>'],
                'en' => ['name' => 'Custom complaints', 'description' => 'Description', 'subject' => 'Custom complaint subject', 'body' => 'Custom complaint body'],
            ],
        ])->assertRedirect();

        $this->assertFalse($complaint->fresh()->is_active);
        $this->assertSame('subject {{ submitter_name }}', $complaint->fresh()->translationFor(self::LOCALE)->subject);
        $this->assertStringNotContainsString('<script', (string) $complaint->fresh()->translationFor(self::LOCALE)->body);
        $this->assertStringContainsString('<p>', (string) $complaint->fresh()->translationFor(self::LOCALE)->body);

        $this->actingAs($editor)->put(route('cms.submission-emails.update', ['locale' => self::LOCALE, 'template' => $contact->id]), [
            'is_active' => true,
            'translations' => [
                'ar' => ['name' => 'تواصل مخصص', 'description' => 'وصف', 'subject' => 'رسالة مخصصة', 'body' => 'محتوى مخصص'],
                'en' => ['name' => 'Custom contact', 'description' => 'Description', 'subject' => 'Custom contact subject', 'body' => 'Custom contact body'],
            ],
        ])->assertRedirect();

        $this->assertTrue($contact->fresh()->is_active);
        $this->assertSame('رسالة مخصصة', $contact->fresh()->translationFor(self::LOCALE)->subject);
    }

    public function test_unauthorized_users_cannot_view_or_update_submission_email_settings(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('cms.submission-emails.index', ['locale' => self::LOCALE]))
            ->assertForbidden();
        $this->actingAs($outsider)->put(route('cms.submission-emails.update', [
            'locale' => self::LOCALE,
            'template' => $this->template('complaint_confirmation')->id,
        ]), $this->updatePayload())->assertForbidden();

        $viewer = $this->userWith(['email_templates.view']);

        $this->actingAs($viewer)->put(route('cms.submission-emails.update', [
            'locale' => self::LOCALE,
            'template' => $this->template('complaint_confirmation')->id,
        ]), $this->updatePayload())->assertForbidden();
    }

    public function test_preview_renders_allowlisted_variables_safely_in_both_directions(): void
    {
        $viewer = $this->userWith(['email_templates.view']);
        $url = route('cms.email-templates.preview', ['locale' => self::LOCALE]);

        $response = $this->actingAs($viewer)->postJson($url, [
            'locale' => 'ar',
            'subject' => 'مرحباً {{ submitter_name }} {{ unknown_value }}',
            'body' => '<p>{{ submission_date }}</p><script>alert("xss")</script>{{ submission_type }}',
        ])->assertOk()->assertJsonPath('direction', 'rtl');

        $subject = (string) $response->json('subject');
        $body = (string) $response->json('body');
        $html = (string) $response->json('html');

        $this->assertStringContainsString('اسم المرسل التجريبي', $subject);
        $this->assertStringNotContainsString('unknown_value', $subject);
        $this->assertStringContainsString('شكوى', $body);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('alert("xss")', $html);

        $this->actingAs($viewer)->postJson($url, [
            'locale' => 'en',
            'subject' => 'Hello {{ submitter_name }}',
            'body' => 'Sent {{ submission_date }}',
        ])->assertOk()->assertJsonPath('direction', 'ltr');
    }

    public function test_test_email_uses_admin_defined_recipient_without_creating_submissions(): void
    {
        Mail::fake();
        $viewer = $this->userWith(['email_templates.view']);

        $this->actingAs($viewer)->postJson(route('cms.email-templates.send-test', ['locale' => self::LOCALE]), [
            'locale' => 'en',
            'recipient' => 'admin-defined@example.test',
            'subject' => 'Test {{ submitter_name }}',
            'body' => '<p>Only sample data is used.</p>',
        ])->assertOk()->assertJsonPath('recipient', 'admin-defined@example.test');

        Mail::assertSent(CmsEmailTemplateTestMail::class, function (CmsEmailTemplateTestMail $mail): bool {
            return $mail->hasTo('admin-defined@example.test')
                && str_contains($mail->subjectLine, 'Sample Sender')
                && str_contains($mail->renderedBody, 'Only sample data is used.');
        });

        $this->assertSame(0, Complaint::query()->count());
        $this->assertSame(0, ContactMessage::query()->count());
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_test_email_rejects_an_invalid_administrator_recipient(): void
    {
        $viewer = $this->userWith(['email_templates.view']);

        $this->actingAs($viewer)->postJson(route('cms.email-templates.send-test', ['locale' => self::LOCALE]), [
            'recipient' => 'not-an-email',
            'subject' => 'Subject',
            'body' => 'Body',
        ])->assertStatus(422)->assertJsonValidationErrors('recipient');
    }

    public function test_restore_default_replaces_content_but_preserves_enabled_state(): void
    {
        $editor = $this->userWith(['email_templates.view', 'email_templates.update']);
        $template = $this->template('complaint_confirmation');
        $template->update(['is_active' => false]);
        $template->translations()->updateOrCreate(['locale' => 'ar'], [
            'name' => 'Custom',
            'description' => 'Custom description',
            'subject' => 'Custom subject',
            'body' => 'Custom body',
        ]);

        $this->actingAs($editor)->post(route('cms.email-templates.restore', [
            'locale' => self::LOCALE,
            'template' => $template->id,
        ]))->assertRedirect();

        $defaults = (array) config('email.default_templates.complaint_confirmation.ar');
        $translation = $template->fresh()->translationFor(self::LOCALE);

        $this->assertSame($defaults['subject'], $translation->subject);
        $this->assertSame($defaults['body'], $translation->body);
        $this->assertFalse((bool) $template->fresh()->is_active);
    }

    public function test_protected_submission_templates_cannot_be_deleted_from_general_list(): void
    {
        $editor = $this->userWith(['email_templates.view', 'email_templates.delete']);
        $template = $this->template('contact_confirmation');

        $this->actingAs($editor)->delete(route('cms.email-templates.destroy', [
            'locale' => self::LOCALE,
            'template' => $template->id,
        ]))->assertStatus(422);

        $this->assertNotNull(EmailTemplate::query()->where('key', 'contact_confirmation')->first());
    }

    /** @return array<string, mixed> */
    private function updatePayload(): array
    {
        return [
            'is_active' => true,
            'translations' => [
                'ar' => ['name' => 'شكاوى', 'description' => 'وصف', 'subject' => 'موضوع', 'body' => 'محتوى'],
                'en' => ['name' => 'Complaints', 'description' => 'Description', 'subject' => 'Subject', 'body' => 'Body'],
            ],
        ];
    }

    private function template(string $key): EmailTemplate
    {
        return EmailTemplate::query()->where('key', $key)->firstOrFail();
    }

    private function userWith(array $permissions): User
    {
        $user = User::factory()->create([
            'email' => 'cms-submission-'.uniqid().'@example.test',
        ]);
        $role = Role::query()->create([
            'key' => 'submission-email-test-'.count($permissions).'-'.uniqid(),
            'name' => 'Submission email test role',
        ]);

        foreach ($permissions as $key) {
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $key,
                'module' => 'website',
                'is_protected' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
