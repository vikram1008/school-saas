@props([
    'title',
    'value',
    'icon' => null,
    'color' => 'primary',
    'badge' => null,
    'badgeColor' => null,
    'subtitle' => null,
    'href' => null,
    'trend' => null, // 'up' or 'down'
    'trendValue' => null,
])

@php
    $badgeTheme = $badgeColor ?? $color;
    $tag = $href ? 'a' : 'div';
    $cardClasses = 'card h-100 app-stat-card text-decoration-none' . ($href ? ' app-stat-card-link' : '');
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => $cardClasses]) }}>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            @if ($icon)
                <span class="avatar-initial rounded app-stat-icon-wrap bg-label-{{ $color }}">
                    <i class="ti tabler-{{ $icon }} text-{{ $color }}"></i>
                </span>
            @endif

            @if ($badge)
                <span class="badge bg-label-{{ $badgeTheme }} rounded-pill">
                    {{ $badge }}
                </span>
            @endif
        </div>

        <div class="app-stat-value mb-1 text-heading">
            {{ $value }}
        </div>

        <div class="app-stat-label">
            {{ $title }}
        </div>

        @if ($trend || $trendValue)
            <div class="d-flex align-items-center gap-1 small mt-2">
                @if ($trend === 'up')
                    <span class="text-success d-inline-flex align-items-center fw-semibold">
                        <i class="ti tabler-arrow-up-right me-1"></i>
                        {{ $trendValue }}
                    </span>
                @elseif ($trend === 'down')
                    <span class="text-danger d-inline-flex align-items-center fw-semibold">
                        <i class="ti tabler-arrow-down-right me-1"></i>
                        {{ $trendValue }}
                    </span>
                @else
                    <span class="fw-semibold text-heading">{{ $trendValue }}</span>
                @endif

                @if ($subtitle)
                    <span class="text-muted ms-1">{{ $subtitle }}</span>
                @endif
            </div>
        @elseif ($subtitle)
            <div class="small text-muted mt-2">
                {{ $subtitle }}
            </div>
        @endif

        @if (!$slot->isEmpty())
            <div class="mt-3 pt-2 border-top">
                {{ $slot }}
            </div>
        @endif
    </div>
</{{ $tag }}>
