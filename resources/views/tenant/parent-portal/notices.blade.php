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
    </div>

    @forelse($notices as $notice)
        <div class="card mb-3 border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-4">
                <div class="d-flex gap-3 align-items-start">
                    <div class="avatar avatar-md rounded-circle bg-label-warning flex-shrink-0 d-flex align-items-center justify-content-center mt-1">
                        <i class="icon-base ti tabler-speakerphone fs-4 text-warning"></i>
                    </div>

                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                            <div>
                                <h5 class="fw-bold mb-1 text-heading">
                                    {{ $notice->title }}
                                </h5>
                                @if($notice->title_hi)
                                    <p class="text-muted small mb-0 fw-medium">
                                        {{ $notice->title_hi }}
                                    </p>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                                <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-flex align-items-center gap-1" style="font-size: 11px;">
                                    <i class="icon-base ti tabler-calendar fs-6"></i>
                                    {{ $notice->published_at?->format('d M Y') }}
                                </span>
                                @if($notice->expires_at)
                                    <span class="badge bg-label-warning rounded-pill px-2 py-1" style="font-size: 10px;">
                                        <i class="icon-base ti tabler-clock me-1"></i>
                                        Valid till: {{ $notice->expires_at->format('d M Y') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="p-3 bg-body-tertiary rounded-3 border mb-2 text-heading" style="line-height: 1.6;">
                            {{ $notice->content }}
                        </div>

                        @if($notice->content_hi)
                            <div class="p-3 bg-light rounded-3 border text-muted small" style="line-height: 1.6;">
                                <span class="badge bg-label-warning me-1">हिन्दी</span>
                                {{ $notice->content_hi }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body text-center py-5">
                <div class="avatar avatar-xl rounded-circle bg-label-secondary mx-auto mb-3" style="width: 72px; height: 72px;">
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

    @if($notices->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $notices->links() }}
        </div>
    @endif

</div>
@endsection