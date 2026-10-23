@props([
    'icon' => 'folder-off',
    'title' => 'No records found',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'app-empty-state']) }}>
    <div class="app-empty-icon">
        <i class="ti tabler-{{ $icon }}"></i>
    </div>
    <h5 class="app-empty-title">{{ $title }}</h5>
    @if ($description)
        <p class="app-empty-description">{{ $description }}</p>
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
