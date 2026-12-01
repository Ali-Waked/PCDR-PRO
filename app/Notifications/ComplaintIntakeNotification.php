<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Services\EmailMessagePresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Staff intake notice for a new complaint. It carries only the reference and
 * category; the narrative, complainant details and attachments stay in the
 * restricted CMS record.
 */
final class ComplaintIntakeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $reference,
        public readonly string $category,
        public readonly string $mailLocale,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $presenter = app(EmailMessagePresenter::class);
        $locale = $presenter->normalizeLocale($this->mailLocale);
        $category = __('website.complaints.categories.'.$this->category, [], $locale);

        $message = (new MailMessage)
            ->subject((string) __('email.complaints.intake_subject', ['reference' => $this->reference], $locale))
            ->line((string) __('email.complaints.intake_intro', [], $locale))
            ->line((string) __('email.complaints.intake_category', [
                'category' => is_string($category) ? $category : $this->category,
            ], $locale))
            ->line((string) __('email.complaints.intake_outro', [], $locale));

        return $presenter->institutionalMailMessage($message, $locale);
    }
}
