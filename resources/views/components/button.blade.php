@props([
    'variant' => 'primary',
    'size' => null,
    'icon' => null,
    'iconPosition' => 'start',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
])

@php
    $baseClass = 'btn app-btn';
    $variantClass = 'btn-' . $variant;

    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };

    $isIconOnly = $icon && !$loading && trim($slot) === '';
    $iconOnlyClass = $isIconOnly ? 'app-btn-icon-only' : '';

    $classes = trim("{$baseClass} {$variantClass} {$sizeClass} {$iconOnlyClass}");
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}"
       {{ $attributes->merge(['class' => $classes . ($disabled ? ' disabled' : '')]) }}
       @if($disabled) tabindex="-1" aria-disabled="true" @endif>
        @if ($loading)
            <span class="spinner-border spinner-border-sm {{ $slot->isEmpty() ? '' : 'me-1' }}" role="status" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'start')
            <i class="ti tabler-{{ $icon }}"></i>
        @endif

        {{ $slot }}

        @if (!$loading && $icon && $iconPosition === 'end')
            <i class="ti tabler-{{ $icon }}"></i>
        @endif
    </a>
@else
    <button type="{{ $type }}"
            {{ $disabled || $loading ? 'disabled' : '' }}
            {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <span class="spinner-border spinner-border-sm {{ $slot->isEmpty() ? '' : 'me-1' }}" role="status" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'start')
            <i class="ti tabler-{{ $icon }}"></i>
        @endif

        {{ $slot }}

        @if (!$loading && $icon && $iconPosition === 'end')
            <i class="ti tabler-{{ $icon }}"></i>
        @endif
    </button>
@endif
