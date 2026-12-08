@extends('layouts.tenant')

@section('title', 'Fees & Receipts - ' . ($student->full_name ?? $student->first_name))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Common Portal Header --}}
    @include('tenant.students.partials.portal-header', ['student' => $student, 'activeYear' => $activeYear])

    {{-- Fee Summary KPIs --}}
    <div class="row g-3 mb-4">
        {{-- Total Due --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Total Invoiced</span>
                    <h3 class="fw-bold mb-0 text-dark">₹{{ number_format($totalDue, 2) }}</h3>
                    <small class="text-muted">{{ $demands->count() }} total demand(s)</small>
                </div>
            </div>
        </div>

        {{-- Total Paid --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Total Paid</span>
                    <h3 class="fw-bold mb-0 text-success">₹{{ number_format($totalPaid, 2) }}</h3>
                    <small class="text-success">
                        <i class="ti tabler-circle-check fs-6"></i> Confirmed payments
                    </small>
                </div>
            </div>
        </div>

        {{-- Outstanding Balance --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-medium">Balance Due</span>
                        <span class="badge rounded-pill {{ $totalBalance > 0 ? 'bg-label-danger' : 'bg-label-success' }} small">
                            {{ $totalBalance > 0 ? 'Due Pending' : 'All Cleared' }}
                        </span>
                    </div>
                    <h3 class="fw-bold mb-0 {{ $totalBalance > 0 ? 'text-danger' : 'text-success' }}">
                        ₹{{ number_format($totalBalance, 2) }}
                    </h3>
                    <small class="text-muted">
                        {{ $demands->whereIn('status', ['pending', 'partial', 'overdue'])->count() }} pending invoice(s)
                    </small>
                </div>
            </div>
        </div>

        {{-- Total Receipts --}}
        <div class="col-sm-6 col-md-3">
            <div class="card h-100 border-0 shadow-xs">
                <div class="card-body p-3">
                    <span class="text-muted small fw-medium">Payment Receipts</span>
                    <h3 class="fw-bold mb-0 text-primary">{{ $collections->count() }}</h3>
                    <small class="text-muted">downloadable receipts</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs for Demands vs Receipts --}}
    <ul class="nav nav-pills mb-3 gap-2" id="feesTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active btn-sm" id="demands-tab" data-bs-toggle="pill" data-bs-target="#tab-demands" type="button" role="tab">
                <i class="ti tabler-file-invoice me-1"></i> Invoices & Demands
                <span class="badge bg-white text-primary ms-1">{{ $demands->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn-sm" id="receipts-tab" data-bs-toggle="pill" data-bs-target="#tab-receipts" type="button" role="tab">
                <i class="ti tabler-receipt me-1"></i> Payment Receipts
                <span class="badge bg-secondary ms-1">{{ $collections->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content p-0" id="feesTabContent">

        {{-- 1. Fee Demands Table --}}
        <div class="tab-pane fade show active" id="tab-demands" role="tabpanel">
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold">Fee Demands & Invoices</h6>
                    <span class="text-muted small">Updated in real-time</span>
                </div>
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase">
                                <th class="ps-4">Fee Head</th>
                                <th>Period</th>
                                <th>Due Date</th>
                                <th>Amount Due</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th class="pe-4">Status</th>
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
                                    <td class="ps-4 fw-medium text-dark">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar avatar-xs bg-label-primary rounded-circle p-1">
                                                <i class="ti tabler-receipt"></i>
                                            </span>
                                            <span>{{ $demand->feeHead?->name ?? 'Fee Head' }}</span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-label-secondary small">{{ $demand->period_label }}</span></td>
                                    <td class="small text-muted">
                                        {{ $demand->due_date?->format('d M Y') }}
                                        @if($demand->isOverdue())
                                            <span class="badge bg-label-danger ms-1 small">Overdue</span>
                                        @endif
                                    </td>
                                    <td class="fw-semibold">₹{{ number_format($demand->amount_due, 2) }}</td>
                                    <td class="text-success fw-medium">₹{{ number_format($demand->amount_paid, 2) }}</td>
                                    <td class="fw-bold {{ $demand->balance > 0 ? 'text-danger' : 'text-muted' }}">
                                        ₹{{ number_format($demand->balance, 2) }}
                                    </td>
                                    <td class="pe-4">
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
        </div>

        {{-- 2. Payment History & Receipts Table --}}
        <div class="tab-pane fade" id="tab-receipts" role="tabpanel">
            <div class="card border-0 shadow-xs">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold">Payment History & Receipts</h6>
                    <span class="text-muted small">Official school payment records</span>
                </div>
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase">
                                <th class="ps-4">Receipt No</th>
                                <th>Collection Date</th>
                                <th>Mode</th>
                                <th>Amount Paid</th>
                                <th>Transaction Ref</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($collections as $col)
                                <tr>
                                    <td class="ps-4 fw-bold text-primary">
                                        {{ $col->receipt_number }}
                                    </td>
                                    <td class="text-dark">{{ $col->collection_date?->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge bg-label-info text-capitalize rounded-pill">
                                            {{ str_replace('_', ' ', $col->payment_mode) }}
                                        </span>
                                    </td>
                                    <td class="fw-bold text-success fs-6">
                                        ₹{{ number_format($col->total_amount, 2) }}
                                    </td>
                                    <td class="small text-muted font-monospace">
                                        {{ $col->transaction_ref ?? '—' }}
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="{{ route('tenant.student.fee-receipt', $col->id) }}" target="_blank"
                                           class="btn btn-sm btn-outline-primary rounded-pill">
                                            <i class="ti tabler-printer me-1"></i> View Receipt
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-0">
                                        <x-empty-state
                                            icon="file-x"
                                            color="secondary"
                                            compact
                                            title="No payment receipts found."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
