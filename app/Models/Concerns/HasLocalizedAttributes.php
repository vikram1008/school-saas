<?php

namespace App\Models\Concerns;

use App\Support\LocaleManager;

trait HasLocalizedAttributes
{
    /**
     * Return the active locale's attribute value (using `*_hi` for Hindi/Hinglish with English fallback).
     */
    public function localized(string $attribute, string $default = '', ?string $locale = null): string
    {
        return LocaleManager::localizedValue($this, $attribute, $default, $locale);
    }
}
