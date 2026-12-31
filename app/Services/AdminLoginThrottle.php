<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Pauses sign-in to an admin account after repeated wrong passwords or codes,
 * wherever they come from. The per-visitor limits on the sign-in forms cannot
 * stop guesses spread over many addresses.
 */
class AdminLoginThrottle
{
    public const MAX_FAILURES = 10;

    public const LOCK_SECONDS = 900;

    public function isLocked(string $email): bool
    {
        return RateLimiter::tooManyAttempts($this->key($email), self::MAX_FAILURES);
    }

    public function secondsLeft(string $email): int
    {
        return RateLimiter::availableIn($this->key($email));
    }

    public function recordFailure(string $email): void
    {
        RateLimiter::hit($this->key($email), self::LOCK_SECONDS);
    }

    public function clear(string $email): void
    {
        RateLimiter::clear($this->key($email));
    }

    private function key(string $email): string
    {
        return 'admin-login:'.sha1(Str::lower(trim($email)));
    }
}
