@extends('layouts.tenant')

@section('title', 'Fee Structure')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1565c0 0%, #1976d2 55%, #42a5f5 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.08); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-report-money" style="font-size:.85rem;"></i>
                        Finance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Fee Structure / शुल्क संरचना</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">
                        @if($activeYear)
                            Active Year: <strong>{{ $activeYear->name }}</strong> &mdash; define class-wise fee structures.
                        @else
                            <span style="color:rgba(255,230,0,.95); font-weight:600;">No active academic year configured.</span>
                        @endif
                    </p>
                </div>
                @if($activeYear)
                <button type="button"
                        class="btn fw-bold px-4 flex-shrink-0"
                        style="background: #fff; color: #1565c0; border-radius: .75rem; border: none;"
                        data-bs-toggle="modal" data-bs-target="#addStructureModal">
                    <i class="ti tabler-plus me-1"></i> Add Fee Structure
                </button>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(!$activeYear)
        <div class="card">
            <div class="card-body p-0">
                <x-empty-state
                    icon="calendar-off"
                    color="warning"
                    title="No Active Academic Year"
                    description="Please set an active academic year first."
                >
                    @if(auth('tenant')->user()?->isSchoolAdmin())
                    <x-slot:action>
                        <x-button href="{{ route('tenant.academic-years.index') }}" variant="primary" icon="calendar" class="rounded-pill">
                            Manage Academic Years
                        </x-button>
                    </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        </div>
    @else
        @forelse($classes as $class)
            @php $classStructures = $structures->get($class->id, collect()); @endphp
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold">{{ $class->name }}</h5>
                        <small class="text-muted">
                            {{ $classStructures->count() }} fee heads configured
                        </small>
                    </div>
                    <div class="text-end">
                        <p class="text-muted small mb-0">Total Monthly</p>
                        <h6 class="fw-bold text-success mb-0">
                            ₹{{ number_format($classStructures->where('feeHead.frequency', 'monthly')->sum('amount')) }}
                        </h6>
                    </div>
                </div>
                @if($classStructures->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Fee Head</th>
                                    <th>Frequency</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-center">Due Day</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($classStructures as $structure)
                                    <tr>
                                        <td>
                                            <p class="fw-semibold mb-0 small">
                                                {{ $structure->feeHead->name }}
                                            </p>
                                            @if($structure->feeHead->name_hi)
                                                <p class="text-muted mb-0" style="font-size:11px">
                                                    {{ $structure->feeHead->name_hi }}
                                                </p>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-label-secondary small">
                                                {{ \App\Models\FeeHead::frequencyLabels()[$structure->feeHead->frequency] ?? '' }}
                                            </span>
                                        </td>
                                        <td class="text-end fw-bold text-primary">
                                            ₹{{ number_format($structure->amount) }}
                                        </td>
                                        <td class="text-center text-muted small">
                                            {{ $structure->due_day }}{{ in_array($structure->due_day, [1,21,31]) ? 'st' : (in_array($structure->due_day, [2,22]) ? 'nd' : (in_array($structure->due_day, [3,23]) ? 'rd' : 'th')) }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-label-{{ $structure->is_active ? 'success' : 'secondary' }}">
                                                {{ $structure->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <form action="{{ route('tenant.fees.structures.destroy', $structure) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Remove this fee structure?')">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-sm btn-icon btn-outline-danger">
                                                    <i class="icon-base ti tabler-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body text-center py-3">
                        <p class="text-muted small mb-0">
                            No fee structure defined for this class.
                        </p>
                    </div>
                @endif
            </div>
        @empty
            <div class="card">
                <div class="card-body p-0">
                    <x-empty-state
                        icon="layout-grid-remove"
                        color="secondary"
                        title="No classes found for active academic year."
                    />
                </div>
            </div>
        @endforelse
    @endif

</div>

{{-- Add Structure Modal --}}
@if($activeYear)
<div class="modal fade" id="addStructureModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.fees.structures.store') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear->id }}">
                <div class="modal-header">
                    <h5 class="modal-title">Add Fee Structure</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                Class <span class="text-danger">*</span>
                            </label>
                            <select name="class_id" class="form-select" required>
                                <option value="">Select Class</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                Fee Head <span class="text-danger">*</span>
                            </label>
                            <select name="fee_head_id" class="form-select" required>
                                <option value="">Select Fee Head</option>
                                @foreach($feeHeads as $head)
                                    <option value="{{ $head->id }}">
                                        {{ $head->name }}
                                        ({{ \App\Models\FeeHead::frequencyLabels()[$head->frequency] ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                Amount (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" name="amount" class="form-control"
                                       placeholder="0.00" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">
                                Due Day <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="due_day" class="form-control"
                                   value="10" min="1" max="28"
                                   placeholder="Day of month (1-28)" required>
                            <div class="form-text">Day of month when fee is due.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notes</label>
                            <input type="text" name="notes" class="form-control"
                                   placeholder="Optional note...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-base ti tabler-plus me-1"></i> Save Structure
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection