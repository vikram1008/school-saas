@extends('layouts.tenant')

@section('title', 'Notices - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Section Header --}}
    <div class="card stu-card mb-4">
        <div class="card-body py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-speakerphone text-warning fs-4"></i>
                    <span>Notices &amp; Circulars / विद्यालय सूचनाएं</span>
                </h5>
                <small class="text-muted">Official announcements &amp; circulars for students</small>
            </div>
            @if($notices->total() > 0)
                <span class="badge bg-label-warning rounded-pill px-3 py-2 fw-semibold align-self-start align-self-sm-center">
                    <i class="icon-base ti tabler-bell-ringing me-1"></i>
                    {{ $notices->total() }} {{ Str::plural('Notice', $notices->total()) }}
                </span>
            @endif
        </div>
    </div>

    {{-- Notices List --}}
    <div class="d-flex flex-column gap-3">
        @forelse($notices as $notice)
            @php
                $isNew = $notice->published_at && $notice->published_at->isAfter(now()->subDays(3));
                $audienceLabel = $notice->visible_to === 'students' ? 'Students Only' : 'Everyone';
            @endphp

            <div class="card stu-card overflow-hidden stu-notice-item-card" id="notice-{{ $notice->id }}">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                        <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                            <span class="stu-kpi-icon bg-label-warning text-warning">
                                <i class="icon-base ti tabler-speakerphone"></i>
                            </span>

                            <div class="flex-grow-1" style="min-width: 0;">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <h5 class="fw-bold mb-0 text-heading">{{ $notice->title }}</h5>
                                    @if($isNew)
                                        <span class="badge bg-label-success rounded-pill px-2 py-1" style="font-size: 0.68rem;">New</span>
                                    @endif
                                </div>
                                @if($notice->title_hi)
                                    <p class="text-muted small mb-0 fw-medium">{{ $notice->title_hi }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                            <span class="badge bg-label-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                                <i class="icon-base ti tabler-users fs-6"></i>
                                {{ $audienceLabel }}
                            </span>
                            <span class="badge bg-label-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                                <i class="icon-base ti tabler-calendar fs-6"></i>
                                {{ $notice->published_at?->format('d M Y') ?? '—' }}
                            </span>
                            @if($notice->expires_at)
                                <span class="badge bg-label-warning rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                                    <i class="icon-base ti tabler-clock fs-6"></i>
                                    Valid till {{ $notice->expires_at->format('d M Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="border-top mt-3 pt-3">
                        <div class="text-heading" style="line-height: 1.7; font-size: 0.95rem;">
                            {!! nl2br(e(trim($notice->content))) !!}
                        </div>

                        @if($notice->content_hi)
                            <div class="mt-3 p-3 rounded-3 bg-body-tertiary border-start border-3 border-warning">
                                <div class="mb-1">
                                    <span class="badge bg-label-warning rounded-pill" style="font-size: 0.68rem;">हिन्दी</span>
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
            <div class="card stu-card">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="bell-off"
                        color="warning"
                        title="No Active Notices"
                        description="There are no circulars or announcements posted for students right now. Check back later."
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
@endsection
