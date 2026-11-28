<!DOCTYPE html>
@php
  use Illuminate\Support\Str;
  use App\Helpers\Helpers;

  $menuFixed =
      $configData['layout'] === 'vertical'
          ? $menuFixed ?? ''
          : ($configData['layout'] === 'front'
              ? ''
              : $configData['headerType']);
  $navbarType =
      $configData['layout'] === 'vertical'
          ? $configData['navbarType']
          : ($configData['layout'] === 'front'
              ? 'layout-navbar-fixed'
              : '');
  $isFront = ($isFront ?? '') == true ? 'Front' : '';
  $contentLayout = isset($container) ? ($container === 'container-xxl' ? 'layout-compact' : 'layout-wide') : '';

  // Get skin name from configData - only applies to admin layouts
  $isAdminLayout = !Str::contains($configData['layout'] ?? '', 'front');
  $skinName = $isAdminLayout ? $configData['skinName'] ?? 'default' : 'default';

  // Get semiDark value from configData - only applies to admin layouts
  $semiDarkEnabled = $isAdminLayout && filter_var($configData['semiDark'] ?? false, FILTER_VALIDATE_BOOLEAN);

  $isTenantContext = function_exists('tenancy') && tenancy()->initialized && tenant();
  $tenantModel = $isTenantContext ? tenant() : null;

  // Generate primary color CSS if color is set (or from tenant branding)
  $primaryColorCSS = '';
  if (isset($configData['color']) && $configData['color']) {
      $primaryColorCSS = Helpers::generatePrimaryColorCSS($configData['color']);
  }
  if (! $primaryColorCSS && $isTenantContext && $tenantModel?->primary_color) {
      $primaryColorCSS = Helpers::generatePrimaryColorCSS($tenantModel->primary_color, force: true);
  }

@endphp

<html lang="{{ session()->get('locale') ?? app()->getLocale() }}"
  class="{{ $navbarType ?? '' }} {{ $contentLayout ?? '' }} {{ $menuFixed ?? '' }} {{ $menuCollapsed ?? '' }} {{ $footerFixed ?? '' }} {{ $customizerHidden ?? '' }}"
  dir="{{ $configData['textDirection'] }}" data-skin="{{ $skinName }}" data-assets-path="{{ asset('/assets') . '/' }}"
  data-base-url="{{ url('/') }}" data-framework="laravel" data-template="{{ $configData['layout'] }}-menu-template"
  data-bs-theme="{{ $configData['theme'] }}" @if ($isAdminLayout && $semiDarkEnabled) data-semidark-menu="true" @endif>

<head>
  <meta charset="utf-8" />
  <meta name="viewport"
    content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

  @php
    $isTenantContext = function_exists('tenancy') && tenancy()->initialized && tenant();
    $tenantModel = $isTenantContext ? tenant() : null;
    $siteName = $tenantModel?->school_name ?: (config('variables.templateName') ?: config('app.name', 'School SaaS'));
    $siteSuffix = $tenantModel
        ? ($tenantModel->board_affiliation ?: 'School Management Portal')
        : (config('variables.templateSuffix') ?: 'Smart School Management Platform');
    $pageTitle = trim((string) $__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? "{$pageTitle} | {$siteName}" : "{$siteName} — {$siteSuffix}";
    $metaDescription = trim((string) $__env->yieldContent('meta_description'))
        ?: ($tenantModel?->tagline ?: config('variables.templateDescription', ''));
    $metaKeywords = trim((string) $__env->yieldContent('meta_keywords'))
        ?: ($tenantModel
            ? implode(', ', array_filter([$tenantModel->school_name, $tenantModel->city, $tenantModel->board_affiliation, 'school portal', 'student portal', 'school management']))
            : config('variables.templateKeyword', ''));
    $canonicalUrl = trim((string) $__env->yieldContent('canonical_url')) ?: url()->current();
    $ogTitle = trim((string) $__env->yieldContent('og_title')) ?: $fullTitle;
    $ogDescription = trim((string) $__env->yieldContent('og_description')) ?: $metaDescription;
    $ogType = config('variables.ogType', 'website');
    $ogSiteName = trim((string) $__env->yieldContent('og_site_name'))
        ?: ($tenantModel?->school_name ?: (config('variables.ogSiteName') ?: $siteName));
    $configuredOgImage = config('variables.ogImage');
    $centralOgImage = $configuredOgImage
        ? (str_starts_with($configuredOgImage, 'http') ? $configuredOgImage : asset(ltrim($configuredOgImage, '/')))
        : asset('assets/img/brand-logo.png');
    $ogImage = trim((string) $__env->yieldContent('og_image'))
        ?: ($tenantModel?->logo ? url($tenantModel->logo_url) : $centralOgImage);
    $themeColor = $tenantModel?->primary_color ?: config('variables.themeColor', '#4338CA');
  @endphp

  <title>{{ $fullTitle }}</title>
  <meta name="description" content="{{ $metaDescription }}" />
  <meta name="keywords" content="{{ $metaKeywords }}" />
  <meta name="author" content="{{ $siteName }}" />
  <meta name="theme-color" content="{{ $themeColor }}" />

  <!-- Open Graph / Social Meta -->
  <meta property="og:title" content="{{ $ogTitle }}" />
  <meta property="og:type" content="{{ $ogType }}" />
  <meta property="og:url" content="{{ $canonicalUrl }}" />
  <meta property="og:image" content="{{ $ogImage }}" />
  <meta property="og:description" content="{{ $ogDescription }}" />
  <meta property="og:site_name" content="{{ $ogSiteName }}" />

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $ogTitle }}" />
  <meta name="twitter:description" content="{{ $ogDescription }}" />
  <meta name="twitter:image" content="{{ $ogImage }}" />

  <meta name="robots" content="@yield('meta_robots', 'noindex, nofollow')" />
  <!-- laravel CRUD token -->
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <!-- Canonical SEO -->
  <link rel="canonical" href="{{ $canonicalUrl }}" />
  <!-- Favicon -->
  <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
  <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
  <link rel="apple-touch-icon" href="{{ asset('assets/img/favicon/apple-touch-icon.png') }}" />
  @stack('head')

  <!-- Include Styles -->
  <!-- $isFront is used to append the front layout styles only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/styles' . $isFront)

  @if (
      $primaryColorCSS &&
          (($isTenantContext && $tenantModel?->primary_color) ||
              config('custom.custom.primaryColor') ||
              isset($_COOKIE['admin-primaryColor']) ||
              isset($_COOKIE['front-primaryColor'])))
    <!-- Primary Color Style -->
    <style id="primary-color-style">
      {!! $primaryColorCSS !!}
    </style>
  @endif

  <!-- Include Scripts for customizer, helper, analytics, config -->
  <!-- $isFront is used to append the front layout scriptsIncludes only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/scriptsIncludes' . $isFront)
</head>

<body>
  <!-- Layout Content -->
  @yield('layoutContent')
  <!--/ Layout Content -->

  {{-- remove while creating package --}}
  {{-- remove while creating package end --}}

  <!-- Include Scripts -->
  <!-- $isFront is used to append the front layout scripts only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/scripts' . $isFront)
  @stack('scripts')
</body>

</html>
