<?php

namespace App\Filament\Pages\Auth;

use App\Services\AdminLoginThrottle;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Validation\ValidationException;

/**
 * The admin sign-in form, which also locks an account after repeated wrong
 * passwords or two-factor codes.
 */
class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $throttle = app(AdminLoginThrottle::class);
        $email = is_string($this->data['email'] ?? null) ? $this->data['email'] : '';

        // The answer is the same for an email that has no account.
        if ($throttle->isLocked($email)) {
            $this->getRateLimitedNotification(new TooManyRequestsException(
                static::class, 'authenticate', request()->ip(), $throttle->secondsLeft($email),
            ))?->send();

            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            if ($email !== '' && filled($this->data['password'] ?? null)) {
                $throttle->recordFailure($email);
            }

            throw $exception;
        }

        if ($response !== null) {
            $throttle->clear($email);
        }

        return $response;
    }
}
