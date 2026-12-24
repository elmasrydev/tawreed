<?php

namespace App\Rules;

use App\Support\ContactDetailDetector;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Keeps phone numbers, emails and messaging links out of public text, since
 * companies are only reached through the platform.
 */
class NoContactDetails implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (self::isFoundIn((string) $value)) {
            $fail(__('marketplace.no_contact_details'));
        }
    }

    /**
     * Arabic-Indic digits are read as Western ones first.
     */
    public static function isFoundIn(?string $text): bool
    {
        $text = str_replace(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], range(0, 9), (string) $text);

        return app(ContactDetailDetector::class)->offendingFields(['text' => $text]) !== [];
    }
}
