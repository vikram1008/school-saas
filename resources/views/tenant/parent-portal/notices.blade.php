@extends('layouts.tenant')

@section('title', 'Notices / सूचनाएं')

@section('content')
<div class="parent-portal-notices">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="Back to Dashboard">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-heading">Notices & Circulars / विद्यालय सूचनाएं</h4>
                <p class="text-muted small mb-0">
                    {{ tenant('school_name') }} · Official School Communications
                </p>
            </div>
        </div>

        @if($notices->total() > 0)
            <div>
                <span class="badge bg-label-warning rounded-pill px-3 py-2 fw-semibold">
                    <i class="icon-base ti tabler-bell-ringing me-1"></i>
                    {{ $notices->total() }} {{ Str::plural('Notice', $notices->total()) }}
                </span>
            </div>
        @endif
    </div>

    {{-- Notices List --}}
    <div class="d-flex flex-column gap-3">
        @forelse($notices as $notice)
            @php
                $isNew = $notice->published_at && $notice->published_at->isAfter(now()->subDays(3));
                $audienceLabel = $notice->visible_to === 'parents' ? 'Parents Only' : 'Everyone';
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
                                        {{ $notice->title }}
                                    </h5>
                                    @if($isNew)
                                        <span class="badge bg-label-success rounded-pill px-2 py-1" style="font-size: 10px;">
                                            New
                                        </span>
                                    @endif
                                </div>
                                @if($notice->title_hi)
                                    <p class="text-muted small mb-0 fw-medium">
                                        {{ $notice->title_hi }}
                                    </p>
                                @endif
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
                                    Valid till {{ $notice->expires_at->format('d M Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Notice Body --}}
                    <div class="border-top mt-3 pt-3">
                        <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                            {!! nl2br(e(trim($notice->content))) !!}
                        </div>

                        @if($notice->content_hi)
                            <div class="mt-3 p-3 rounded-3 bg-body-tertiary border-start border-3 border-warning">
                                <div class="mb-1">
                                    <span class="badge bg-label-warning rounded-pill" style="font-size: 10px;">हिन्दी</span>
                                </div>
                                <div class="text-body small" style="line-height: 1.7;">
                                    {!! nl2br(e(trim($notice->content_hi))) !!}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body text-center py-5">
                    <div class="avatar avatar-xl rounded-circle bg-label-secondary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px;">
                        <i class="icon-base ti tabler-speakerphone-off fs-1 text-muted"></i>
                    </div>
                    <h5 class="fw-bold text-heading mb-2">No Active Notices</h5>
                    <p class="text-muted small max-w-md mx-auto mb-0">
                        There are no circulars or announcements posted for parents at this time.
                        Please check back later.
                    </p>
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
