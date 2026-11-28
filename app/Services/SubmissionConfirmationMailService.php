<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailDeliveryLog;
use App\Models\EmailTemplate;
use App\Notifications\InquiryReplyMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends public submission confirmations through the existing database-backed
 * template system and the shared institutional mailable.
 *
 * Delivery is deliberately synchronous because the installed queue default is
 * `database` with no worker provisioned. Failures are logged and swallowed so
 * an already-saved complaint or contact message is never invalidated. The
 * unique idempotency key prevents a retry from producing a second email.
 */
final class SubmissionConfirmationMailService
{
    /** @var array<string, array{template: string, setting: string, purpose: string, type: string, label: string}> */
    private const WORKFLOWS = [
        'complaint' => [
            'template' => 'complaint_confirmation',
            'setting' => 'email.complaint_confirmation_enabled',
            'purpose' => 'complaint_confirmation',
            'type' => 'complaint',
            'label' => 'submission_emails.type_complaint',
        ],
        'contact' => [
            'template' => 'contact_confirmation',
            'setting' => 'email.contact_confirmation_enabled',
            'purpose' => 'contact_confirmation',
            'type' => 'contact',
            'label' => 'submission_emails.type_contact',
        ],
    ];

    public function __construct(
        private EmailTemplateContentResolver $content,
        private SiteSettings $settings,
    ) {}

    public function send(string $workflow, object $submission, string $locale, ?string $recipient): ?EmailDeliveryLog
    {
        $definition = self::WORKFLOWS[$workflow] ?? null;

        if ($definition === null) {
            return null;
        }

        $email = $this->normalizeEmail($recipient);
        $reference = $this->string($submission, 'reference');

        if ($email === null || $reference === '') {
            return null;
        }

        if (! $this->settings->enabled($definition['setting'])) {
            return null;
        }

        // The template row still supplies the content; its management-level
        // is_active flag no longer doubles as the automatic sending switch.
        $template = EmailTemplate::query()
            ->where('key', $definition['template'])
            ->first();

        if ($template === null) {
            return null;
        }

        $locale = $this->normalizeLocale($locale);
        $idempotencyKey = hash('sha256', $definition['purpose'].':'.$reference);

        if (EmailDeliveryLog::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            return null;
        }

        $variables = $this->variables($definition, $submission, $locale);

        try {
            $subject = $this->safeSubject(
                $this->content->field($template, $definition['template'], 'subject', $locale, $variables),
            );
            $body = $this->content->field($template, $definition['template'], 'body', $locale, $variables);

            if ($subject === '' || $body === '') {
                return null;
            }

            $log = EmailDeliveryLog::create([
                'idempotency_key' => $idempotencyKey,
                'purpose' => $definition['purpose'],
                'template_key' => $definition['template'],
                'inquiry_type' => $definition['type'],
                'inquiry_id' => $submission instanceof Model ? $submission->getKey() : null,
                'inquiry_reference' => mb_strcut($reference, 0, 64),
                'recipient_hash' => hash('sha256', mb_strtolower($email)),
                'locale' => $locale,
                'status' => 'pending',
                'provider' => (string) config('mail.default', 'log'),
                'attempts' => 1,
                'queued_at' => now(),
            ]);

            try {
                Mail::to($email)->send(new InquiryReplyMail($subject, $body, $locale, null));
                $this->markSent($log);
            } catch (Throwable $exception) {
                $this->markFailed($log, $exception->getMessage());
                report($exception);
            }

            return $log->fresh();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /** @return array<string, string> */
    private function variables(array $definition, object $submission, string $locale): array
    {
        $name = $this->string($submission, 'complainant_name') ?: $this->string($submission, 'name');

        return [
            'submitter_name' => $name !== '' ? $name : (string) __('submission_emails.submitter_fallback', [], $locale),
            'submission_date' => now()->locale($locale)->translatedFormat('j F Y'),
            'organization_name' => $this->organizationName($locale),
            'submission_type' => (string) __($definition['label'], [], $locale),
        ];
    }

    private function organizationName(string $locale): string
    {
        $value = $this->settings->value('organization.name', null, $locale);

        return is_string($value) && $value !== ''
            ? $value
            : (string) config('website.name.'.$locale, config('app.name'));
    }

    private function normalizeEmail(?string $email): ?string
    {
        if (! is_string($email)) {
            return null;
        }

        $email = trim(str_replace(["\r", "\n"], '', $email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) === false ? null : $email;
    }

    private function normalizeLocale(string $locale): string
    {
        $locale = strtolower(trim($locale));

        return in_array($locale, (array) config('website.locales', ['ar', 'en']), true)
            ? $locale
            : (string) config('website.default_locale', 'ar');
    }

    private function safeSubject(string $subject): string
    {
        $subject = strip_tags($subject);
        $subject = preg_replace('/[\r\n]+/u', ' ', $subject) ?? $subject;
        $subject = trim(preg_replace('/\s+/u', ' ', $subject) ?? $subject);

        return mb_strcut($subject, 0, 255);
    }

    private function string(object $source, string $key): string
    {
        $value = $source->{$key} ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function markSent(EmailDeliveryLog $log): void
    {
        $log->forceFill([
            'status' => 'sent',
            'sent_at' => now(),
            'failed_at' => null,
            'error_code' => null,
        ])->save();
    }

    private function markFailed(EmailDeliveryLog $log, string $message): void
    {
        $log->forceFill([
            'status' => 'failed',
            'failed_at' => now(),
            'error_code' => mb_strcut($message, 0, 1000),
        ])->save();
    }
}
