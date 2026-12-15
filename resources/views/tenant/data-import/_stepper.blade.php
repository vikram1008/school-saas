@props(['step' => 1])

@php
    $steps = [
        1 => ['title' => __('data_import.stepper.step1_title'), 'subtitle' => __('data_import.stepper.step1_subtitle'), 'icon' => 'tabler-upload'],
        2 => ['title' => __('data_import.stepper.step2_title'), 'subtitle' => __('data_import.stepper.step2_subtitle'), 'icon' => 'tabler-list-check'],
        3 => ['title' => __('data_import.stepper.step3_title'), 'subtitle' => __('data_import.stepper.step3_subtitle'), 'icon' => 'tabler-circle-check'],
    ];
@endphp

<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body py-3 px-4">
        <div class="row g-3 align-items-center">
            @foreach($steps as $num => $meta)
                @php
                    $isDone = $step > $num;
                    $isCurrent = $step === $num;
                    $badgeClass = $isDone
                        ? 'bg-success text-white'
                        : ($isCurrent ? 'bg-primary text-white' : 'bg-label-secondary text-muted');
                    $textClass = $isCurrent ? 'text-primary fw-bold' : ($isDone ? 'text-success fw-semibold' : 'text-muted');
                @endphp
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $badgeClass }}"
                              style="width:38px;height:38px;">
                            @if($isDone)
                                <i class="ti tabler-check"></i>
                            @else
                                <i class="ti {{ $meta['icon'] }}"></i>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="small text-uppercase text-muted" style="font-size:.68rem;letter-spacing:.05em;">
                                {{ __('data_import.stepper.step_label', ['num' => $num]) }}
                            </div>
                            <div class="{{ $textClass }}" style="font-size:.92rem;">{{ $meta['title'] }}</div>
                            <div class="text-muted small text-truncate">{{ $meta['subtitle'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
