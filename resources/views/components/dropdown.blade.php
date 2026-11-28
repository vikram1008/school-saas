@props([
    'triggerText' => null,
    'icon' => null,
    'variant' => 'light',
    'size' => null,
    'align' => 'end', // start or end
])

@php
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => 'dropdown d-inline-block']) }}>
    @if (isset($trigger))
        <div data-bs-toggle="dropdown" aria-expanded="false" role="button" tabindex="0">
            {{ $trigger }}
        </div>
    @else
        <button class="btn app-btn btn-{{ $variant }} {{ $sizeClass }} dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            @if ($icon)
                <i class="ti tabler-{{ $icon }}"></i>
            @else
                <i class="ti tabler-dots-vertical"></i>
            @endif
            @if ($triggerText)
                <span>{{ $triggerText }}</span>
            @endif
        </button>
    @endif

    <div class="dropdown-menu dropdown-menu-{{ $align }} app-dropdown-menu">
        {{ $slot }}
    </div>
</div>
