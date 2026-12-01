<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Services\EmailMessagePresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sends a single-use, expiring password setup link without exposing a password. */
final class UserInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $presenter = app(EmailMessagePresenter::class);
        $locale = $presenter->normalizeLocale($notifiable->locale ?? null);
        $email = method_exists($notifiable, 'getEmailForPasswordReset')
            ? $notifiable->getEmailForPasswordReset()
            : (string) ($notifiable->email ?? '');
        $url = url(route('password.reset', [
            'locale' => $locale,
            'token' => $this->token,
            'email' => $email,
        ], false));
        $expire = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60,
        );

        $message = (new MailMessage)
            ->subject((string) __('email.auth.invitation_subject', [], $locale))
            ->line((string) __('email.auth.invitation_intro', [], $locale))
            ->action((string) __('email.auth.invitation_action', [], $locale), $url)
            ->line((string) __('email.auth.invitation_expiry', ['count' => $expire], $locale))
            ->line((string) __('email.auth.invitation_outro', [], $locale));

        return $presenter->institutionalMailMessage($message, $locale);
    }
}
