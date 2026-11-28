@props([
    'icon' => 'folder-off',
    'title' => 'No records found',
    'description' => null,
    'color' => 'primary',
    'compact' => false,
])

@php
    $hasAction = isset($action) || !$slot->isEmpty();
    $titleTag = $compact ? 'h6' : 'h5';
@endphp

<div {{ $attributes->merge(['class' => 'app-empty-state' . ($compact ? ' app-empty-state-compact' : '')]) }}>
    <div class="app-empty-icon bg-label-{{ $color }} text-{{ $color }}">
        <i class="ti tabler-{{ $icon }}"></i>
    </div>

    <{{ $titleTag }} class="app-empty-title text-heading">
        {{ $title }}
    </{{ $titleTag }}>

    @if ($description)
        <p class="app-empty-description {{ $hasAction ? '' : 'mb-0' }}">
            {{ $description }}
        </p>
    @endif

    @if (isset($action))
        <div class="mt-3">
            {{ $action }}
        </div>
    @elseif (!$slot->isEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
