@php
    $banners = collect($portalBanners ?? []);
    $emergencyBanners = $banners->where('is_emergency', true)->values();
    $regularBanners = $banners->where('is_emergency', false)->values();
    $portalKeySlug = $portalKey ?? 'default';
    $userScopeId = auth('tenant')->id() ?? 'guest';
    $carouselId = 'portalBannersCarousel_' . $portalKeySlug;
    $storageKey = 'portal_dismissed_banners_v1_' . $portalKeySlug . '_' . $userScopeId;
@endphp

@if($banners->isNotEmpty())
@once
<style>
    .portal-banners-wrapper {
        width: 100%;
    }

    .portal-banner-slide-card {
        min-height: 148px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-radius: 1rem;
    }

    @media (min-width: 768px) {
        .portal-banner-carousel .portal-banner-slide-card {
            height: 162px;
        }
    }

    .portal-banner-msg-clamp {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.45;
    }

    .portal-banner-title-clamp {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.35;
    }

    .portal-banner-dot {
        width: 8px;
        height: 8px;
        padding: 0;
        border: 0;
        border-radius: 999px;
        background-color: rgba(100, 116, 139, 0.35);
        transition: width 0.25s ease, background-color 0.25s ease;
        cursor: pointer;
    }

    .portal-banner-dot.is-active {
        width: 22px;
        background-color: var(--bs-primary);
    }
</style>
@endonce

<div class="portal-banners-wrapper mb-4"
     data-portal-banners
     data-storage-key="{{ $storageKey }}">
    {{-- Always-visible Emergency Alerts --}}
    @foreach($emergencyBanners as $banner)
        @php
            $t = $banner['theme'];
            $hasCustomBg = ($banner['display_mode'] ?? 'theme') === 'image' && !empty($banner['image_url']);
            $isLight = !$hasCustomBg && !empty($t['is_light']);
            $textColor = $hasCustomBg ? '#ffffff' : ($t['text_color'] ?? '#ffffff');
            $mutedColor = $hasCustomBg ? 'rgba(255,255,255,0.92)' : ($t['muted_color'] ?? 'rgba(255,255,255,0.9)');
            $badgeBg = $hasCustomBg ? 'rgba(255,255,255,0.2)' : ($t['badge_bg'] ?? 'rgba(255,255,255,0.22)');
            $badgeText = $hasCustomBg ? '#ffffff' : ($t['badge_text'] ?? $textColor);
            $borderCol = $hasCustomBg ? 'rgba(255,255,255,0.24)' : ($t['border'] ?? 'rgba(255,255,255,0.28)');
            $ctaClass = $hasCustomBg ? 'btn-light' : ($t['cta_class'] ?? 'btn-light');
            $cardBackground = $hasCustomBg
                ? "linear-gradient(90deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.52) 55%, rgba(15, 23, 42, 0.30) 100%), url('" . e($banner['image_url']) . "')"
                : $t['gradient'];
        @endphp
        <div class="card shadow-sm mb-3 overflow-hidden portal-banner-card portal-banner-slide-card"
             data-banner-key="{{ $banner['key'] }}"
             style="background: {{ $cardBackground }}; background-size: cover; background-position: center; color: {{ $textColor }}; border: 1px solid {{ $borderCol }};">
            <div class="card-body p-3 p-md-4 position-relative">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-start gap-3 min-w-0">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 48px; height: 48px; background: {{ $badgeBg }}; border: 1px solid {{ $borderCol }}; color: {{ $badgeText }};">
                            <i class="icon-base ti {{ $banner['icon'] }} fs-3"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge rounded-pill"
                                      style="background: {{ $badgeBg }}; color: {{ $badgeText }}; border: 1px solid {{ $borderCol }};">
                                    <i class="icon-base ti tabler-alert-triangle me-1"></i>{{ $banner['category_label'] }}
                                </span>
                                @if(!empty($banner['expires_label']))
                                    <span class="small" style="color: {{ $mutedColor }};">
                                        <i class="icon-base ti tabler-clock me-1"></i>{{ $banner['expires_label'] }}
                                    </span>
                                @endif
                            </div>
                            <h5 class="fw-bold mb-1" style="color: {{ $textColor }};">{{ $banner['title'] }}</h5>
                            @if(!empty($banner['message']))
                                <p class="mb-0 small" style="white-space: pre-line; color: {{ $mutedColor }};">{{ $banner['message'] }}</p>
                            @endif
                        </div>
                    </div>

                    @if(!empty($banner['cta_label']) && !empty($banner['cta_url']))
                        <div class="flex-shrink-0">
                            <a href="{{ $banner['cta_url'] }}"
                               class="btn {{ $ctaClass }} btn-sm fw-semibold rounded-pill px-3 shadow-sm">
                                {{ $banner['cta_label'] }}
                                <i class="icon-base ti tabler-arrow-right ms-1"></i>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach

    {{-- Occasion, Birthday, Announcement & Permanent Banners --}}
    @if($regularBanners->isNotEmpty())
        <div id="{{ $carouselId }}"
             class="carousel slide portal-banner-carousel">
            <div class="carousel-inner rounded-4 shadow-sm overflow-hidden">
                @foreach($regularBanners as $idx => $banner)
                    @php
                        $t = $banner['theme'];
                        $hasCustomBg = ($banner['display_mode'] ?? 'theme') === 'image' && !empty($banner['image_url']);
                        $isLight = !$hasCustomBg && !empty($t['is_light']);
                        $textColor = $hasCustomBg ? '#ffffff' : ($t['text_color'] ?? '#ffffff');
                        $mutedColor = $hasCustomBg ? 'rgba(255,255,255,0.92)' : ($t['muted_color'] ?? 'rgba(255,255,255,0.9)');
                        $badgeBg = $hasCustomBg ? 'rgba(255,255,255,0.2)' : ($t['badge_bg'] ?? 'rgba(255,255,255,0.22)');
                        $badgeText = $hasCustomBg ? '#ffffff' : ($t['badge_text'] ?? $textColor);
                        $borderCol = $hasCustomBg ? 'rgba(255,255,255,0.24)' : ($t['border'] ?? 'rgba(255,255,255,0.28)');
                        $ctaClass = $hasCustomBg ? 'btn-light' : ($t['cta_class'] ?? 'btn-light');
                        $cardBackground = $hasCustomBg
                            ? "linear-gradient(90deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.52) 55%, rgba(15, 23, 42, 0.30) 100%), url('" . e($banner['image_url']) . "')"
                            : $t['gradient'];
                    @endphp
                    <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}" data-banner-key="{{ $banner['key'] }}">
                        <div class="card m-0 position-relative overflow-hidden portal-banner-slide-card"
                             style="background: {{ $cardBackground }}; background-size: cover; background-position: center; color: {{ $textColor }}; border: 1px solid {{ $borderCol }};">
                            @if(! $isLight && ! $hasCustomBg)
                                <span style="position:absolute; width:210px; height:210px; border-radius:50%; background:rgba(255,255,255,0.08); top:-70px; right:-50px; pointer-events:none;"></span>
                                <span style="position:absolute; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.06); bottom:-40px; left:6%; pointer-events:none;"></span>
                            @endif

                            <div class="card-body p-3 p-md-4 position-relative d-flex align-items-center" style="z-index: 1;">
                                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 w-100">
                                    <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width: 52px; height: 52px; background: {{ $badgeBg }}; border: 1px solid {{ $borderCol }}; color: {{ $badgeText }}; backdrop-filter: blur(6px);">
                                            <i class="icon-base ti {{ $banner['icon'] }} fs-2"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                <span class="badge rounded-pill"
                                                      style="background: {{ $badgeBg }}; color: {{ $badgeText }}; border: 1px solid {{ $borderCol }}; backdrop-filter: blur(6px);">
                                                    {{ $banner['category_label'] }}
                                                </span>
                                                @if(!empty($banner['is_birthday']))
                                                    <span class="badge rounded-pill"
                                                          style="background: {{ $badgeBg }}; color: {{ $badgeText }};">
                                                        <i class="icon-base ti tabler-sparkles me-1"></i>{{ $banner['expires_label'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            <h5 class="fw-bold mb-1 portal-banner-title-clamp"
                                                title="{{ $banner['title'] }}"
                                                style="color: {{ $textColor }};">{{ $banner['title'] }}</h5>
                                            @if(!empty($banner['message']))
                                                <p class="mb-0 small portal-banner-msg-clamp"
                                                   title="{{ $banner['message'] }}"
                                                   style="color: {{ $mutedColor }};">{{ $banner['message'] }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        @if(!empty($banner['cta_label']) && !empty($banner['cta_url']))
                                            <a href="{{ $banner['cta_url'] }}"
                                               class="btn {{ $ctaClass }} btn-sm fw-semibold rounded-pill px-3 shadow-sm">
                                                {{ $banner['cta_label'] }}
                                                <i class="icon-base ti tabler-arrow-right ms-1"></i>
                                            </a>
                                        @endif
                                        @if(!empty($banner['is_dismissible']))
                                            <button type="button"
                                                    class="btn btn-sm btn-icon rounded-circle js-dismiss-portal-banner"
                                                    data-banner-key="{{ $banner['key'] }}"
                                                    title="{{ __('banners.actions.dismiss') }}"
                                                    style="background: {{ $badgeBg }}; border: 1px solid {{ $borderCol }}; color: {{ $badgeText }};">
                                                <i class="icon-base ti tabler-x"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex align-items-center justify-content-between mt-2 px-1 portal-banner-controls {{ $regularBanners->count() <= 1 ? 'd-none' : '' }}">
                <div class="d-flex align-items-center gap-1 portal-banner-dots">
                    @foreach($regularBanners as $idx => $banner)
                        <button type="button"
                                data-bs-target="#{{ $carouselId }}"
                                data-bs-slide-to="{{ $idx }}"
                                class="portal-banner-dot {{ $idx === 0 ? 'is-active' : '' }}"
                                aria-label="Slide {{ $idx + 1 }}"></button>
                    @endforeach
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button class="btn btn-sm btn-icon btn-label-secondary rounded-pill"
                            type="button"
                            data-bs-target="#{{ $carouselId }}"
                            data-bs-slide="prev"
                            aria-label="Previous banner">
                        <i class="icon-base ti tabler-chevron-left"></i>
                    </button>
                    <button class="btn btn-sm btn-icon btn-label-secondary rounded-pill"
                            type="button"
                            data-bs-target="#{{ $carouselId }}"
                            data-bs-slide="next"
                            aria-label="Next banner">
                        <i class="icon-base ti tabler-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Synchronous pre-paint cleanup prevents reload flicker when banners were dismissed --}}
<script>
(function () {
    var wrapper = document.currentScript ? document.currentScript.previousElementSibling : null;
    if (!wrapper || !wrapper.matches('[data-portal-banners]')) return;
    var storageKey = wrapper.getAttribute('data-storage-key') || 'portal_dismissed_banners_v1';
    var dismissed = [];
    try {
        dismissed = JSON.parse(localStorage.getItem(storageKey) || '[]') || [];
    } catch (_e) {
        dismissed = [];
    }
    var carousel = wrapper.querySelector('.portal-banner-carousel');
    if (!carousel) return;

    var items = carousel.querySelectorAll('.carousel-item[data-banner-key]');
    for (var i = 0; i < items.length; i++) {
        if (dismissed.indexOf(items[i].getAttribute('data-banner-key')) !== -1) {
            items[i].remove();
        }
    }

    var remaining = carousel.querySelectorAll('.carousel-item');
    if (remaining.length === 0) {
        carousel.remove();
        if (!wrapper.querySelector('.portal-banner-card')) {
            wrapper.remove();
        }
        return;
    }

    if (!carousel.querySelector('.carousel-item.active')) {
        remaining[0].classList.add('active');
    }

    var controls = carousel.querySelector('.portal-banner-controls');
    var dotsWrap = carousel.querySelector('.portal-banner-dots');
    if (controls && dotsWrap) {
        if (remaining.length <= 1) {
            controls.classList.add('d-none');
        } else {
            controls.classList.remove('d-none');
            var activeIdx = 0;
            for (var j = 0; j < remaining.length; j++) {
                if (remaining[j].classList.contains('active')) {
                    activeIdx = j;
                    break;
                }
            }
            var dotsHtml = '';
            for (var k = 0; k < remaining.length; k++) {
                dotsHtml += '<button type="button" data-bs-target="#' + carousel.id + '" data-bs-slide-to="' + k + '" class="portal-banner-dot' + (k === activeIdx ? ' is-active' : '') + '" aria-label="Slide ' + (k + 1) + '"></button>';
            }
            dotsWrap.innerHTML = dotsHtml;
        }
    }
})();
</script>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-portal-banners]').forEach((wrapper) => {
        const storageKey = wrapper.dataset.storageKey || 'portal_dismissed_banners_v1';
        const carousel = wrapper.querySelector('.portal-banner-carousel');
        if (!carousel) return;

        const readDismissed = () => {
            try {
                const raw = localStorage.getItem(storageKey);
                return raw ? JSON.parse(raw) : [];
            } catch (_e) {
                return [];
            }
        };

        const saveDismissed = (list) => {
            try {
                localStorage.setItem(storageKey, JSON.stringify(list.slice(-40)));
            } catch (_e) {}
        };

        let bsCarousel = null;

        const syncDots = (activeIdx) => {
            const dots = carousel.querySelectorAll('.portal-banner-dots .portal-banner-dot');
            dots.forEach((dot, idx) => {
                dot.classList.toggle('is-active', idx === activeIdx);
            });
        };

        const rebuildDotsAndCarousel = () => {
            const items = Array.from(carousel.querySelectorAll('.carousel-item'));
            if (items.length === 0) {
                bsCarousel?.dispose();
                carousel.remove();
                if (!wrapper.querySelector('.portal-banner-card')) {
                    wrapper.remove();
                }
                return;
            }

            let activeIdx = items.findIndex((el) => el.classList.contains('active'));
            if (activeIdx === -1) {
                items[0].classList.add('active');
                activeIdx = 0;
            }

            const controls = carousel.querySelector('.portal-banner-controls');
            const dotsWrap = carousel.querySelector('.portal-banner-dots');
            if (controls && dotsWrap) {
                if (items.length <= 1) {
                    controls.classList.add('d-none');
                    dotsWrap.innerHTML = '';
                } else {
                    controls.classList.remove('d-none');
                    dotsWrap.innerHTML = items.map((_item, idx) => `
                        <button type="button"
                                data-bs-target="#${carousel.id}"
                                data-bs-slide-to="${idx}"
                                class="portal-banner-dot ${idx === activeIdx ? 'is-active' : ''}"
                                aria-label="Slide ${idx + 1}"></button>
                    `).join('');
                }
            }

            bsCarousel?.dispose();
            bsCarousel = null;

            if (items.length > 1 && window.bootstrap && window.bootstrap.Carousel) {
                bsCarousel = new window.bootstrap.Carousel(carousel, {
                    interval: 4000,
                    ride: 'carousel',
                    pause: 'hover',
                    wrap: true
                });
                bsCarousel.cycle();
            }
        };

        rebuildDotsAndCarousel();

        carousel.addEventListener('mouseenter', () => bsCarousel?.pause());
        carousel.addEventListener('mouseleave', () => bsCarousel?.cycle());

        carousel.addEventListener('slid.bs.carousel', (event) => {
            syncDots(event.to);
        });

        carousel.addEventListener('click', (event) => {
            const btn = event.target.closest('.js-dismiss-portal-banner');
            if (!btn) return;
            const key = btn.dataset.bannerKey;
            const list = readDismissed();
            if (key && !list.includes(key)) {
                list.push(key);
                saveDismissed(list);
            }

            const item = btn.closest('.carousel-item');
            if (!item) return;

            const wasActive = item.classList.contains('active');
            const nextEl = item.nextElementSibling || item.previousElementSibling;
            item.remove();
            if (wasActive && nextEl && nextEl.classList.contains('carousel-item')) {
                nextEl.classList.add('active');
            }
            rebuildDotsAndCarousel();
        });
    });
});
</script>
@endpush
@endonce
@endif
