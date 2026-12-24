<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Every in-app notification the platform sends, with an email copy for people
 * who want one. The text lives in the `notifications` language file under
 * `events` and is translated when shown, so it follows the reader's language.
 * A param written as `trans:some.key` is translated too.
 */
class PlatformNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, string|int|float|null>  $params
     */
    public function __construct(
        public NotificationType $type,
        public string $event,
        public array $params,
        public string $url,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return $this->shouldEmail($notifiable) ? ['database', 'mail'] : ['database'];
    }

    /**
     * The in-app copy is written straight away; only the email waits for a
     * queue worker.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        if ($notifiable->isAdmin()) {
            return $this->toFilament($notifiable);
        }

        return [
            'type' => $this->type->value,
            'event' => $this->event,
            'params' => $this->params,
            'url' => $this->url,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $locale = $notifiable->locale;

        return (new MailMessage)
            ->subject(self::text($this->event, 'title', $this->params, $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(self::text($this->event, 'body', $this->params, $locale))
            ->action(__('notifications.open', [], $locale), $this->url)
            ->line(__('notifications.mail_footer', [], $locale));
    }

    /**
     * @param  array<string, string|int|float|null>  $params
     */
    public static function text(string $event, string $part, array $params, ?string $locale = null): string
    {
        $params = array_map(
            fn (string|int|float|null $value): string => Str::startsWith((string) $value, 'trans:')
                ? __(Str::after((string) $value, 'trans:'), [], $locale)
                : (string) $value,
            $params,
        );

        return __("notifications.events.{$event}.{$part}", $params, $locale);
    }

    /**
     * Admins read theirs in the panel's own notification tray.
     *
     * @return array<string, mixed>
     */
    private function toFilament(User $admin): array
    {
        return FilamentNotification::make()
            ->title(self::text($this->event, 'title', $this->params, $admin->locale))
            ->body(e(self::text($this->event, 'body', $this->params, $admin->locale)))
            ->actions([
                Action::make('open')
                    ->label(__('notifications.open', [], $admin->locale))
                    ->url($this->url)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    /**
     * The shared admin inbox already gets its own detailed email for each new
     * request, so it is not sent a second one.
     */
    private function shouldEmail(User $notifiable): bool
    {
        $isDuplicate = $this->type === NotificationType::AdminRfq && $notifiable->email === config('mail.admin_address');

        return $notifiable->hasVerifiedEmail() && $notifiable->wantsEmailFor($this->type) && ! $isDuplicate;
    }
}
