<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Rejects a long admin password that is still easy to guess: one made of
 * well-known words, runs or repeats, or of the admin's own name or email.
 * Use rules() to get it with the length and leaked-password checks.
 */
class StrongAdminPassword implements ValidationRule
{
    public const MIN_LENGTH = 15;

    /**
     * bcrypt ignores everything after this many bytes, so a longer password
     * would be weaker than it looks.
     */
    public const MAX_BYTES = 72;

    /**
     * Characters that must be left once the guessable parts are taken out.
     */
    private const MIN_UNGUESSABLE = 6;

    /**
     * @var list<string>
     */
    private const COMMON_PARTS = [
        'administrator', 'tawreedhub', 'password', 'passw0rd', 'p@ssw0rd', 'p@ssword', 'qwertyuiop', 'asdfghjkl', 'iloveyou',
        'tawreed', 'welcome', 'letmein', 'changeme', 'superman', 'football', 'sunshine', 'princess', 'zxcvbnm', 'qwerty',
        'monkey', 'dragon', 'secret', 'master', 'admin', 'login', 'hello', 'egypt', 'cairo', '1q2w3e4r5t', '1q2w3e4r', '1qaz2wsx', 'abc123',
        'توريد', 'كلمة', 'المرور', 'مصر',
    ];

    private const SEQUENCES = ['01234567890', '09876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba'];

    public function __construct(private ?string $email = null, private ?string $name = null) {}

    /**
     * Everything a new admin password must pass.
     *
     * @return list<mixed>
     */
    public static function rules(?string $email, ?string $name): array
    {
        return [Password::min(self::MIN_LENGTH)->uncompromised(), new self($email, $name)];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (strlen($value) > self::MAX_BYTES) {
            $fail('auth.admin_password_too_long')->translate();

            return;
        }

        if ($this->isGuessable($value)) {
            $fail('auth.admin_password_common')->translate();
        }
    }

    private function isGuessable(string $password): bool
    {
        $rest = str_replace([...$this->personalParts(), ...self::COMMON_PARTS], ' ', Str::lower($password));
        $rest = $this->withoutSequences($rest);
        // The same character, or the same group of characters, again and again.
        $rest = preg_replace('/(.+?)\1+/u', '$1', $rest) ?? $rest;
        $rest = preg_replace('/[^\p{L}\p{N}]+/u', '', $rest) ?? $rest;

        return mb_strlen($rest) < self::MIN_UNGUESSABLE;
    }

    /**
     * @return list<string>
     */
    private function personalParts(): array
    {
        return collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower($this->name.' '.Str::before((string) $this->email, '@'))) ?: [])
            ->filter(fn (string $part): bool => mb_strlen($part) >= 4)
            ->sortByDesc(fn (string $part): int => mb_strlen($part))
            ->values()
            ->all();
    }

    /**
     * Drops runs of four or more such as "1234" or "dcba".
     */
    private function withoutSequences(string $value): string
    {
        foreach (self::SEQUENCES as $sequence) {
            for ($length = strlen($sequence); $length >= 4; $length--) {
                for ($start = 0; $start + $length <= strlen($sequence); $start++) {
                    $value = str_replace(substr($sequence, $start, $length), ' ', $value);
                }
            }
        }

        return $value;
    }
}
