<?php

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Emails a reset link to every account that signs in with the given email or
 * phone. A buyer and a supplier account may share both, so each gets its own
 * link.
 */
class SendPasswordResetLinks
{
    public const SECONDS_BETWEEN_LINKS = 60;

    public function handle(string $login): void
    {
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;

        User::query()
            ->where($isEmail ? 'email' : 'phone', $isEmail ? $login : PhoneNumber::normalize($login))
            ->where('status', '!=', UserStatus::Suspended)
            ->get()
            ->each($this->send(...));
    }

    /**
     * An outage must not stop the other account's email, nor block a retry.
     */
    private function send(User $user): void
    {
        $key = "password-reset:{$user->id}";

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return;
        }

        try {
            $user->notify((new PasswordResetNotification)->locale($user->locale));
            RateLimiter::hit($key, self::SECONDS_BETWEEN_LINKS);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
