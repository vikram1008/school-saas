@props([
    'src' => null,
    'name' => null,
    'initials' => null,
    'size' => 'md', // xs, sm, md, lg, xl
    'color' => 'primary',
    'rounded' => 'circle', // circle, rounded, rounded-pill
    'status' => null, // online, offline, busy, away
])

@php
    $sizeClass = match($size) {
        'xs' => 'avatar-xs',
        'sm' => 'avatar-sm',
        'lg' => 'avatar-lg',
        'xl' => 'avatar-xl',
        default => '',
    };

    $statusClass = $status ? "avatar-{$status}" : '';
    $classes = trim("avatar {$sizeClass} {$statusClass}");
    $shapeClass = match($rounded) {
        'circle' => 'rounded-circle',
        'rounded' => 'rounded',
        default => $rounded,
    };

    if (!$initials && $name) {
        $words = explode(' ', trim($name));
        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    @if ($src)
        <img src="{{ $src }}"
             alt="{{ $name ?? 'Avatar' }}"
             class="{{ $shapeClass }}"
             style="object-fit: cover;"
             onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
        <span class="avatar-initial {{ $shapeClass }} bg-label-{{ $color }} d-none">
            {{ $initials ?? '?' }}
        </span>
    @else
        <span class="avatar-initial {{ $shapeClass }} bg-label-{{ $color }}">
            {{ $initials ?? '?' }}
        </span>
    @endif
</div>
