@extends('layouts.tenant')

@section('title', 'Library Books — ' . $student->full_name)

@section('content')
<div class="parent-portal-library">

    {{-- Header & Back button --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn btn-icon btn-label-secondary rounded-circle shadow-none" title="Back to Dashboard">
                <i class="icon-base ti tabler-arrow-left fs-5"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-heading">{{ $student->full_name }}</h4>
                    @if($student->first_name_hi)
                        <span class="text-muted small">({{ $student->full_name_hi }})</span>
                    @endif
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
                    <i class="icon-base ti tabler-users me-1"></i> Select Child:
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.library', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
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
                    title="No Library Membership Found"
                    description="इस छात्र के लिए अभी पुस्तकालय सदस्यता पंजीकृत नहीं है। Books borrowed by your child will appear here once their library card is activated."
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
                            <div class="small text-muted">Library Card No.</div>
                            <div class="fw-bold text-heading">{{ $member->member_number }}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 small">
                        <span>
                            Status:
                            <span class="badge {{ $member->is_active ? 'bg-label-success' : 'bg-label-secondary' }} rounded-pill">
                                {{ $member->is_active ? 'Active' : 'Inactive' }}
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
                            <span class="text-muted small">Currently Issued</span>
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
                            <span class="text-muted small">Overdue Books</span>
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
                            <span class="text-muted small">Fine Due</span>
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
                            <span class="text-muted small">Returned Books</span>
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
                    <span>Currently Issued Books / वर्तमान में ली गई पुस्तकें</span>
                </h5>
                <span class="badge bg-label-primary rounded-pill">{{ $activeIssues->count() }}</span>
            </div>
            <div class="card-body p-0">
                @if($activeIssues->isEmpty())
                    <x-empty-state
                        icon="book-off"
                        color="secondary"
                        compact
                        title="No Books Currently Issued"
                        description="All previously borrowed library books have been returned."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">Book / पुस्तक</th>
                                    <th>Accession No.</th>
                                    <th>Issue Date</th>
                                    <th>Due Date</th>
                                    <th>Fine Due</th>
                                    <th class="pe-4">Status</th>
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
                                            <div class="fw-semibold text-heading">{{ $issue->book?->title ?? 'Book' }}</div>
                                            @if($issue->book?->title_hi)
                                                <div class="text-muted small">{{ $issue->book->title_hi }}</div>
                                            @endif
                                            @if($issue->book?->author)
                                                <div class="text-muted" style="font-size: 11.5px;">By {{ $issue->book->author }}</div>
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
                                                    Overdue ({{ $issue->overdueDays() }}d)
                                                </span>
                                            @else
                                                <span class="badge bg-label-success rounded-pill">Issued</span>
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
                        <span>Borrowing History / पिछली पुस्तकें</span>
                    </h5>
                    <span class="badge bg-label-secondary rounded-pill">{{ $historyIssues->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">Book / पुस्तक</th>
                                    <th>Issue Date</th>
                                    <th>Due Date</th>
                                    <th>Returned On</th>
                                    <th>Fine</th>
                                    <th class="pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historyIssues as $issue)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-heading">{{ $issue->book?->title ?? 'Book' }}</div>
                                            @if($issue->book?->author)
                                                <div class="text-muted small">By {{ $issue->book->author }}</div>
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
