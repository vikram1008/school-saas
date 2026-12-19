@extends('layouts.tenant')

@section('title', __('student.notices.title'))

@section('content')
<div class="parent-portal-notices">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-heading">{{ __('student.notices.school_title') }}</h4>
                <p class="text-muted small mb-0">
                    {{ tenant()?->localized('school_name', config('app.name')) }} · {{ __('student.notices.official_communications') }}
                </p>
            </div>
        </div>

        @if($notices->total() > 0)
            <div>
                <span class="badge bg-label-warning rounded-pill px-3 py-2 fw-semibold">
                    <i class="icon-base ti tabler-bell-ringing me-1"></i>
                    {{ trans_choice('student.notices.count', $notices->total(), ['count' => $notices->total()]) }}
                </span>
            </div>
        @endif
    </div>

    {{-- Notices List --}}
    <div class="d-flex flex-column gap-3">
        @forelse($notices as $notice)
            @php
                $isNew = $notice->published_at && $notice->published_at->isAfter(now()->subDays(3));
                $audienceLabel = $notice->visible_to === 'parents' ? __('student.notices.audience_parents') : __('student.notices.audience_everyone');
            @endphp

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden notice-item-card" id="notice-{{ $notice->id }}">
                <div class="card-body p-4">
                    {{-- Top Header Row --}}
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                        <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                            <div class="avatar avatar-md flex-shrink-0">
                                <span class="avatar-initial rounded-3 bg-label-warning">
                                    <i class="icon-base ti tabler-speakerphone fs-4"></i>
                                </span>
                            </div>

                            <div class="flex-grow-1" style="min-width: 0;">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <h5 class="fw-bold mb-0 text-heading">
                                        {{ $notice->localized('title') }}
                                    </h5>
                                    @if($isNew)
                                        <span class="badge bg-label-success rounded-pill px-2 py-1" style="font-size: 10px;">
                                            {{ __('student.notices.new') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Metadata Pills --}}
                        <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                            <span class="badge bg-label-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                <i class="icon-base ti tabler-users fs-6"></i>
                                {{ $audienceLabel }}
                            </span>
                            <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                <i class="icon-base ti tabler-calendar fs-6"></i>
                                {{ $notice->published_at?->format('d M Y') ?? '—' }}
                            </span>
                            @if($notice->expires_at)
                                <span class="badge bg-label-warning rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                    <i class="icon-base ti tabler-clock fs-6"></i>
                                    {{ __('student.notices.valid_until') }} {{ $notice->expires_at->format('d M Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Notice Body --}}
                    <div class="border-top mt-3 pt-3">
                        <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                            {!! nl2br(e(trim($notice->localized('content')))) !!}
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="bell-off"
                        color="warning"
                        :title="__('student.notices.empty_title')"
                        :description="__('student.notices.parent_empty')"
                    />
                </div>
            </div>
        @endforelse
    </div>

    @if($notices->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $notices->links() }}
        </div>
    @endif

</div>

<style>
.notice-item-card {
    border-left: 4px solid var(--bs-warning) !important;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.notice-item-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08) !important;
}
.notice-item-card:target {
    box-shadow: 0 0 0 2px var(--bs-warning), 0 8px 20px rgba(0, 0, 0, 0.1) !important;
}
</style>
@endsection
