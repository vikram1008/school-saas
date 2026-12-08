@extends('layouts.tenant')

@section('title', 'Fees & Receipts - ' . ($student->full_name ?? $student->first_name))

@section('content')
@php
    $paidPct = $totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100)) : 100;
    $pendingDemandsCount = $demands->whereIn('status', ['pending', 'partial', 'overdue'])->count();
@endphp

<div class="stu-portal">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Fee Summary KPIs --}}
    <div class="row g-3 mb-4">
        {{-- Total Invoiced --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Invoiced</span>
                        <span class="stu-kpi-icon bg-label-primary text-primary">
                            <i class="icon-base ti tabler-file-invoice"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-heading">{{ Helper::formatCurrency($totalDue, 2) }}</h3>
                    <small class="text-muted d-block">{{ $demands->count() }} total {{ Str::plural('demand', $demands->count()) }}</small>
                </div>
            </div>
        </div>

        {{-- Total Paid --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Paid</span>
                        <span class="stu-kpi-icon bg-label-success text-success">
                            <i class="icon-base ti tabler-circle-check"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-success">{{ Helper::formatCurrency($totalPaid, 2) }}</h3>
                    <div class="progress mt-2" style="height: 5px; border-radius: 99px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $paidPct }}%;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Balance Due --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Balance Due</span>
                        <span class="stu-kpi-icon bg-label-{{ $totalBalance > 0 ? 'danger' : 'success' }} text-{{ $totalBalance > 0 ? 'danger' : 'success' }}">
                            <i class="icon-base ti {{ $totalBalance > 0 ? 'tabler-alert-circle' : 'tabler-shield-check' }}"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 flex-wrap mb-1">
                        <h3 class="fw-bold mb-0 {{ $totalBalance > 0 ? 'text-danger' : 'text-success' }}">
                            {{ Helper::formatCurrency($totalBalance, 2) }}
                        </h3>
                        <span class="badge rounded-pill {{ $totalBalance > 0 ? 'bg-label-danger' : 'bg-label-success' }} small">
                            {{ $totalBalance > 0 ? 'Due Pending' : 'All Cleared' }}
                        </span>
                    </div>
                    <small class="text-muted d-block">
                        {{ $pendingDemandsCount }} pending {{ Str::plural('invoice', $pendingDemandsCount) }}
                    </small>
                </div>
            </div>
        </div>

        {{-- Payment Receipts --}}
        <div class="col-6 col-md-3">
            <div class="card h-100 stu-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Payment Receipts</span>
                        <span class="stu-kpi-icon bg-label-info text-info">
                            <i class="icon-base ti tabler-receipt"></i>
                        </span>
                    </div>
                    <h3 class="fw-bold mb-1 text-primary">{{ $collections->count() }}</h3>
                    <small class="text-muted d-block">Downloadable official receipts</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Fee Card with Segmented Tabs --}}
    <div class="card stu-card overflow-hidden">
        <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h5 class="card-title mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                    <i class="icon-base ti tabler-receipt-2 text-primary fs-4"></i>
                    <span>Fee Statement &amp; Receipts</span>
                </h5>
                <small class="text-muted">{{ $student->class_section }} &middot; Updated in real-time</small>
            </div>

            <ul class="nav nav-pills stu-segmented-switch" id="feesTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn active" id="demands-tab" data-bs-toggle="pill" data-bs-target="#tab-demands" type="button" role="tab">
                        <i class="icon-base ti tabler-file-invoice"></i>
                        <span>Invoices &amp; Demands</span>
                        <span class="badge rounded-pill bg-label-secondary ms-1" style="font-size: 0.7rem;">{{ $demands->count() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link stu-segmented-btn" id="receipts-tab" data-bs-toggle="pill" data-bs-target="#tab-receipts" type="button" role="tab">
                        <i class="icon-base ti tabler-receipt"></i>
                        <span>Payment Receipts</span>
                        <span class="badge rounded-pill bg-label-secondary ms-1" style="font-size: 0.7rem;">{{ $collections->count() }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content p-0" id="feesTabContent">

            {{-- 1. Fee Demands Table --}}
            <div class="tab-pane fade show active" id="tab-demands" role="tabpanel">
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase">
                                <th class="ps-4">Fee Head</th>
                                <th>Period</th>
                                <th>Due Date</th>
                                <th class="text-end">Amount Due</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Balance</th>
                                <th class="pe-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($demands as $demand)
                                @php
                                    $statusColor = match($demand->status) {
                                        'paid'     => 'success',
                                        'partial'  => 'info',
                                        'pending'  => 'warning',
                                        'overdue'  => 'danger',
                                        'waived'   => 'secondary',
                                        default    => 'secondary',
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar avatar-xs bg-label-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                                                <i class="icon-base ti tabler-cash small"></i>
                                            </span>
                                            <div>
                                                <div class="fw-semibold text-heading">{{ $demand->feeHead?->name ?? 'Fee Head' }}</div>
                                                @if($demand->feeHead?->name_hi)
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $demand->feeHead->name_hi }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-label-secondary rounded-pill small">{{ $demand->period_label }}</span></td>
                                    <td class="small text-muted">
                                        {{ $demand->due_date?->format('d M Y') }}
                                        @if($demand->isOverdue())
                                            <span class="badge bg-label-danger ms-1 small">Overdue</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-heading">{{ Helper::formatCurrency($demand->amount_due, 2) }}</td>
                                    <td class="text-end text-success fw-medium">{{ Helper::formatCurrency($demand->amount_paid, 2) }}</td>
                                    <td class="text-end fw-bold {{ $demand->balance > 0 ? 'text-danger' : 'text-muted' }}">
                                        {{ Helper::formatCurrency($demand->balance, 2) }}
                                    </td>
                                    <td class="pe-4 text-center">
                                        <span class="badge bg-label-{{ $statusColor }} rounded-pill text-capitalize">
                                            {{ $demand->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-0">
                                        <x-empty-state
                                            icon="receipt-off"
                                            color="secondary"
                                            compact
                                            title="No fee demands generated on record."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Payment History & Receipts --}}
            <div class="tab-pane fade" id="tab-receipts" role="tabpanel">
                @if($collections->isEmpty())
                    <x-empty-state
                        icon="file-x"
                        color="secondary"
                        compact
                        title="No payment receipts found."
                        description="Official downloadable fee receipts will appear here once payments are recorded."
                    />
                @else
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-4">Receipt No</th>
                                    <th>Collection Date</th>
                                    <th>Fee Items</th>
                                    <th>Mode &amp; Ref</th>
                                    <th class="text-end">Amount Paid</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($collections as $col)
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary font-monospace">
                                            #{{ $col->receipt_number }}
                                        </td>
                                        <td class="text-heading">
                                            {{ $col->collection_date?->format('d M Y') }}
                                        </td>
                                        <td>
                                            @if($col->items->isNotEmpty())
                                                <div class="d-flex flex-wrap gap-1" style="max-width: 280px; white-space: normal;">
                                                    @foreach($col->items->take(3) as $item)
                                                        <span class="badge bg-label-secondary rounded-pill" style="font-size: 0.7rem;">
                                                            {{ $item->display_name }}
                                                        </span>
                                                    @endforeach
                                                    @if($col->items->count() > 3)
                                                        <span class="badge bg-label-primary rounded-pill" style="font-size: 0.7rem;">
                                                            +{{ $col->items->count() - 3 }} more
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted small">Fee Payment</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-label-info text-capitalize rounded-pill">
                                                {{ str_replace('_', ' ', $col->payment_mode) }}
                                            </span>
                                            @if($col->payment_reference)
                                                <div class="small text-muted font-monospace mt-1" style="font-size: 0.72rem;">
                                                    Ref: {{ $col->payment_reference }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold text-success fs-6">
                                            {{ Helper::formatCurrency($col->total_amount, 2) }}
                                        </td>
                                        <td class="pe-4 text-end">
                                            <a href="{{ route('tenant.student.fee-receipt', $col->id) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                <i class="icon-base ti tabler-printer me-1"></i> View Receipt
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>

</div>
@endsection
