@extends('layouts.tenant')

@section('title', 'Transfer Certificates (TC)')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <span class="text-muted fw-light">Students /</span> Transfer Certificates (TC)
            </h4>
            <p class="text-muted small mb-0">Generate, track, and print official school leaving / transfer certificates.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.students.index') }}" class="btn btn-outline-secondary">
                <i class="ti tabler-arrow-left me-1"></i> Students Directory
            </a>
            <a href="{{ route('tenant.students.tc.create') }}" class="btn btn-primary">
                <i class="ti tabler-certificate me-1"></i> Issue New TC / नया टीसी जारी करें
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4" role="alert">
            <i class="ti tabler-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.students.tc.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Academic Year</label>
                    <select name="academic_year_id" class="form-select form-select-sm">
                        <option value="">All Academic Years</option>
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ request('academic_year_id', $activeYear?->id) == $year->id ? 'selected' : '' }}>
                                {{ $year->name }} {{ $year->is_active ? '(Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>Issued / जारी</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft / ड्राफ्ट</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled / रद्द</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="TC Number, Student Name, or Admission No..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('tenant.students.tc.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Certificates Table --}}
    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>TC Number</th>
                        <th>Student</th>
                        <th>Admission No</th>
                        <th>Class Left</th>
                        <th>Issue Date</th>
                        <th>Reason for Leaving</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($certificates as $cert)
                        <tr>
                            <td>
                                <a href="{{ route('tenant.students.tc.show', $cert) }}" class="fw-bold text-primary">
                                    {{ $cert->tc_number }}
                                </a>
                            </td>
                            <td>
                                <div>
                                    <span class="fw-semibold">{{ $cert->student_name }}</span>
                                    @if($cert->student_name_hi)
                                        <small class="text-muted d-block">{{ $cert->student_name_hi }}</small>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $cert->admission_number }}</td>
                            <td>{{ $cert->class_left }}</td>
                            <td>{{ $cert->issue_date?->format('d M Y') ?? '—' }}</td>
                            <td class="text-truncate" style="max-width: 180px;" title="{{ $cert->reason_for_leaving }}">
                                {{ $cert->reason_for_leaving }}
                            </td>
                            <td>
                                @if($cert->status === 'issued')
                                    <span class="badge bg-label-success">Issued</span>
                                @elseif($cert->status === 'cancelled')
                                    <span class="badge bg-label-danger">Cancelled</span>
                                @else
                                    <span class="badge bg-label-secondary">Draft</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tenant.students.tc.show', $cert) }}" class="btn btn-xs btn-icon btn-outline-primary" title="View Details">
                                        <i class="ti tabler-eye"></i>
                                    </a>
                                    <a href="{{ route('tenant.students.tc.print', $cert) }}" target="_blank" class="btn btn-xs btn-icon btn-outline-success" title="Print Certificate">
                                        <i class="ti tabler-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="ti tabler-certificate-off mb-2" style="font-size: 2.5rem;"></i>
                                    <p class="mb-2">No Transfer Certificates found matching your filters.</p>
                                    <a href="{{ route('tenant.students.tc.create') }}" class="btn btn-sm btn-primary">
                                        Issue a Transfer Certificate
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($certificates->hasPages())
            <div class="card-footer border-top py-2">
                {{ $certificates->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
