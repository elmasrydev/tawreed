<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Emails the link that lets a person choose a new password. It is sent without
 * the queue: they are waiting for it.
 */
class PasswordResetNotification extends Notification
{
    use Queueable;

    public const TTL_MINUTES = 60;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('auth_ui.reset_mail_subject'))
            ->greeting(__('otp.mail_greeting', ['name' => $notifiable->name]))
            ->line(__('auth_ui.reset_mail_intro', ['role' => $notifiable->role->label()]))
            ->action(__('auth_ui.reset_button'), self::url($notifiable))
            ->line(__('auth_ui.reset_mail_expiry', ['minutes' => self::TTL_MINUTES]))
            ->line(__('auth_ui.reset_mail_ignore'));
    }

    /**
     * The signature leaves out the host, so it survives a proxy that changes
     * the scheme.
     */
    public static function url(User $user): string
    {
        return url(URL::temporarySignedRoute(
            'password.reset',
            now()->addMinutes(self::TTL_MINUTES),
            ['user' => $user->id, 'token' => self::fingerprint($user)],
            absolute: false,
        ));
    }

    /**
     * Changes with the password and email, so a link works once and dies when
     * either is changed another way.
     */
    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->email.'|'.$user->password, (string) config('app.key'));
    }
}
