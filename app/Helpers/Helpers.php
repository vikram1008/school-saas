<?php

namespace App\Helpers;

use App\Support\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class Helpers
{
    /**
     * Generate menu attributes for semi-dark mode
     *
     * @param  bool  $semiDarkEnabled  Whether semi-dark mode is enabled
     * @return array HTML attributes for the menu element
     */
    public static function getMenuAttributes($semiDarkEnabled)
    {
        $attributes = [];

        if ($semiDarkEnabled) {
            $attributes['data-bs-theme'] = 'dark';
        }

        return $attributes;
    }

    public static function appClasses()
    {

        $data = config('custom.custom');

        // default data array
        $DefaultData = [
            'myLayout' => 'vertical',
            'myTheme' => 'light',
            'mySkins' => 'default',
            'hasSemiDark' => false,
            'myRTLMode' => true,
            'hasCustomizer' => true,
            'showDropdownOnHover' => true,
            'displayCustomizer' => true,
            'contentLayout' => 'compact',
            'headerType' => 'fixed',
            'navbarType' => 'sticky',
            'menuFixed' => true,
            'menuCollapsed' => false,
            'footerFixed' => false,
            'customizerControls' => [
                'color',
                'theme',
                'skins',
                'semiDark',
                'layoutCollapsed',
                'layoutNavbarOptions',
                'headerType',
                'contentLayout',
                'rtl',
            ],
            //   'defaultLanguage'=>'en',
        ];

        // if any key missing of array from custom.php file it will be merge and set a default value from dataDefault array and store in data variable
        $data = array_merge($DefaultData, $data);

        // All options available in the template
        $allOptions = [
            'myLayout' => ['vertical', 'horizontal', 'blank', 'front'],
            'menuCollapsed' => [true, false],
            'hasCustomizer' => [true, false],
            'showDropdownOnHover' => [true, false],
            'displayCustomizer' => [true, false],
            'contentLayout' => ['compact', 'wide'],
            'headerType' => ['fixed', 'static'],
            'navbarType' => ['sticky', 'static', 'hidden'],
            'myTheme' => ['light', 'dark', 'system'],
            'mySkins' => ['default', 'bordered', 'raspberry'],
            'hasSemiDark' => [true, false],
            'myRTLMode' => [true, false],
            'menuFixed' => [true, false],
            'footerFixed' => [true, false],
            'customizerControls' => [],
            // 'defaultLanguage'=>array('en'=>'en','fr'=>'fr','de'=>'de','ar'=>'ar'),
        ];

        // if myLayout value empty or not match with default options in custom.php config file then set a default value
        foreach ($allOptions as $key => $value) {
            if (array_key_exists($key, $DefaultData)) {
                if (gettype($DefaultData[$key]) === gettype($data[$key])) {
                    // data key should be string
                    if (is_string($data[$key])) {
                        // data key should not be empty
                        if (isset($data[$key]) && $data[$key] !== null) {
                            // data key should not be exist inside allOptions array's sub array
                            if (! array_key_exists($data[$key], $value)) {
                                // ensure that passed value should be match with any of allOptions array value
                                $result = array_search($data[$key], $value, 'strict');
                                if (empty($result) && $result !== 0) {
                                    $data[$key] = $DefaultData[$key];
                                }
                            }
                        } else {
                            // if data key not set or
                            $data[$key] = $DefaultData[$key];
                        }
                    }
                } else {
                    $data[$key] = $DefaultData[$key];
                }
            }
        }
        $themeVal = $data['myTheme'] == 'dark' ? 'dark' : 'light';
        $themeUpdatedVal = $data['myTheme'] == 'dark' ? 'dark' : $data['myTheme'];

        // Determine if the layout is admin or front based on template name
        $layoutName = $data['myLayout'];
        $isAdmin = ! Str::contains($layoutName, 'front');

        $modeCookieName = $isAdmin ? 'admin-mode' : 'front-mode';
        $colorPrefCookieName = $isAdmin ? 'admin-colorPref' : 'front-colorPref';
        $primaryColorCookieName = $isAdmin ? 'admin-primaryColor' : 'front-primaryColor';

        // Get primary color from custom.php if explicitly set
        $primaryColor = null;
        if (array_key_exists('primaryColor', $data)) {
            $primaryColor = $data['primaryColor'];
        }

        // Check for primary color in cookie
        if (isset($_COOKIE[$primaryColorCookieName])) {
            $primaryColor = $_COOKIE[$primaryColorCookieName];
        }

        // Determine style based on cookies, only if not 'blank-layout'
        if ($layoutName !== 'blank') {
            if (isset($_COOKIE[$modeCookieName])) {
                $themeVal = $_COOKIE[$modeCookieName];
                if ($themeVal === 'system') {
                    $themeVal = isset($_COOKIE[$colorPrefCookieName]) ? $_COOKIE[$colorPrefCookieName] : 'light';
                }
                $themeUpdatedVal = $_COOKIE[$modeCookieName];
            }
        }

        // Define standardized cookie names
        $skinCookieName = 'customize_skin';
        $semiDarkCookieName = 'customize_semi_dark';

        // Process skin and semi-dark settings only for admin layouts
        if ($isAdmin) {
            // Get skin from cookie or fall back to config
            $skinFromCookie = isset($_COOKIE[$skinCookieName]) ? $_COOKIE[$skinCookieName] : null;
            $configSkin = isset($data['mySkins']) ? $data['mySkins'] : 'default';
            $skinName = $skinFromCookie ?: $configSkin;

            // Get semi-dark setting from cookie or fall back to config
            $semiDarkFromCookie = isset($_COOKIE[$semiDarkCookieName]) ? $_COOKIE[$semiDarkCookieName] : null;
            // Ensure we have a proper boolean conversion
            $semiDarkEnabled = $semiDarkFromCookie !== null ?
              filter_var($semiDarkFromCookie, FILTER_VALIDATE_BOOLEAN) :
              (bool) $data['hasSemiDark'];
        } else {
            // For front-end layouts, use defaults
            $skinName = 'default';
            $semiDarkEnabled = false;
        }

        // Get menu Collapsed state from cookie or fall back to config
        $menuCollapsedFromCookie = isset($_COOKIE['LayoutCollapsed']) ? $_COOKIE['LayoutCollapsed'] : $data['menuCollapsed'];

        // Get content layout from cookie or fall back to config
        $contentLayoutFromCookie = isset($_COOKIE['contentLayout']) ? $_COOKIE['contentLayout'] : $data['contentLayout'];

        // Get header type from cookie or fall back to config
        $navbarTypeFromCookie = isset($_COOKIE['navbarType']) ? $_COOKIE['navbarType'] : $data['navbarType'];

        // Get Header type from cookie or fall back to config
        $headerTypeFromCookie = isset($_COOKIE['headerType']) ? $_COOKIE['headerType'] : $data['headerType'];

        $directionVal = isset($_COOKIE['direction']) ? ($_COOKIE['direction'] === 'true' ? 'rtl' : 'ltr') : $data['myRTLMode'];

        // layout classes
        $layoutClasses = [
            'layout' => $data['myLayout'],
            'skins' => $data['mySkins'],
            'skinName' => $skinName,
            'semiDark' => $semiDarkEnabled,
            'color' => $primaryColor,
            'theme' => $themeVal,
            'themeOpt' => $data['myTheme'],
            'themeOptVal' => $themeUpdatedVal,
            'rtlMode' => $data['myRTLMode'],
            'textDirection' => $directionVal,
            'menuCollapsed' => $menuCollapsedFromCookie,
            'hasCustomizer' => $data['hasCustomizer'],
            'showDropdownOnHover' => $data['showDropdownOnHover'],
            'displayCustomizer' => $data['displayCustomizer'],
            'contentLayout' => $contentLayoutFromCookie,
            'headerType' => $headerTypeFromCookie,
            'navbarType' => $navbarTypeFromCookie,
            'menuFixed' => $data['menuFixed'],
            'footerFixed' => $data['footerFixed'],
            'customizerControls' => $data['customizerControls'],
            'menuAttributes' => self::getMenuAttributes($semiDarkEnabled),
        ];

        // sidebar Collapsed
        if ($layoutClasses['menuCollapsed'] === 'true' || $layoutClasses['menuCollapsed'] === true) {
            $layoutClasses['menuCollapsed'] = 'layout-menu-collapsed';
        } else {
            $layoutClasses['menuCollapsed'] = '';
        }

        // Header Type
        if ($layoutClasses['headerType'] == 'fixed') {
            $layoutClasses['headerType'] = 'layout-menu-fixed';
        }
        // Navbar Type
        if ($layoutClasses['navbarType'] == 'sticky') {
            $layoutClasses['navbarType'] = 'layout-navbar-fixed';
        } elseif ($layoutClasses['navbarType'] == 'static') {
            $layoutClasses['navbarType'] = '';
        } else {
            $layoutClasses['navbarType'] = 'layout-navbar-hidden';
        }

        // Menu Fixed
        if ($layoutClasses['menuFixed'] == true) {
            $layoutClasses['menuFixed'] = 'layout-menu-fixed';
        }

        // Footer Fixed
        if ($layoutClasses['footerFixed'] == true) {
            $layoutClasses['footerFixed'] = 'layout-footer-fixed';
        }

        // RTL Layout/Mode
        if ($layoutClasses['rtlMode'] == true) {
            $layoutClasses['rtlMode'] = 'rtl';
            $layoutClasses['textDirection'] = isset($_COOKIE['direction']) ? ($_COOKIE['direction'] === 'true' ? 'rtl' : 'ltr') : 'rtl';
        } else {
            $layoutClasses['rtlMode'] = 'ltr';
            $layoutClasses['textDirection'] = isset($_COOKIE['direction']) && $_COOKIE['direction'] === 'true' ? 'rtl' : 'ltr';
        }

        // Show DropdownOnHover for Horizontal Menu
        if ($layoutClasses['showDropdownOnHover'] == true) {
            $layoutClasses['showDropdownOnHover'] = true;
        } else {
            $layoutClasses['showDropdownOnHover'] = false;
        }

        // To hide/show display customizer UI, not js
        if ($layoutClasses['displayCustomizer'] == true) {
            $layoutClasses['displayCustomizer'] = true;
        } else {
            $layoutClasses['displayCustomizer'] = false;
        }

        return $layoutClasses;
    }

    public static function updatePageConfig($pageConfigs)
    {
        $demo = 'custom';
        if (isset($pageConfigs)) {
            if (count($pageConfigs) > 0) {
                foreach ($pageConfigs as $config => $val) {
                    Config::set('custom.'.$demo.'.'.$config, $val);
                }
            }
        }
    }

    /**
     * Generate CSS for primary color
     *
     * @param  string  $color  Hex color code for primary color
     * @return string CSS for primary color
     */
    public static function generatePrimaryColorCSS($color, bool $force = false)
    {
        if (! $color || ! preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $color)) {
            return '';
        }

        // Check if the color actually came from a cookie or explicit configuration
        // Don't generate CSS if there's no specific need for a custom color
        $configColor = config('custom.custom.primaryColor', null);
        $isFromCookie = isset($_COOKIE['admin-primaryColor']) || isset($_COOKIE['front-primaryColor']);

        if (! $force && ! $configColor && ! $isFromCookie) {
            return '';
        }

        $r = hexdec(substr($color, 1, 2));
        $g = hexdec(substr($color, 3, 2));
        $b = hexdec(substr($color, 5, 2));

        // Calculate contrast color based on YIQ formula
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
        $contrastColor = ($yiq >= 150) ? '#000' : '#fff';

        return <<<CSS
:root, [data-bs-theme=light], [data-bs-theme=dark] {
  --bs-primary: {$color};
  --bs-primary-rgb: {$r}, {$g}, {$b};
  --bs-primary-bg-subtle: rgba({$r}, {$g}, {$b}, 0.1);
  --bs-primary-border-subtle: rgba({$r}, {$g}, {$b}, 0.3);
  --bs-primary-contrast: {$contrastColor};
}
CSS;
    }

    /**
     * Return the active tenant's currency symbol, defaulting to ₹.
     */
    public static function currencySymbol(): string
    {
        $currentTenant = function_exists('tenant') ? tenant() : null;

        return $currentTenant?->currency_symbol ?: '₹';
    }

    /**
     * Format a monetary amount using the active tenant's configured currency symbol.
     */
    public static function formatCurrency(float|int|string $amount, int $decimals = 0): string
    {
        return self::currencySymbol().number_format((float) $amount, $decimals);
    }

    /**
     * Format a date using the active tenant's configured date format and timezone.
     */
    public static function formatDate(mixed $date, ?string $format = null): string
    {
        if (blank($date)) {
            return '—';
        }

        $currentTenant = function_exists('tenant') ? tenant() : null;
        $targetFormat = $format ?: ($currentTenant?->date_format ?: 'd/m/Y');
        $timezone = $currentTenant?->timezone;

        try {
            $carbon = $date instanceof \DateTimeInterface
                ? Carbon::instance($date)
                : Carbon::parse((string) $date);

            if ($timezone && $date instanceof \DateTimeInterface && $carbon->format('H:i:s') !== '00:00:00') {
                $carbon = $carbon->copy()->setTimezone($timezone);
            }

            return $carbon->format($targetFormat);
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    /**
     * Check whether any of the given modules are enabled for the active tenant.
     */
    public static function hasModule(string ...$modules): bool
    {
        if ($modules === []) {
            return true;
        }

        $currentTenant = function_exists('tenant') ? tenant() : null;

        return ModuleRegistry::anyEnabledFor($currentTenant, ...$modules);
    }

    /**
     * Mask a phone/mobile number so only the last 4 digits remain visible.
     */
    public static function maskPhone(?string $phone): string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return '—';
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return 'XXXX';
        }

        if (strlen($digits) <= 4) {
            return str_repeat('X', strlen($digits));
        }

        $lastFour = substr($digits, -4);
        $maskedLength = max(4, strlen($digits) - 4);

        return str_repeat('X', $maskedLength).$lastFour;
    }

    /**
     * Mask an email address (or fallback Login ID) for non-privileged staff views.
     */
    public static function maskEmail(?string $email): string
    {
        $raw = trim((string) $email);
        if ($raw === '') {
            return '—';
        }

        if (! str_contains($raw, '@')) {
            return self::maskLoginId($raw);
        }

        [$local, $domain] = explode('@', $raw, 2);
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $prefix.'***@'.$domain;
    }

    /**
     * Mask a Login ID while preserving its prefix and trailing characters.
     */
    public static function maskLoginId(?string $loginId): string
    {
        $raw = trim((string) $loginId);
        if ($raw === '') {
            return '—';
        }

        if (str_contains($raw, '@')) {
            return self::maskEmail($raw);
        }

        $len = mb_strlen($raw);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $prefixLen = min(4, max(2, (int) floor($len / 3)));
        $suffixLen = min(3, max(2, $len - $prefixLen - 2));

        return mb_substr($raw, 0, $prefixLen)
            .str_repeat('*', max(2, $len - $prefixLen - $suffixLen))
            .mb_substr($raw, -$suffixLen);
    }
}
