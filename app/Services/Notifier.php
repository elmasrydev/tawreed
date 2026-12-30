<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Sends platform notifications. A failure to notify is reported but never
 * undoes or blocks the action that caused it.
 */
class Notifier
{
    /**
     * @param  User|iterable<User>|null  $users
     * @param  array<string, string|int|float|null>  $params
     */
    public function send(User|iterable|null $users, NotificationType $type, string $event, array $params, string $url): void
    {
        if ($users === null) {
            return;
        }

        rescue(fn () => Notification::send($users, new PlatformNotification($type, $event, $params, $url)));
    }

    /**
     * Tells the active admins who may work in the section the news is about.
     *
     * @param  array<string, string|int|float|null>  $params
     */
    public function sendToAdmins(NotificationType $type, string $event, array $params, string $url): void
    {
        $permission = $type->adminPermission();

        $admins = User::query()
            ->role(UserRole::Admin)
            ->active()
            ->with('adminRole')
            ->get()
            ->filter(fn (User $admin): bool => $permission === null || $admin->hasAdminPermission($permission));

        $this->send($admins, $type, $event, $params, $url);
    }
}
