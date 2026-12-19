@extends('layouts.tenant')

@section('title', __('student.tc.print_title') . ' - ' . $tc->tc_number)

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
                    <span class="text-muted fw-light">{{ __('student.tc.print_title') }} /</span> {{ $tc->tc_number }}
                </h4>
                @if($tc->status === 'issued')
                    <span class="badge bg-label-success">{{ __('student.tc.issued') }}</span>
                @elseif($tc->status === 'cancelled')
                    <span class="badge bg-label-danger">{{ __('student.tc.cancelled') }}</span>
                @else
                    <span class="badge bg-label-secondary">{{ __('student.tc.draft') }}</span>
                @endif
            </div>
            <p class="text-muted small mb-0 ms-5">
                {{ __('student.tc.issued_for_on', ['student' => $tc->localized('student_name'), 'date' => $tc->issue_date?->format('d M Y')]) }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.students.tc.print', $tc) }}" target="_blank" class="btn btn-primary">
                <i class="ti tabler-printer me-1"></i> {{ __('student.tc.print_certificate') }}
            </a>
            @if($tc->status === 'issued')
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelTcModal">
                    <i class="ti tabler-x me-1"></i> {{ __('student.tc.cancel_tc') }}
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
            <h6 class="alert-heading mb-1"><i class="ti tabler-alert-triangle me-1"></i> {{ __('student.tc.cancel_certificate') }}</h6>
            <p class="mb-0 small"><strong>{{ __('student.tc.reason') }}:</strong> {{ $tc->cancelled_reason ?? __('student.tc.no_reason') }} | <strong>{{ __('student.tc.cancelled_on') }}:</strong> {{ $tc->cancelled_at?->format('d M Y, h:i A') }}</p>
        </div>
    @endif

    {{-- Details Card --}}
    <div class="card mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ __('student.tc.certificate_details') }}</h5>
            <span class="badge bg-label-primary">{{ $tc->academicYear?->name }} {{ __('student.tc.session') }}</span>
        </div>
        <div class="card-body pt-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.tc_number') }}</span>
                    <span class="fw-bold fs-6">{{ $tc->tc_number }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.admission_sr_no') }}</span>
                    <span class="fw-bold">{{ $tc->admission_number }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.date_of_issue_label') }}</span>
                    <span class="fw-bold">{{ $tc->issue_date?->format('d F Y') }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.student_name') }}</span>
                    <span class="fw-semibold">{{ $tc->localized('student_name') }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.father_name') }}</span>
                    <span>{{ $tc->father_name ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.mother_name') }}</span>
                    <span>{{ $tc->mother_name ?? '—' }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.date_of_birth') }}</span>
                    <span>{{ $tc->dob?->format('d M Y') ?? '—' }}</span>
                    @if($tc->dob_words)
                        <small class="text-muted d-block">({{ $tc->dob_words }})</small>
                    @endif
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.nationality_label') }}</span>
                    <span>{{ $tc->nationality }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.category_label') }}</span>
                    <span>{{ $tc->caste_category ?? __('student.admin.general') }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.date_of_first_admission') }}</span>
                    <span>{{ $tc->date_of_admission?->format('d M Y') ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.class_admitted') }}</span>
                    <span>{{ $tc->class_admitted ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.class_last_studied_short') }}</span>
                    <span class="fw-bold text-primary">{{ $tc->class_left }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.annual_exam_last_taken') }}</span>
                    <span>{{ $tc->exam_last_taken ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.exam_result') }}</span>
                    <span class="badge bg-label-info">{{ match($tc->exam_result) {
                        'Passed' => __('student.actions.passed'),
                        'Detained' => __('student.tc.detained'),
                        'Appearing' => __('student.tc.appearing'),
                        'N/A' => __('student.tc.not_applicable'),
                        default => $tc->exam_result ?? __('student.tc.not_applicable'),
                    } }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.promoted_higher_class') }}</span>
                    <span>{{ $tc->promoted_to_class ?? '—' }}</span>
                </div>

                <div class="col-12">
                    <span class="text-muted small d-block">{{ __('student.tc.subjects_studied') }}</span>
                    <span>{{ $tc->subjects_studied ?? '—' }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.fee_paid_up_to') }}</span>
                    <span class="fw-semibold">{{ $tc->fee_paid_up_to_month ?? '—' }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.total_working_days') }}</span>
                    <span>{{ $tc->working_days_total }} {{ __('student.common.days_abbreviation') }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.working_days_present') }}</span>
                    <span>{{ $tc->working_days_present }} {{ __('student.common.days_abbreviation') }}</span>
                </div>

                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.conduct_label') }}</span>
                    <span class="badge bg-label-success">{{ match($tc->general_conduct) {
                        'Exemplary' => __('student.tc.exemplary'),
                        'Good' => __('student.tc.good'),
                        'Satisfactory' => __('student.tc.satisfactory'),
                        default => $tc->general_conduct,
                    } }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.application_date_short') }}</span>
                    <span>{{ $tc->application_date?->format('d M Y') }}</span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small d-block">{{ __('student.tc.reason_leaving') }}</span>
                    <span class="fw-semibold text-danger">{{ $tc->reason_for_leaving }}</span>
                </div>

                @if($tc->remarks)
                <div class="col-12">
                    <span class="text-muted small d-block">{{ __('student.tc.remarks') }}</span>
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
                <h5 class="modal-title text-danger"><i class="ti tabler-alert-triangle me-1"></i> {{ __('student.tc.cancel_modal_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>{{ __('student.tc.confirm_cancel', ['number' => $tc->tc_number]) }}</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ __('student.tc.cancellation_reason') }} <span class="text-danger">*</span></label>
                    <textarea name="cancelled_reason" class="form-control" rows="3" required
                              placeholder="{{ __('student.tc.cancellation_placeholder') }}"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('student.tc.close') }}</button>
                <button type="submit" class="btn btn-danger">{{ __('student.tc.confirm_cancellation') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
