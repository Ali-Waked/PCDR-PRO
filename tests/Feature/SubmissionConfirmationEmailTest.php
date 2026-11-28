<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\EmailDeliveryLog;
use App\Models\EmailTemplate;
use App\Models\WebsiteSetting;
use App\Notifications\InquiryReplyMail;
use App\Services\ComplaintService;
use App\Services\SubmissionConfirmationMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;
use ValueError;

final class SubmissionConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'en';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('email.internal_notification_recipient', null);
        Mail::fake();
        $this->withoutVite();
    }

    public function test_complaint_with_email_sends_confirmation_only_after_persistence(): void
    {
        $this->post(route('public.complaints.store', ['locale' => self::LOCALE]), $this->complaintPayload([
            'name' => 'Concerned Person',
            'contact_method' => 'email',
            'email' => 'complainant@example.test',
        ]))->assertRedirect()->assertSessionHas('flash.reference');

        $reference = (string) session('flash.reference');
        $complaint = Complaint::query()->where('reference', $reference)->firstOrFail();

        Mail::assertSent(InquiryReplyMail::class, function (InquiryReplyMail $mail) use ($complaint): bool {
            return $mail->hasTo('complainant@example.test')
                && str_contains($mail->emailSubject, 'We received your complaint')
                && str_contains($mail->renderedBody, 'Concerned Person')
                && ! str_contains($mail->renderedBody, $complaint->reference)
                && ! str_contains($mail->renderedBody, 'sufficiently detailed description');
        });

        $log = EmailDeliveryLog::query()->where('purpose', 'complaint_confirmation')->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame($reference, $log->inquiry_reference);
        $this->assertSame(hash('sha256', 'complainant@example.test'), $log->recipient_hash);
    }

    public function test_complaint_without_email_does_not_send_confirmation(): void
    {
        $this->post(route('public.complaints.store', ['locale' => self::LOCALE]), $this->complaintPayload([
            'name' => 'Phone Contact',
            'contact_method' => 'phone',
            'email' => '',
            'phone' => '+970500000000',
        ]))->assertRedirect()->assertSessionHas('flash.reference');

        $this->assertSame(1, Complaint::query()->count());
        Mail::assertNotSent(InquiryReplyMail::class);
        $this->assertSame(0, EmailDeliveryLog::query()->where('purpose', 'complaint_confirmation')->count());
    }

    public function test_complaint_and_contact_confirmations_can_be_disabled_independently(): void
    {
        $this->disableSending('email.complaint_confirmation_enabled');

        $this->post(route('public.complaints.store', ['locale' => self::LOCALE]), $this->complaintPayload([
            'name' => 'Disabled Workflow',
            'contact_method' => 'email',
            'email' => 'disabled-complaint@example.test',
        ]))->assertRedirect();

        Mail::assertNotSent(InquiryReplyMail::class, fn (InquiryReplyMail $mail): bool => $mail->hasTo('disabled-complaint@example.test'));
        $this->assertSame(0, EmailDeliveryLog::query()->where('purpose', 'complaint_confirmation')->count());

        $this->post('/en/contact', $this->contactPayload(['email' => 'enabled-contact@example.test']))->assertRedirect();

        Mail::assertSent(InquiryReplyMail::class, fn (InquiryReplyMail $mail): bool => $mail->hasTo('enabled-contact@example.test'));
        $this->assertSame(1, EmailDeliveryLog::query()->where('purpose', 'contact_confirmation')->count());
    }

    public function test_invalid_complaint_email_is_never_persisted_or_sent(): void
    {
        $this->post(route('public.complaints.store', ['locale' => self::LOCALE]), $this->complaintPayload([
            'name' => 'Invalid Email',
            'contact_method' => 'email',
            'email' => 'not-an-email',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(0, Complaint::query()->count());
        Mail::assertNothingSent();
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_failed_complaint_persistence_does_not_send_confirmation(): void
    {
        try {
            app(ComplaintService::class)->submit($this->complaintPayload([
                'category' => 'invalid_category',
                'name' => 'Failed Persist',
                'contact_method' => 'email',
                'email' => 'failed-persist@example.test',
            ]), Request::create('/', 'POST'));
            $this->fail('The complaint submission was expected to fail.');
        } catch (ValueError) {
            // The invalid enum aborts the transaction before confirmation runs.
        }

        $this->assertSame(0, Complaint::query()->count());
        Mail::assertNothingSent();
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_complaint_mail_failure_does_not_invalidate_saved_complaint(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

        $this->post(route('public.complaints.store', ['locale' => self::LOCALE]), $this->complaintPayload([
            'name' => 'Delivery Failure',
            'contact_method' => 'email',
            'email' => 'mail-failure@example.test',
        ]))->assertRedirect()->assertSessionHas('flash.reference');

        $this->assertSame(1, Complaint::query()->count());

        $log = EmailDeliveryLog::query()->where('purpose', 'complaint_confirmation')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('SMTP unavailable', (string) $log->error_code);
    }

    public function test_repeated_confirmation_for_same_reference_sends_only_one_email(): void
    {
        $complaint = Complaint::factory()->create([
            'reference' => '01JCOMPLAINTRETRY00000000001',
            'email' => 'retry-complainant@example.test',
            'complainant_name' => 'Retry Sender',
            'locale' => self::LOCALE,
        ]);
        $service = app(SubmissionConfirmationMailService::class);

        $service->send('complaint', $complaint, self::LOCALE, $complaint->email);
        $service->send('complaint', $complaint, self::LOCALE, $complaint->email);

        Mail::assertSent(InquiryReplyMail::class, 1);
        $this->assertSame(1, EmailDeliveryLog::query()->where('purpose', 'complaint_confirmation')->count());
    }

    public function test_contact_with_email_sends_confirmation_only_after_persistence(): void
    {
        $this->post('/en/contact', $this->contactPayload([
            'name' => 'Contact Sender',
            'email' => 'contact-sender@example.test',
        ]))->assertRedirect()->assertSessionHas('flash.reference');

        $reference = (string) session('flash.reference');

        Mail::assertSent(InquiryReplyMail::class, function (InquiryReplyMail $mail) use ($reference): bool {
            return $mail->hasTo('contact-sender@example.test')
                && str_contains($mail->emailSubject, 'We received your message')
                && str_contains($mail->renderedBody, 'Contact Sender')
                && ! str_contains($mail->renderedBody, $reference)
                && ! str_contains($mail->renderedBody, 'Programme question');
        });

        $log = EmailDeliveryLog::query()->where('purpose', 'contact_confirmation')->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame($reference, $log->inquiry_reference);
    }

    public function test_contact_without_email_does_not_send_confirmation(): void
    {
        $message = new ContactMessage([
            'reference' => '01JCONTACTNOEMAIL000000000001',
            'email' => null,
        ]);

        app(SubmissionConfirmationMailService::class)->send('contact', $message, self::LOCALE, null);

        Mail::assertNothingSent();
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_contact_confirmation_can_be_disabled_independently(): void
    {
        $this->disableSending('email.contact_confirmation_enabled');

        $this->post('/en/contact', $this->contactPayload(['email' => 'disabled-contact@example.test']))
            ->assertRedirect()
            ->assertSessionHas('flash.reference');

        $this->assertSame(1, ContactMessage::query()->count());
        Mail::assertNotSent(InquiryReplyMail::class, fn (InquiryReplyMail $mail): bool => $mail->hasTo('disabled-contact@example.test'));
        $this->assertSame(0, EmailDeliveryLog::query()->where('purpose', 'contact_confirmation')->count());
    }

    public function test_invalid_contact_email_is_never_persisted_or_sent(): void
    {
        $this->post('/en/contact', $this->contactPayload(['email' => 'not-an-email']))->assertSessionHasErrors('email');

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_failed_contact_persistence_does_not_send_confirmation(): void
    {
        $this->withoutExceptionHandling();
        Event::listen('eloquent.saving: App\\Models\\ContactMessage', fn () => false);

        try {
            $this->post('/en/contact', $this->contactPayload(['email' => 'failed-contact@example.test']));
            $this->fail('The contact message was expected to fail persistence.');
        } catch (RuntimeException) {
            // A failed save aborts before any confirmation is attempted.
        }

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();
        $this->assertSame(0, EmailDeliveryLog::query()->count());
    }

    public function test_contact_mail_failure_does_not_invalidate_saved_inquiry(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

        $this->post('/en/contact', $this->contactPayload(['email' => 'contact-mail-failure@example.test']))
            ->assertRedirect()
            ->assertSessionHas('flash.reference');

        $this->assertSame(1, ContactMessage::query()->count());

        $log = EmailDeliveryLog::query()->where('purpose', 'contact_confirmation')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('SMTP unavailable', (string) $log->error_code);
    }

    public function test_arabic_confirmation_renders_rtl_and_english_renders_ltr(): void
    {
        $service = app(SubmissionConfirmationMailService::class);
        $arabic = new ContactMessage([
            'reference' => '01JCONTACTAR00000000000000001',
            'name' => 'مرسل تجريبي',
            'email' => 'arabic@example.test',
            'locale' => 'ar',
        ]);
        $english = new ContactMessage([
            'reference' => '01JCONTACTEN00000000000000001',
            'name' => 'English Sender',
            'email' => 'english@example.test',
            'locale' => 'en',
        ]);

        $service->send('contact', $arabic, 'ar', $arabic->email);
        $service->send('contact', $english, 'en', $english->email);

        Mail::assertSent(InquiryReplyMail::class, function (InquiryReplyMail $mail): bool {
            return $mail->hasTo('arabic@example.test')
                && str_contains($mail->render(), 'dir="rtl"')
                && str_contains($mail->emailSubject, 'تم استلام رسالتك');
        });
        Mail::assertSent(InquiryReplyMail::class, function (InquiryReplyMail $mail): bool {
            return $mail->hasTo('english@example.test')
                && str_contains($mail->render(), 'dir="ltr"');
        });
    }

    public function test_template_status_no_longer_controls_automatic_delivery(): void
    {
        EmailTemplate::query()->where('key', 'contact_confirmation')->firstOrFail()->update(['is_active' => false]);

        $this->post('/en/contact', $this->contactPayload(['email' => 'template-status@example.test']))
            ->assertRedirect();

        Mail::assertSent(InquiryReplyMail::class, fn (InquiryReplyMail $mail): bool => $mail->hasTo('template-status@example.test'));
    }

    private function disableSending(string $key): void
    {
        WebsiteSetting::query()->where('key', $key)->update(['value' => '0']);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function complaintPayload(array $overrides = []): array
    {
        return array_merge([
            'category' => 'service_delivery',
            'subject' => 'Concern about service delivery',
            'body' => 'This is a sufficiently detailed description of the concern.',
            'related_project' => '',
            'location' => 'Gaza',
            'is_anonymous' => false,
            'name' => '',
            'contact_method' => '',
            'email' => '',
            'phone' => '',
            'locale' => self::LOCALE,
            'attachments' => [],
            'honeypot' => '',
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function contactPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Contact Sender',
            'email' => 'contact@example.test',
            'subject' => 'Programme question',
            'message' => 'I would like to know more about your programmes.',
            'locale' => self::LOCALE,
        ], $overrides);
    }
}
