@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'hoverable' => false,
    'bordered' => false,
    'headerClass' => '',
    'bodyClass' => '',
    'footerClass' => '',
])

@php
    $cardClasses = 'card app-card';
    if ($hoverable) {
        $cardClasses .= ' app-card-hover';
    }
    if ($bordered) {
        $cardClasses .= ' border';
    }
@endphp

<div {{ $attributes->merge(['class' => $cardClasses]) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap {{ $bordered ? 'app-card-header-bordered' : '' }} {{ $headerClass }}">
            @if (isset($header))
                {{ $header }}
            @elseif ($title)
                <div>
                    <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                        @if ($icon)
                            <i class="ti tabler-{{ $icon }} text-primary"></i>
                        @endif
                        {{ $title }}
                    </h5>
                    @if ($subtitle)
                        <small class="card-subtitle text-muted mt-1 d-block">{{ $subtitle }}</small>
                    @endif
                </div>
            @endif

            @if (isset($actions))
                <div class="card-header-actions d-flex align-items-center gap-2 ms-auto">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if (isset($footer))
        <div class="card-footer {{ $bordered ? 'app-card-footer-bordered' : '' }} {{ $footerClass }}">
            {{ $footer }}
        </div>
    @endif
</div>
