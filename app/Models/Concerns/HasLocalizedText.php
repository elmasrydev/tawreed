<?php

namespace App\Models\Concerns;

/**
 * For content stored in `*_ar` and `*_en` columns where an admin may fill in
 * only one language.
 */
trait HasLocalizedText
{
    /**
     * The value in the current language, falling back to the other one.
     */
    public function localized(string $column): ?string
    {
        $locale = app()->isLocale('ar') ? 'ar' : 'en';
        $fallback = $locale === 'ar' ? 'en' : 'ar';

        return $this->{"{$column}_{$locale}"} ?: $this->{"{$column}_{$fallback}"};
    }
}
