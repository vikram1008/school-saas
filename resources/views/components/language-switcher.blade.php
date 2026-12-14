@props([
    'variant' => 'navbar', // navbar | pill | public-nav
])

@php
    use App\Support\LocaleManager;

    $locales = LocaleManager::supported();
    $currentLocale = LocaleManager::current();
    $currentMeta = LocaleManager::meta($currentLocale);
    $cookieName = LocaleManager::COOKIE_NAME;
@endphp

@if ($variant === 'navbar')
    <li {{ $attributes->merge(['class' => 'nav-item navbar-dropdown dropdown me-1']) }} data-language-switcher data-current-locale="{{ $currentLocale }}">
        <a class="nav-link dropdown-toggle hide-arrow d-inline-flex align-items-center gap-1 px-2"
           href="javascript:void(0);"
           data-bs-toggle="dropdown"
           aria-expanded="false"
           aria-label="Select language"
           title="Language: {{ $currentMeta['label'] }}">
            <i class="icon-base ti tabler-language icon-lg"></i>
            <span class="badge bg-label-primary rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">
                {{ $currentMeta['short'] }}
            </span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end" style="min-width: 195px;">
            <li class="px-3 py-2 border-bottom">
                <span class="text-uppercase text-muted fw-semibold" style="font-size: 11px; letter-spacing: .4px;">
                    Language / भाषा
                </span>
            </li>
            @foreach ($locales as $code => $item)
                @php $isActive = $code === $currentLocale; @endphp
                <li>
                    <button type="button"
                            class="dropdown-item d-flex align-items-center justify-content-between py-2 {{ $isActive ? 'active' : '' }}"
                            data-locale-choice="{{ $code }}"
                            aria-pressed="{{ $isActive ? 'true' : 'false' }}">
                        <span>
                            <span class="fw-medium d-block">{{ $item['label'] }}</span>
                            @if ($item['sublabel'])
                                <small class="{{ $isActive ? 'text-white-50' : 'text-muted' }}" style="font-size: 11px;">
                                    {{ $item['sublabel'] }}
                                </small>
                            @endif
                        </span>
                        @if ($isActive)
                            <i class="icon-base ti tabler-check icon-sm ms-2"></i>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </li>
@elseif ($variant === 'public-nav')
    <li {{ $attributes->merge(['class' => 'nav-item dropdown ms-lg-2']) }} data-language-switcher data-current-locale="{{ $currentLocale }}">
        <a class="nav-link dropdown-toggle d-inline-flex align-items-center gap-1"
           href="javascript:void(0);"
           data-bs-toggle="dropdown"
           aria-expanded="false"
           aria-label="Select language">
            <i class="icon-base ti tabler-language" style="font-size: 15px;"></i>
            <span>{{ $currentMeta['short'] }}</span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 190px;">
            @foreach ($locales as $code => $item)
                @php $isActive = $code === $currentLocale; @endphp
                <li>
                    <button type="button"
                            class="dropdown-item d-flex align-items-center justify-content-between py-2 {{ $isActive ? 'active' : '' }}"
                            data-locale-choice="{{ $code }}"
                            aria-pressed="{{ $isActive ? 'true' : 'false' }}">
                        <span>
                            <span class="fw-medium d-block">{{ $item['label'] }}</span>
                            @if ($item['sublabel'])
                                <small class="{{ $isActive ? 'text-white-50' : 'text-muted' }}" style="font-size: 11px;">
                                    {{ $item['sublabel'] }}
                                </small>
                            @endif
                        </span>
                        @if ($isActive)
                            <i class="icon-base ti tabler-check icon-sm ms-2"></i>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </li>
@else
    <div {{ $attributes->merge(['class' => 'dropdown d-inline-block']) }} data-language-switcher data-current-locale="{{ $currentLocale }}">
        <button type="button"
                class="btn btn-sm btn-outline-secondary rounded-pill dropdown-toggle d-inline-flex align-items-center gap-1 px-3"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Select language">
            <i class="icon-base ti tabler-language" style="font-size: 1rem;"></i>
            <span>{{ $currentMeta['label'] }}</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 195px;">
            <li class="px-3 py-2 border-bottom">
                <span class="text-uppercase text-muted fw-semibold" style="font-size: 11px; letter-spacing: .4px;">
                    Language / भाषा
                </span>
            </li>
            @foreach ($locales as $code => $item)
                @php $isActive = $code === $currentLocale; @endphp
                <li>
                    <button type="button"
                            class="dropdown-item d-flex align-items-center justify-content-between py-2 {{ $isActive ? 'active' : '' }}"
                            data-locale-choice="{{ $code }}"
                            aria-pressed="{{ $isActive ? 'true' : 'false' }}">
                        <span>
                            <span class="fw-medium d-block">{{ $item['label'] }}</span>
                            @if ($item['sublabel'])
                                <small class="{{ $isActive ? 'text-white-50' : 'text-muted' }}" style="font-size: 11px;">
                                    {{ $item['sublabel'] }}
                                </small>
                            @endif
                        </span>
                        @if ($isActive)
                            <i class="icon-base ti tabler-check icon-sm ms-2"></i>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
@endif

@once
    <script>
        (function () {
            if (window.__appLangSwitcherBound) {
                return;
            }
            window.__appLangSwitcherBound = true;

            document.addEventListener('click', function (event) {
                var option = event.target.closest('[data-locale-choice]');
                if (!option) {
                    return;
                }

                var nextLocale = option.getAttribute('data-locale-choice');
                var switcher = option.closest('[data-language-switcher]');
                var currentLocale = switcher ? switcher.getAttribute('data-current-locale') : null;

                if (!nextLocale || nextLocale === currentLocale) {
                    return;
                }

                var cookieParts = [
                    '{{ $cookieName }}=' + encodeURIComponent(nextLocale),
                    'path=/',
                    'max-age=31536000',
                    'SameSite=Lax'
                ];

                if (window.location.protocol === 'https:') {
                    cookieParts.push('Secure');
                }

                document.cookie = cookieParts.join('; ');
                window.location.reload();
            });
        })();
    </script>
@endonce
