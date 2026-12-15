@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'badgeIcon' => null,
    'gradient' => 'primary', // 'primary', 'success', 'warning', 'info', 'dark'
])

@php
    $allowedGradients = ['primary', 'success', 'warning', 'info', 'dark'];
    $resolvedGradient = in_array($gradient, $allowedGradients, true) ? $gradient : 'primary';
@endphp

<div {{ $attributes->merge(['class' => "card mb-4 app-hero-banner app-hero-gradient-{$resolvedGradient}"]) }}>
    {{-- Decorative circles --}}
    <div style="position: absolute; inset: 0; overflow: hidden; border-radius: inherit; pointer-events: none; z-index: 0;">
        <span class="hero-circle-1"></span>
        <span class="hero-circle-2"></span>
    </div>

    <div class="card-body py-4 px-4 position-relative" style="z-index: 1;">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div class="min-w-0">
                @if ($badge)
                    <div class="mb-3">
                        <span class="app-hero-pill">
                            @if ($badgeIcon)
                                <i class="ti tabler-{{ $badgeIcon }}" style="font-size: 0.85rem;"></i>
                            @endif
                            {{ $badge }}
                        </span>
                    </div>
                @endif

                <h4 class="mb-1 text-white fw-bold">
                    {{ $title }}
                </h4>

                @if ($subtitle)
                    <p class="mb-0 app-hero-subtitle">
                        {{ $subtitle }}
                    </p>
                @endif

                @if (!$slot->isEmpty())
                    <div class="mt-3">
                        {{ $slot }}
                    </div>
                @endif
            </div>

            @if (isset($stats) || isset($actions))
                <div class="d-flex align-items-center gap-3 flex-wrap flex-lg-nowrap flex-shrink-0">
                    @if (isset($stats))
                        {{ $stats }}
                    @endif

                    @if (isset($actions))
                        {{ $actions }}
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
