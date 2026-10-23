@props([
    'id',
    'title' => null,
    'size' => null, // sm, lg, xl, fullscreen
    'centered' => true,
    'scrollable' => false,
    'staticBackdrop' => false,
])

@php
    $sizeClass = match($size) {
        'sm' => 'modal-sm',
        'lg' => 'modal-lg',
        'xl' => 'modal-xl',
        'fullscreen' => 'modal-fullscreen',
        default => '',
    };

    $dialogClasses = trim("modal-dialog {$sizeClass}" . ($centered ? ' modal-dialog-centered' : '') . ($scrollable ? ' modal-dialog-scrollable' : ''));
@endphp

@if (isset($trigger))
    <span data-bs-toggle="modal" data-bs-target="#{{ $id }}">
        {{ $trigger }}
    </span>
@endif

<div class="modal fade" 
     id="{{ $id }}" 
     tabindex="-1" 
     aria-labelledby="{{ $id }}Label" 
     aria-hidden="true"
     @if($staticBackdrop) data-bs-backdrop="static" data-bs-keyboard="false" @endif
     {{ $attributes }}>
    <div class="{{ $dialogClasses }}">
        <div class="modal-content">
            @if ($title || isset($header))
                <div class="modal-header">
                    @if (isset($header))
                        {{ $header }}
                    @else
                        <h5 class="modal-title" id="{{ $id }}Label">{{ $title }}</h5>
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            @endif

            <div class="modal-body">
                {{ $slot }}
            </div>

            @if (isset($footer))
                <div class="modal-footer">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
