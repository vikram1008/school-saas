@extends('layouts.tenant')

@section('title', __('student.portal.library_title').' — '.$student->localized_full_name)

@section('content')
<div class="parent-portal-library">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none"                title="{{ __('student.parent_portal.back_dashboard') }}">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->localized_full_name }}</h4>
                    <span class="badge bg-label-primary rounded-pill px-2 py-1">
                        {{ $student->class_section }}
                    </span>
                    @if($activeYear)
                        <span class="badge bg-label-secondary rounded-pill px-2 py-1">
                            {{ $activeYear->name }}
                        </span>
                    @endif
                </div>
                <p class="text-muted small mb-0">
                    Library Membership & Issued Books / पुस्तकालय एवं निर्गत पुस्तकें
                </p>
            </div>
        </div>
    </div>

    {{-- Sibling / Child Switcher (if multiple children) --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> {{ __('student.timetable.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.library', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(! $member)
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="books-off"
                    color="secondary"
                    :title="__('student.parent_portal.no_library_membership')"
                    :description="__('student.parent_portal.library_not_registered')"
                />
            </div>
        </div>
    @else
        {{-- Membership Summary Banner --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 px-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-info flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-id-badge-2 fs-4"></i>
                        </div>
                        <div>
                            <div class="small text-muted">{{ __('student.library.card_number') }}</div>
                            <div class="fw-bold text-heading">{{ $member->member_number }}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 small">
                        <span>
                            Status:
                            <span class="badge {{ $member->is_active ? 'bg-label-success' : 'bg-label-secondary' }} rounded-pill">
                                {{ $member->is_active ? __('student.statuses.active') : __('student.statuses.inactive') }}
                            </span>
                        </span>
                        <span>
                            Borrow Limit:
                            <strong class="text-heading">{{ $activeIssues->count() }} / {{ $member->max_books_allowed }}</strong>
                        </span>
                        @if($member->membership_expiry)
                            <span>
                                Valid Until:
                                <strong class="text-heading">{{ $member->membership_expiry->format('d M Y') }}</strong>
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Library Stat Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-primary flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-book-2 fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-heading">{{ $activeIssues->count() }}</h4>
                            <span class="text-muted small">{{ __('student.library.currently_issued') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 {{ $overdueCount > 0 ? 'bg-label-danger' : 'bg-label-success' }} flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-alert-triangle fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 {{ $overdueCount > 0 ? 'text-danger' : 'text-success' }}">{{ $overdueCount }}</h4>
                            <span class="text-muted small">{{ __('student.library.overdue_books') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 {{ $totalFineDue > 0 ? 'bg-label-warning' : 'bg-label-success' }} flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-currency-rupee fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 {{ $totalFineDue > 0 ? 'text-warning' : 'text-success' }}">
                                {{ Helper::formatCurrency($totalFineDue) }}
                            </h4>
                            <span class="text-muted small">{{ __('student.library.fine_due') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="avatar avatar-md rounded-3 bg-label-info flex-shrink-0 d-flex align-items-center justify-content-center">
                            <i class="icon-base ti tabler-books fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-heading">{{ $historyIssues->where('status', 'returned')->count() }}</h4>
                            <span class="text-muted small">{{ __('student.library.returned_books') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Currently Issued Books --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-book-2 text-primary fs-5"></i>
                    <span>{{ __('student.library.currently_issued') }}</span>
                </h5>
                <span class="badge bg-label-primary rounded-pill">{{ $activeIssues->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($activeIssues->isEmpty())
                    <x-empty-state
                        icon="book-off"
                        color="secondary"
                        compact
                        :title="__('student.parent_portal.no_books_currently_issued')"
                        :description="__('student.parent_portal.all_books_returned')"
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">{{ __('student.common.book') }}</th>
                                    <th>{{ __('student.library.accession_number') }}</th>
                                    <th>{{ __('student.library.issue_date') }}</th>
                                    <th>{{ __('student.library.due_date') }}</th>
                                    <th>{{ __('student.library.fine_due') }}</th>
                                    <th class="pe-4">{{ __('student.common.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activeIssues as $issue)
                                    @php
                                        $isOverdue = $issue->isOverdue();
                                        $fineDue = $issue->fineDue();
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-heading">{{ $issue->book?->localized('title', __('student.common.book')) ?? __('student.common.book') }}</div>
                                            @if($issue->book?->author)
                                                <div class="text-muted" style="font-size: 11.5px;">{{ __('student.library.by_author', ['author' => $issue->book->author]) }}</div>
                                            @endif
                                        </td>
                                        <td class="small font-monospace text-muted">
                                            {{ $issue->book?->accession_number ?? '—' }}
                                        </td>
                                        <td class="small">{{ $issue->issue_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small {{ $isOverdue ? 'text-danger fw-semibold' : '' }}">
                                            {{ $issue->due_date?->format('d M Y') ?? '—' }}
                                        </td>
                                        <td class="small fw-semibold {{ $fineDue > 0 ? 'text-danger' : 'text-muted' }}">
                                            {{ $fineDue > 0 ? Helper::formatCurrency($fineDue) : '—' }}
                                        </td>
                                        <td class="pe-4">
                                            @if($isOverdue)
                                                <span class="badge bg-label-danger rounded-pill">
                                                    {{ trans_choice('student.library.overdue_days', $issue->overdueDays(), ['count' => $issue->overdueDays()]) }}
                                                </span>
                                            @else
                                                <span class="badge bg-label-success rounded-pill">{{ __('student.library.issued') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Borrowing History --}}
        @if($historyIssues->isNotEmpty())
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-history text-info fs-5"></i>
                        <span>{{ __('student.library.borrowing_history') }}</span>
                    </h5>
                    <span class="badge bg-label-secondary rounded-pill">{{ $historyIssues->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">{{ __('student.common.book') }}</th>
                                    <th>{{ __('student.library.issue_date') }}</th>
                                    <th>{{ __('student.library.due_date') }}</th>
                                    <th>{{ __('student.library.returned_on') }}</th>
                                    <th>{{ __('student.library.fine') }}</th>
                                    <th class="pe-4">{{ __('student.common.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historyIssues as $issue)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-heading">{{ $issue->book?->localized('title', __('student.common.book')) ?? __('student.common.book') }}</div>
                                            @if($issue->book?->author)
                                                <div class="text-muted small">{{ __('student.library.by_author', ['author' => $issue->book->author]) }}</div>
                                            @endif
                                        </td>
                                        <td class="small">{{ $issue->issue_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small">{{ $issue->due_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small">{{ $issue->return_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small">
                                            {{ (float) $issue->fine_amount > 0 ? Helper::formatCurrency($issue->fine_amount) : '—' }}
                                        </td>
                                        <td class="pe-4">
                                            <span class="badge {{ $issue->status === 'returned' ? 'bg-label-secondary' : 'bg-label-danger' }} rounded-pill text-capitalize">
                                                {{ $issue->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endif

</div>
@endsection
