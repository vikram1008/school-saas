@extends('layouts.tenant')

@section('title', __('student.portal.library_title').' - '.$student->localized_full_name)

@section('content')
<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    @if(! $member)
        <div class="card stu-card mb-4">
            <div class="card-body p-0">
                <x-empty-state
                    icon="books-off"
                    color="secondary"
                    :title="__('student.library.no_membership')"
                    :description="__('student.library.membership_not_registered')"
                />
            </div>
        </div>
    @else
        {{-- Membership Summary Banner --}}
        <div class="card stu-card mb-4">
            <div class="card-body p-3 px-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-info text-info">
                            <i class="icon-base ti tabler-id-badge-2"></i>
                        </span>
                        <div>
                            <div class="small text-muted">{{ __('student.library.card_number') }}</div>
                            <div class="fw-bold text-heading font-monospace">{{ $member->member_number }}</div>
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
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-primary text-primary">
                            <i class="icon-base ti tabler-book-2"></i>
                        </span>
                        <div>
                            <h4 class="fw-bold mb-0 text-heading">{{ $activeIssues->count() }}</h4>
                            <span class="text-muted small">{{ __('student.library.currently_issued') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-{{ $overdueCount > 0 ? 'danger' : 'success' }} text-{{ $overdueCount > 0 ? 'danger' : 'success' }}">
                            <i class="icon-base ti tabler-alert-triangle"></i>
                        </span>
                        <div>
                            <h4 class="fw-bold mb-0 {{ $overdueCount > 0 ? 'text-danger' : 'text-success' }}">{{ $overdueCount }}</h4>
                            <span class="text-muted small">{{ __('student.library.overdue_books') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-{{ $totalFineDue > 0 ? 'warning' : 'success' }} text-{{ $totalFineDue > 0 ? 'warning' : 'success' }}">
                            <i class="icon-base ti tabler-currency-rupee"></i>
                        </span>
                        <div>
                            <h4 class="fw-bold mb-0 {{ $totalFineDue > 0 ? 'text-warning' : 'text-success' }}">
                                {{ Helper::formatCurrency($totalFineDue, 2) }}
                            </h4>
                            <span class="text-muted small">{{ __('student.library.fine_due') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card h-100 stu-kpi-card">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <span class="stu-kpi-icon bg-label-info text-info">
                            <i class="icon-base ti tabler-books"></i>
                        </span>
                        <div>
                            <h4 class="fw-bold mb-0 text-heading">{{ $historyIssues->where('status', 'returned')->count() }}</h4>
                            <span class="text-muted small">{{ __('student.library.returned_books') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Currently Issued Books --}}
        <div class="card stu-card overflow-hidden mb-4">
            <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-book-2 text-primary fs-5"></i>
                    <span>{{ __('student.library.issued_books') }}</span>
                </h5>
                <span class="badge bg-label-primary rounded-pill">{{ $activeIssues->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($activeIssues->isEmpty())
                    <x-empty-state
                        icon="book-off"
                        color="secondary"
                        compact
                        :title="__('student.actions.no_library_books')"
                        :description="__('student.parent_portal.all_books_returned')"
                    />
                @else
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">{{ __('student.common.book') }}</th>
                                    <th>{{ __('student.library.accession_number') }}</th>
                                    <th>{{ __('student.library.issue_date') }}</th>
                                    <th>{{ __('student.library.due_date') }}</th>
                                    <th class="text-end">{{ __('student.library.fine_due') }}</th>
                                    <th class="pe-4 text-center">{{ __('student.common.status') }}</th>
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
                                            <div class="fw-semibold text-heading">{{ $issue->book?->localized('title', __('student.portal.dashboard.library_books')) ?? __('student.portal.dashboard.library_books') }}</div>
                                            @if($issue->book?->author)
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ __('student.library.by_author', ['author' => $issue->book->author]) }}</div>
                                            @endif
                                        </td>
                                        <td class="small font-monospace text-muted">
                                            {{ $issue->book?->accession_number ?? '—' }}
                                        </td>
                                        <td class="small text-heading">{{ $issue->issue_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small {{ $isOverdue ? 'text-danger fw-semibold' : 'text-heading' }}">
                                            {{ $issue->due_date?->format('d M Y') ?? '—' }}
                                        </td>
                                        <td class="text-end small fw-semibold {{ $fineDue > 0 ? 'text-danger' : 'text-muted' }}">
                                            {{ $fineDue > 0 ? Helper::formatCurrency($fineDue, 2) : '—' }}
                                        </td>
                                        <td class="pe-4 text-center">
                                            @if($isOverdue)
                                                <span class="badge bg-label-danger rounded-pill">
                                                    Overdue ({{ $issue->overdueDays() }}d)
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
            <div class="card stu-card overflow-hidden">
                <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-history text-info fs-5"></i>
                        <span>{{ __('student.library.borrowing_history') }}</span>
                    </h5>
                    <span class="badge bg-label-secondary rounded-pill">{{ $historyIssues->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">{{ __('student.common.book') }}</th>
                                    <th>{{ __('student.library.issue_date') }}</th>
                                    <th>{{ __('student.library.due_date') }}</th>
                                    <th>{{ __('student.library.returned_on') }}</th>
                                    <th class="text-end">{{ __('student.library.fine') }}</th>
                                    <th class="pe-4 text-center">{{ __('student.common.status') }}</th>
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
                                        <td class="small text-heading">{{ $issue->issue_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small text-muted">{{ $issue->due_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="small text-heading">{{ $issue->return_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end small">
                                            {{ (float) $issue->fine_amount > 0 ? Helper::formatCurrency($issue->fine_amount, 2) : '—' }}
                                        </td>
                                        <td class="pe-4 text-center">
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
