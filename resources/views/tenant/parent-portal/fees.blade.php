@extends('layouts.tenant')

@section('title', 'Fees — ' . $student->full_name)

@section('content')
<div class="parent-portal-fees">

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
                    Fee Statement & Payment Receipts / शुल्क विवरण एवं रसीदें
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
                    <a href="{{ route('tenant.parent-portal.fees', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->first_name }} ({{ $sibling->class?->name ?? 'Class' }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Financial Summary Cards --}}
    <div class="row g-3 mb-4">
        {{-- Total Fee Demanded --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="avatar avatar-lg rounded-3 bg-label-primary flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-file-invoice fs-2"></i>
                    </div>
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold d-block">Total Demanded</span>
                        <h3 class="fw-bold mb-0 text-heading">
                            ₹{{ number_format($summary['total_due']) }}
                        </h3>
                        <span class="text-muted" style="font-size: 11px;">
                            Academic Session: {{ $activeYear?->name ?? 'Current' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Total Paid --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="avatar avatar-lg rounded-3 bg-label-success flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti tabler-circle-check fs-2"></i>
                    </div>
                    <div class="flex-grow-1">
                        <span class="text-muted small text-uppercase fw-semibold d-block">Total Paid</span>
                        <h3 class="fw-bold mb-0 text-success">
                            ₹{{ number_format($summary['total_paid']) }}
                        </h3>
                        @php
                            $paidPct = $summary['total_due'] > 0
                                ? min(100, round(($summary['total_paid'] / $summary['total_due']) * 100))
                                : 100;
                        @endphp
                        <div class="progress mt-1" style="height: 4px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $paidPct }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Outstanding Balance --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 {{ $summary['total_balance'] > 0 ? 'border-danger' : '' }}">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="avatar avatar-lg rounded-3 {{ $summary['total_balance'] > 0 ? 'bg-label-danger' : 'bg-label-success' }} flex-shrink-0 d-flex align-items-center justify-content-center">
                        <i class="icon-base ti {{ $summary['total_balance'] > 0 ? 'tabler-alert-circle' : 'tabler-shield-check' }} fs-2"></i>
                    </div>
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold d-block">Balance Due</span>
                        <h3 class="fw-bold mb-0 {{ $summary['total_balance'] > 0 ? 'text-danger' : 'text-success' }}">
                            ₹{{ number_format($summary['total_balance']) }}
                        </h3>
                        <span class="badge {{ $summary['total_balance'] > 0 ? 'bg-label-danger' : 'bg-label-success' }} rounded-pill" style="font-size: 10px;">
                            {{ $summary['total_balance'] > 0 ? 'Payment Pending' : 'All Clear / कोई बकाया नहीं ✓' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Demands Breakdown --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-file-invoice text-primary fs-5"></i>
                        <span>Fee Demands / शुल्क मांग विवरण</span>
                    </h5>
                    <span class="badge bg-label-secondary rounded-pill">
                        {{ $demands->count() }} {{ Str::plural('Demand', $demands->count()) }}
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Fee Head / मद</th>
                                <th>Period / अवधि</th>
                                <th class="text-end">Due</th>
                                <th class="text-end">Paid</th>
                                <th class="text-center pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($demands as $demand)
                                @php
                                    $statusColors = [
                                        'paid' => 'success',
                                        'partial' => 'warning',
                                        'pending' => 'secondary',
                                        'overdue' => 'danger',
                                        'waived' => 'info',
                                    ];
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar avatar-xs rounded-circle bg-label-primary flex-shrink-0">
                                                <i class="icon-base ti tabler-cash small"></i>
                                            </div>
                                            <div>
                                                <p class="fw-semibold mb-0 small text-heading">{{ $demand->feeHead->name }}</p>
                                                @if($demand->feeHead->name_hi)
                                                    <p class="text-muted mb-0" style="font-size: 11px;">{{ $demand->feeHead->name_hi }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-label-secondary rounded-pill" style="font-size: 11px;">
                                            {{ $demand->period_label }}
                                        </span>
                                    </td>
                                    <td class="text-end small fw-semibold text-heading">
                                        ₹{{ number_format($demand->amount_due) }}
                                    </td>
                                    <td class="text-end small fw-semibold text-success">
                                        ₹{{ number_format($demand->amount_paid) }}
                                    </td>
                                    <td class="text-center pe-4">
                                        <span class="badge bg-label-{{ $statusColors[$demand->status] ?? 'secondary' }} rounded-pill" style="font-size: 10px;">
                                            {{ ucfirst($demand->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <div class="avatar avatar-md rounded-circle bg-label-secondary mx-auto mb-2">
                                            <i class="icon-base ti tabler-file-check fs-4 text-muted"></i>
                                        </div>
                                        <p class="mb-0 small fw-semibold">No fee demands generated yet.</p>
                                        <span class="text-muted" style="font-size: 11px;">Fees will be listed here when assigned by school administration.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Payment Receipts --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-body border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-heading d-flex align-items-center gap-2">
                        <i class="icon-base ti tabler-receipt text-success fs-5"></i>
                        <span>Payment Receipts / भुगतान रसीदें</span>
                    </h5>
                    <span class="badge bg-label-success rounded-pill">
                        {{ $collections->count() }} Paid
                    </span>
                </div>

                <div class="card-body p-3">
                    @forelse($collections as $collection)
                        <div class="border rounded-3 p-3 mb-3 bg-body shadow-none transition-hover">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge bg-label-primary font-monospace rounded-pill" style="font-size: 11px;">
                                            #{{ $collection->receipt_number }}
                                        </span>
                                        <span class="badge bg-label-secondary rounded-pill" style="font-size: 10px;">
                                            {{ strtoupper($collection->payment_mode) }}
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-0 d-flex align-items-center gap-1">
                                        <i class="icon-base ti tabler-calendar fs-6"></i>
                                        {{ $collection->collection_date->format('d M Y') }}
                                    </p>
                                </div>
                                <div class="text-end">
                                    <h5 class="fw-bold text-success mb-1">
                                        ₹{{ number_format($collection->total_amount) }}
                                    </h5>
                                    <a href="{{ route('tenant.parent-portal.fee-receipt', [$student->id, $collection]) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1">
                                        <i class="icon-base ti tabler-printer me-1"></i> Receipt
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <div class="avatar avatar-md rounded-circle bg-label-secondary mx-auto mb-2">
                                <i class="icon-base ti tabler-receipt-off fs-4 text-muted"></i>
                            </div>
                            <p class="mb-0 small fw-semibold">No payment receipts yet.</p>
                            <span class="text-muted" style="font-size: 11px;">Official receipts with download links will appear here once payment is received.</span>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection