@extends('layouts.tenant')

@section('title', 'Edit Fee Receipt — ' . $feeCollection->receipt_number)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 55%, #818cf8 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.1); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                       class="btn btn-icon rounded-circle flex-shrink-0"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); color: #fff;">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.5rem;">
                            <i class="ti tabler-shield-lock" style="font-size:.85rem;"></i>
                            School Admin Only
                        </span>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">
                            Edit Fee Receipt — <span class="font-monospace">{{ $feeCollection->receipt_number }}</span>
                        </h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">
                            Update fee items, amounts, payment mode, or collection date. Demand balances recalculate automatically.
                        </p>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ route('tenant.fees.receipt', $feeCollection) }}"
                       target="_blank"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-printer me-1"></i> View Receipt
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Student Info Banner --}}
        <div class="col-12">
            <div class="alert alert-primary mb-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded-circle bg-primary text-white">
                                {{ strtoupper(substr($student->first_name, 0, 1)) }}
                            </span>
                        </div>
                        <div>
                            <h6 class="mb-0 text-primary fw-bold">{{ $student->full_name }}</h6>
                            <p class="mb-0 small">
                                {{ $student->class_section }} &nbsp;·&nbsp;
                                Admission: {{ $student->admission_number }}
                                &nbsp;·&nbsp;
                                Original Total: <strong>₹{{ number_format($feeCollection->total_amount, 2) }}</strong>
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('tenant.students.show', $student) }}" class="btn btn-sm btn-outline-primary">
                            <i class="icon-base ti tabler-user me-1"></i> Student Profile
                        </a>
                        <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="icon-base ti tabler-file-text me-1"></i> Fee Ledger
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Payment Form --}}
        <div class="col-12">
            <form action="{{ route('tenant.fees.collections.update', $feeCollection) }}" method="POST" id="editPaymentForm">
                @csrf
                @method('PUT')

                @include('tenant.fees.collections._payment_form_fields', [
                    'student' => $student,
                    'demands' => $demands,
                    'feeCollection' => $feeCollection,
                    'existingDemandItems' => $existingDemandItems,
                    'existingExtraItems' => $existingExtraItems,
                    'feeHeads' => $feeHeads,
                    'headDefaultAmounts' => $headDefaultAmounts,
                    'headDefaultPeriods' => $headDefaultPeriods,
                    'submitLabel' => 'Save Changes',
                ])
            </form>
        </div>
    </div>
</div>
@endsection
