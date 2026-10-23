@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'badgeIcon' => null,
    'gradient' => 'primary', // 'primary', 'success', 'warning', 'info', 'dark'
])

@php
    $gradientMap = [
        'primary' => 'var(--app-gradient-primary)',
        'success' => 'var(--app-gradient-success)',
        'warning' => 'var(--app-gradient-warning)',
        'info' => 'var(--app-gradient-info)',
        'dark' => 'var(--app-gradient-dark)',
    ];

    $backgroundStyle = $gradientMap[$gradient] ?? $gradientMap['primary'];
@endphp

<div {{ $attributes->merge(['class' => 'card mb-4 app-hero-banner']) }} style="background: {{ $backgroundStyle }};">
    {{-- Decorative circles --}}
    <span class="hero-circle-1"></span>
    <span class="hero-circle-2"></span>

    <div class="card-body py-4 px-4 position-relative" style="z-index: 1;">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
            <div>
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
                    <p class="mb-0 text-white-50">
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
                <div class="d-flex align-items-center gap-3 flex-wrap">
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
