<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AdminLoginThrottle;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * Members sign in with either their email or their phone number.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = $this->matchingAccount();

        if ($user === null) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());

        // Only someone who knows the password learns the account is suspended.
        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['login' => __('auth.suspended')]);
        }

        // This form has no second step, so it must not let such an admin past it.
        if ($user->isAdmin() && $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages(['login' => __('auth.admin_two_factor')]);
        }

        Auth::login($user, $this->boolean('remember'));
    }

    /**
     * A buyer and a supplier account may share an email or phone, each with
     * its own password, so the password decides which account signs in. Wrong
     * guesses count against an admin account here as in the panel, and a
     * locked one is treated as no match at all.
     */
    protected function matchingAccount(): ?User
    {
        $login = $this->string('login')->toString();
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $password = $this->string('password')->toString();

        $throttle = app(AdminLoginThrottle::class);

        $accounts = User::query()
            ->where($field, $field === 'phone' ? PhoneNumber::normalize($login) : $login)
            ->orderBy('id')
            ->get()
            ->reject(fn (User $user): bool => $user->isAdmin() && $throttle->isLocked($user->email));

        $match = $accounts->first(fn (User $user): bool => Hash::check($password, $user->password));

        if ($match === null) {
            $accounts
                ->filter(fn (User $user): bool => $user->isAdmin())
                ->each(fn (User $admin) => $throttle->recordFailure($admin->email));
        }

        return $match;
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($this->throttleKey()),
            ]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')->toString()).'|'.$this->ip());
    }
}
