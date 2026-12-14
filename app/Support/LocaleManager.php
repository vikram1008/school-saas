<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

class LocaleManager
{
    public const COOKIE_NAME = 'app_locale';

    public const DEFAULT_LOCALE = 'en';

    /**
     * Supported UI locales mapped to display metadata.
     *
     * @return array<string, array{code: string, html_lang: string, short: string, label: string, sublabel: string|null}>
     */
    public static function supported(): array
    {
        return [
            'en' => [
                'code' => 'en',
                'html_lang' => 'en',
                'short' => 'EN',
                'label' => 'English',
                'sublabel' => null,
            ],
            'hi' => [
                'code' => 'hi',
                'html_lang' => 'hi',
                'short' => 'हि',
                'label' => 'हिन्दी',
                'sublabel' => 'Hindi',
            ],
            'hinglish' => [
                'code' => 'hinglish',
                'html_lang' => 'hi-Latn',
                'short' => 'Hi-En',
                'label' => 'Hinglish',
                'sublabel' => 'Hindi in English',
            ],
        ];
    }

    public static function isSupported(?string $locale): bool
    {
        if (! is_string($locale) || $locale === '') {
            return false;
        }

        return array_key_exists($locale, self::supported());
    }

    public static function normalize(?string $locale): string
    {
        return self::isSupported($locale) ? (string) $locale : self::DEFAULT_LOCALE;
    }

    public static function current(): string
    {
        return self::normalize(App::getLocale());
    }

    /**
     * Metadata for the active or given locale.
     *
     * @return array{code: string, html_lang: string, short: string, label: string, sublabel: string|null}
     */
    public static function meta(?string $locale = null): array
    {
        $resolved = self::normalize($locale ?? self::current());

        return self::supported()[$resolved];
    }

    public static function htmlLang(?string $locale = null): string
    {
        return self::meta($locale)['html_lang'];
    }
}
