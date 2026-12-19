@extends('layouts.tenant')

@section('title', __('student.tc.page_title'))

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #c2410c 0%, #ea580c 55%, #f97316 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-certificate" style="font-size:.85rem;"></i>
                        {{ __('student.tc.official_records') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('student.tc.title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">{{ __('student.tc.description') }}</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.students.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('student.tc.students_directory') }}
                    </a>
                    <a href="{{ route('tenant.students.tc.create') }}"
                       class="btn fw-semibold px-3"
                       style="background: #fff; color: #c2410c; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.15);">
                        <i class="ti tabler-plus me-1"></i> {{ __('student.tc.issue_new') }}
                    </a>
                </div>
            </div>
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
                    <label class="form-label small fw-medium">{{ __('student.tc.academic_year') }}</label>
                    <select name="academic_year_id" class="form-select form-select-sm">
                        <option value="">{{ __('student.tc.all_academic_years') }}</option>
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ request('academic_year_id', $activeYear?->id) == $year->id ? 'selected' : '' }}>
                                {{ $year->name }} {{ $year->is_active ? '(Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ __('student.tc.status') }}</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('student.tc.all_statuses') }}</option>
                        <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>{{ __('student.tc.issued') }}</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>{{ __('student.tc.draft') }}</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('student.tc.cancelled') }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ __('student.tc.search') }}</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="{{ __('student.tc.search_placeholder') }}" value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                        <i class="ti tabler-filter me-1"></i> {{ __('student.tc.filter') }}
                    </button>
                    <a href="{{ route('tenant.students.tc.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('student.tc.reset') }}</a>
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
                        <th>{{ __('student.tc.tc_number') }}</th>
                        <th>{{ __('student.tc.student') }}</th>
                        <th>{{ __('student.tc.admission_no') }}</th>
                        <th>{{ __('student.tc.class_left') }}</th>
                        <th>{{ __('student.tc.issue_date') }}</th>
                        <th>{{ __('student.tc.reason_leaving') }}</th>
                        <th>{{ __('student.tc.status') }}</th>
                        <th class="text-center">{{ __('student.tc.actions') }}</th>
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
                                    <span class="fw-semibold">{{ $cert->localized('student_name') }}</span>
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
                                    <span class="badge bg-label-success">{{ __('student.tc.issued') }}</span>
                                @elseif($cert->status === 'cancelled')
                                    <span class="badge bg-label-danger">{{ __('student.tc.cancelled') }}</span>
                                @else
                                    <span class="badge bg-label-secondary">{{ __('student.tc.draft') }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tenant.students.tc.show', $cert) }}" class="btn btn-xs btn-icon btn-outline-primary" title="{{ __('student.tc.view_details') }}">
                                        <i class="ti tabler-eye"></i>
                                    </a>
                                    <a href="{{ route('tenant.students.tc.print', $cert) }}" target="_blank" class="btn btn-xs btn-icon btn-outline-success" title="{{ __('student.tc.print_certificate') }}">
                                        <i class="ti tabler-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <x-empty-state
                                    icon="certificate-off"
                                    color="secondary"
                                    :title="__('student.tc.empty_title')"
                                    :description="__('student.tc.empty_description')"
                                >
                                    <x-slot:action>
                                        <x-button href="{{ route('tenant.students.tc.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill">
                                            {{ __('student.tc.issue_certificate') }}
                                        </x-button>
                                    </x-slot:action>
                                </x-empty-state>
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
