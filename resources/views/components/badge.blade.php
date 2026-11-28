@props([
    'color' => 'primary',
    'variant' => 'label', // 'solid', 'label', 'outline'
    'pill' => false,
    'dot' => false,
    'pulse' => false,
    'icon' => null,
])

@php
    $classPrefix = match ($variant) {
        'solid' => "bg-{$color}",
        'outline' => "border border-{$color} text-{$color}",
        default => "bg-label-{$color}",
    };

    $dotColorClass = $variant === 'solid'
        ? ($color === 'light' ? 'bg-dark' : 'bg-white')
        : "bg-{$color}";

    $pillClass = $pill ? 'rounded-pill' : '';
    $classes = trim("badge {$classPrefix} {$pillClass} d-inline-flex align-items-center gap-1");
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="app-badge-dot {{ $dotColorClass }} {{ $pulse ? 'app-badge-dot-pulse' : '' }}"></span>
    @endif

    @if ($icon)
        <i class="ti tabler-{{ $icon }}" style="font-size: 0.9em;"></i>
    @endif

    {{ $slot }}
</span>
