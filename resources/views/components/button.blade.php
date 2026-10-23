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
    
    // Variant resolution
    if (str_starts_with($variant, 'outline-')) {
        $variantClass = 'btn-' . $variant;
    } elseif (str_starts_with($variant, 'label-')) {
        $variantClass = 'btn-' . $variant;
    } else {
        $variantClass = 'btn-' . $variant;
    }

    // Size resolution
    $sizeClass = match($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };

    $classes = trim("{$baseClass} {$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}" 
       {{ $attributes->merge(['class' => $classes . ($disabled ? ' disabled' : '')]) }}
       @if($disabled) tabindex="-1" aria-disabled="true" @endif>
        @if ($loading)
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'start')
            <i class="ti tabler-{{ $icon }} {{ $slot->isEmpty() ? '' : 'me-1' }}"></i>
        @endif

        {{ $slot }}

        @if ($icon && $iconPosition === 'end')
            <i class="ti tabler-{{ $icon }} {{ $slot->isEmpty() ? '' : 'ms-1' }}"></i>
        @endif
    </a>
@else
    <button type="{{ $type }}" 
            {{ $disabled || $loading ? 'disabled' : '' }}
            {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
        @elseif ($icon && $iconPosition === 'start')
            <i class="ti tabler-{{ $icon }} {{ $slot->isEmpty() ? '' : 'me-1' }}"></i>
        @endif

        {{ $slot }}

        @if ($icon && $iconPosition === 'end')
            <i class="ti tabler-{{ $icon }} {{ $slot->isEmpty() ? '' : 'ms-1' }}"></i>
        @endif
    </button>
@endif
