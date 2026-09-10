@extends('layouts.tenant')

@section('title', 'Fees - ' . $student->first_name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <span class="text-muted fw-light">Student Portal /</span> Fees & Receipts
            </h4>
            <p class="text-muted small mb-0">{{ $student->first_name }} {{ $student->last_name }} ({{ $student->admission_number }})</p>
        </div>
        <a href="{{ route('tenant.student.dashboard') }}" class="btn btn-sm btn-outline-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    {{-- Fee Demands --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Fee Demands & Invoices</h5>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fee Head</th>
                        <th>Period</th>
                        <th>Due Date</th>
                        <th>Amount Due</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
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
                            <td class="fw-medium">{{ $demand->feeHead?->name ?? 'Fee Head' }}</td>
                            <td>{{ $demand->period_label }}</td>
                            <td>{{ $demand->due_date?->format('d M Y') }}</td>
                            <td>₹{{ number_format($demand->amount_due, 2) }}</td>
                            <td class="text-success">₹{{ number_format($demand->amount_paid, 2) }}</td>
                            <td class="fw-bold {{ $demand->balance > 0 ? 'text-danger' : 'text-muted' }}">
                                ₹{{ number_format($demand->balance, 2) }}
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $statusColor }} text-capitalize">
                                    {{ $demand->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No fee demands on record.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Payment Receipts --}}
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Payment History & Receipts</h5>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Receipt No</th>
                        <th>Date</th>
                        <th>Payment Mode</th>
                        <th>Amount</th>
                        <th>Transaction Ref</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($collections as $col)
                        <tr>
                            <td class="fw-medium">{{ $col->receipt_number }}</td>
                            <td>{{ $col->collection_date?->format('d M Y') }}</td>
                            <td><span class="badge bg-label-secondary text-capitalize">{{ $col->payment_mode }}</span></td>
                            <td class="fw-bold text-success">₹{{ number_format($col->total_amount, 2) }}</td>
                            <td class="small text-muted">{{ $col->transaction_ref ?? '—' }}</td>
                            <td>
                                <a href="{{ route('tenant.fees.collections.receipt', $col->id) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                    <i class="ti tabler-printer me-1"></i> Receipt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No payment receipts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
