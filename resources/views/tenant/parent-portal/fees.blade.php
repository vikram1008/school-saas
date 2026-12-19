@extends('layouts.tenant')

@section('title', __('student.portal.fees_title').' — '.$student->localized_full_name)

@section('content')
<div class="parent-portal-fees">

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
                    <i class="icon-base ti tabler-users me-1"></i> {{ __('student.timetable.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.fees', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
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
                        <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.parent_portal.total_demanded') }}</span>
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
                        <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.parent_portal.paid') }}</span>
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
                        <span class="text-muted small text-uppercase fw-semibold d-block">{{ __('student.parent_portal.balance_due') }}</span>
                        <h3 class="fw-bold mb-0 {{ $summary['total_balance'] > 0 ? 'text-danger' : 'text-success' }}">
                            ₹{{ number_format($summary['total_balance']) }}
                        </h3>
                        <span class="badge {{ $summary['total_balance'] > 0 ? 'bg-label-danger' : 'bg-label-success' }} rounded-pill" style="font-size: 10px;">
                            {{ $summary['total_balance'] > 0 ? __('student.parent_portal.due_pending') : __('student.parent_portal.all_paid') }}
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
                        <span>{{ __('student.portal.dashboard.fee_demands') }}</span>
                    </h5>
                    <span class="badge bg-label-secondary rounded-pill">
                        {{ trans_choice('student.parent_portal.demands_count', $demands->count(), ['count' => $demands->count()]) }}
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">{{ __('student.portal.dashboard.fee_head') }}</th>
                                <th>{{ __('student.portal.dashboard.period') }}</th>
                                <th class="text-end">{{ __('student.parent_portal.due') }}</th>
                                <th class="text-end">{{ __('student.parent_portal.paid') }}</th>
                                <th class="text-center pe-4">{{ __('student.common.status') }}</th>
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
                                                <p class="fw-semibold mb-0 small text-heading">{{ $demand->feeHead->localized('name', __('student.portal.dashboard.fee_head')) }}</p>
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
                                            {{ __('student.statuses.' . $demand->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-0">
                                        <x-empty-state
                                            icon="file-check"
                                            color="secondary"
                                            compact
                                            :title="__('student.parent_portal.no_fee_demands')"
                                            :description="__('student.parent_portal.fees_empty_description')"
                                        />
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
                        <span>{{ __('student.parent_portal.view_payment_receipts') }}</span>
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
                                        <i class="icon-base ti tabler-printer me-1"></i> {{ __('student.show.receipt') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state
                            icon="receipt-off"
                            color="secondary"
                            compact
                            :title="__('student.parent_portal.no_payment_receipts')"
                            :description="__('student.parent_portal.receipts_empty_description')"
                        />
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection