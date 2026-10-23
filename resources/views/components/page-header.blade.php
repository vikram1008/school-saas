@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'd-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4']) }}>
    <div>
        @if (!empty($breadcrumbs))
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1">
                    @foreach ($breadcrumbs as $crumb)
                        @if ($loop->last || empty($crumb['url']))
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                        @else
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif

        <h4 class="fw-bold mb-0 text-heading">
            {{ $title }}
        </h4>

        @if ($subtitle)
            <p class="text-muted mb-0 small mt-1">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if (isset($actions))
        <div class="d-flex align-items-center gap-2 flex-wrap">
            {{ $actions }}
        </div>
    @endif
</div>
