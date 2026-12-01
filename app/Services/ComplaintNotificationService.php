<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintContactMethod;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintIntakeNotification;
use App\Notifications\ComplaintStatusChangedNotification;
use App\Notifications\ComplaintSubmittedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Routes complaint notifications without placing private complaint content in
 * notification payloads. Email delivery is opt-in and never gates submission.
 */
final class ComplaintNotificationService
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly NotificationDispatcher $dispatcher,
        private readonly SiteSettings $siteSettings,
    ) {}

    public function submitted(Complaint $complaint): void
    {
        $this->dispatcher->complaintSubmitted($complaint->id, $this->requiresAttention($complaint));

        $recipients = $this->staffRecipients();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ComplaintSubmittedNotification(
                $complaint->reference,
                $complaint->id,
                $this->category($complaint),
            ));
        }

        $this->notifyConfiguredInbox($complaint);
    }

    public function statusChanged(Complaint $complaint, string $previousStatus, ?User $actor = null): void
    {
        $currentStatus = $complaint->status instanceof ComplaintStatus
            ? $complaint->status->value
            : (string) $complaint->status;
        $this->dispatcher->complaintStatusChanged(
            $complaint->id,
            $complaint->assigned_to !== null ? (int) $complaint->assigned_to : null,
            $actor?->id,
            $previousStatus.'-'.$currentStatus,
        );

        if (! (bool) config('complaints.notifications.status_email_enabled', false)) {
            return;
        }

        if ($complaint->isAnonymous() || ! $complaint->preferred_contact_method instanceof ComplaintContactMethod
            || $complaint->preferred_contact_method !== ComplaintContactMethod::Email) {
            return;
        }

        $email = (string) $complaint->email;
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $locale = in_array($complaint->preferred_locale, (array) config('website.locales', ['ar', 'en']), true)
            ? (string) $complaint->preferred_locale
            : (string) $complaint->locale;

        $notification = new ComplaintStatusChangedNotification(
            $complaint->reference,
            $complaint->status instanceof ComplaintStatus ? $complaint->status->value : (string) $complaint->status,
            $previousStatus,
            $locale,
        );

        Notification::route('mail', $email)->notify($notification->locale($locale));
    }

    private function requiresAttention(Complaint $complaint): bool
    {
        $priority = $complaint->priority;

        return $priority instanceof ComplaintPriority
            && in_array($priority, [ComplaintPriority::High, ComplaintPriority::Urgent], true);
    }

    /** @return Collection<int, User> */
    private function staffRecipients(): Collection
    {
        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->get()
            ->filter(fn (User $user): bool => $this->rbac->has($user, 'complaints.view_all'))
            ->values();
    }

    private function category(Complaint $complaint): string
    {
        return $complaint->category instanceof ComplaintCategory
            ? $complaint->category->value
            : (string) $complaint->category;
    }

    private function notifyConfiguredInbox(Complaint $complaint): void
    {
        $recipient = $this->configuredInbox();

        if ($recipient === null) {
            Log::warning('complaint.intake_mail_skipped', [
                'complaint_id' => $complaint->id,
                'reason' => 'missing_recipient',
            ]);

            return;
        }

        try {
            Notification::route('mail', $recipient)->notify(
                (new ComplaintIntakeNotification(
                    $complaint->reference,
                    $this->category($complaint),
                    $this->locale($complaint),
                ))->locale($this->locale($complaint)),
            );
        } catch (Throwable $exception) {
            Log::warning('complaint.intake_mail_failed', [
                'complaint_id' => $complaint->id,
                'error_code' => class_basename($exception),
            ]);
        }
    }

    private function configuredInbox(): ?string
    {
        $recipient = $this->siteSettings->value('contact.complaints_email')
            ?: config('email.internal_notification_recipient');

        if (! is_string($recipient) || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $recipient;
    }

    private function locale(Complaint $complaint): string
    {
        $locales = (array) config('website.locales', ['ar', 'en']);
        $preferred = $complaint->preferred_locale;

        if (is_string($preferred) && in_array($preferred, $locales, true)) {
            return $preferred;
        }

        $locale = (string) $complaint->locale;

        return in_array($locale, $locales, true)
            ? $locale
            : (string) config('website.default_locale', 'ar');
    }
}
