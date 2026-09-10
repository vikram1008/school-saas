@extends('layouts.tenant')

@section('title', 'Transfer Certificate - ' . $tc->tc_number)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.students.tc.index') }}" class="btn btn-sm btn-icon btn-outline-secondary">
                    <i class="ti tabler-arrow-left"></i>
                </a>
                <h4 class="fw-bold mb-0">
                    <span class="text-muted fw-light">Transfer Certificate /</span> {{ $tc->tc_number }}
                </h4>
                @if($tc->status === 'issued')
                    <span class="badge bg-label-success">Issued / जारी</span>
                @elseif($tc->status === 'cancelled')
                    <span class="badge bg-label-danger">Cancelled / रद्द</span>
                @else
                    <span class="badge bg-label-secondary">Draft / ड्राफ्ट</span>
                @endif
            </div>
            <p class="text-muted small mb-0 ms-5">
                Issued for <strong>{{ $tc->student_name }}</strong> on {{ $tc->issue_date?->format('d M Y') }}.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.students.tc.print', $tc) }}" target="_blank" class="btn btn-primary">
                <i class="ti tabler-printer me-1"></i> Print Certificate / प्रिंट करें
            </a>
            @if($tc->status === 'issued')
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelTcModal">
                    <i class="ti tabler-x me-1"></i> Cancel TC
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4" role="alert">
            <i class="ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($tc->status === 'cancelled')
        <div class="alert alert-danger mb-4">
            <h6 class="alert-heading mb-1"><i class="ti tabler-alert-triangle me-1"></i> This Certificate has been Cancelled</h6>
            <p class="mb-0 small"><strong>Reason:</strong> {{ $tc->cancelled_reason ?? 'No reason provided' }} | <strong>Cancelled on:</strong> {{ $tc->cancelled_at?->format('d M Y, h:i A') }}</p>
        </div>
    @endif

    {{-- Details Card --}}
    <div class="card mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Certificate Details</h5>
            <span class="badge bg-label-primary">{{ $tc->academicYear?->name }} Session</span>
        </div>
        <div class="card-body pt-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <span class="text-muted small d-block">TC Number</span>
                    <span class="fw-bold fs-6">{{ $tc->tc_number }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Admission / SR No</span>
                    <span class="fw-bold">{{ $tc->admission_number }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Date of Issue</span>
                    <span class="fw-bold">{{ $tc->issue_date?->format('d F Y') }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">Student Name</span>
                    <span class="fw-semibold">{{ $tc->student_name }}</span>
                    @if($tc->student_name_hi)
                        <span class="text-muted small">({{ $tc->student_name_hi }})</span>
                    @endif
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Father's Name</span>
                    <span>{{ $tc->father_name ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Mother's Name</span>
                    <span>{{ $tc->mother_name ?? '—' }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">Date of Birth</span>
                    <span>{{ $tc->dob?->format('d M Y') ?? '—' }}</span>
                    @if($tc->dob_words)
                        <small class="text-muted d-block">({{ $tc->dob_words }})</small>
                    @endif
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Nationality</span>
                    <span>{{ $tc->nationality }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Caste Category</span>
                    <span>{{ $tc->caste_category ?? 'General' }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">Date of First Admission</span>
                    <span>{{ $tc->date_of_admission?->format('d M Y') ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Class Admitted To</span>
                    <span>{{ $tc->class_admitted ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Class Last Studied In</span>
                    <span class="fw-bold text-primary">{{ $tc->class_left }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">Annual Exam Last Taken</span>
                    <span>{{ $tc->exam_last_taken ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Exam Result</span>
                    <span class="badge bg-label-info">{{ $tc->exam_result ?? 'N/A' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Promoted to Higher Class</span>
                    <span>{{ $tc->promoted_to_class ?? '—' }}</span>
                </div>

                <div class="col-12">
                    <span class="text-muted small d-block">Subjects Studied</span>
                    <span>{{ $tc->subjects_studied ?? '—' }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">Fee Paid Up to</span>
                    <span class="fw-semibold">{{ $tc->fee_paid_up_to_month ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Total Working Days</span>
                    <span>{{ $tc->working_days_total }} days</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Working Days Present</span>
                    <span>{{ $tc->working_days_present }} days</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">General Conduct</span>
                    <span class="badge bg-label-success">{{ $tc->general_conduct }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Application Date</span>
                    <span>{{ $tc->application_date?->format('d M Y') }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">Reason for Leaving</span>
                    <span class="fw-semibold text-danger">{{ $tc->reason_for_leaving }}</span>
                </div>

                @if($tc->remarks)
                <div class="col-12">
                    <span class="text-muted small d-block">Remarks</span>
                    <span>{{ $tc->remarks }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>

</div>

{{-- Cancel Modal --}}
@if($tc->status === 'issued')
<div class="modal fade" id="cancelTcModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('tenant.students.tc.cancel', $tc) }}" class="modal-content">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title text-danger"><i class="ti tabler-alert-triangle me-1"></i> Cancel Transfer Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel Transfer Certificate <strong>{{ $tc->tc_number }}</strong>?</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reason for Cancellation <span class="text-danger">*</span></label>
                    <textarea name="cancelled_reason" class="form-control" rows="3" required
                              placeholder="e.g. Issued by mistake, Student re-admitted, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
