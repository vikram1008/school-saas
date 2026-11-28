@props([
    'striped' => false,
    'hover' => true,
    'bordered' => false,
    'small' => false,
    'responsive' => true,
])

@php
    $tableClasses = 'table';
    if ($striped) {
        $tableClasses .= ' table-striped';
    }
    if ($hover) {
        $tableClasses .= ' table-hover';
    }
    if ($bordered) {
        $tableClasses .= ' table-bordered';
    }
    if ($small) {
        $tableClasses .= ' table-sm';
    }
@endphp

<div class="app-table-wrapper">
    <div class="{{ $responsive ? 'table-responsive text-nowrap' : '' }}">
        <table {{ $attributes->merge(['class' => $tableClasses]) }}>
            @if (isset($header))
                <thead>
                    {{ $header }}
                </thead>
            @endif

            <tbody class="table-border-bottom-0">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if (isset($pagination))
        <div class="app-table-pagination d-flex justify-content-between align-items-center flex-wrap gap-2">
            {{ $pagination }}
        </div>
    @endif
</div>
