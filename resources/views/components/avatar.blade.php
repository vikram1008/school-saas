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

    if (!$initials && $name) {
        $words = explode(' ', trim($name));
        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name ?? 'Avatar' }}" class="{{ $rounded === 'circle' ? 'rounded-circle' : ($rounded === 'rounded' ? 'rounded' : $rounded) }}">
    @else
        <span class="avatar-initial {{ $rounded === 'circle' ? 'rounded-circle' : ($rounded === 'rounded' ? 'rounded' : $rounded) }} bg-label-{{ $color }}">
            {{ $initials ?? '?' }}
        </span>
    @endif
</div>
