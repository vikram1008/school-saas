@props([
    'color' => 'primary',
    'title' => null,
    'icon' => null,
    'dismissible' => true,
])

@php
    $defaultIcons = [
        'primary' => 'info-circle',
        'success' => 'circle-check',
        'warning' => 'alert-triangle',
        'danger' => 'alert-circle',
        'info' => 'info-circle',
        'dark' => 'bell',
    ];

    $resolvedIcon = $icon ?? ($defaultIcons[$color] ?? 'info-circle');
    $dismissibleClass = $dismissible ? 'alert-dismissible' : '';
@endphp

<div {{ $attributes->merge(['class' => trim("alert alert-{$color} {$dismissibleClass} d-flex align-items-center")]) }} role="alert">
    @if ($resolvedIcon)
        <span class="alert-icon rounded flex-shrink-0 me-2">
            <i class="ti tabler-{{ $resolvedIcon }} fs-4"></i>
        </span>
    @endif

    <div class="d-flex flex-column flex-grow-1">
        @if ($title)
            <h6 class="alert-heading mb-1 fw-bold">{{ $title }}</h6>
        @endif
        <div>
            {{ $slot }}
        </div>
    </div>

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    @endif
</div>
