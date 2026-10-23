@extends('layouts.tenant')

@section('title', 'Fee Concessions & Overrides')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #14b8a6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-discount-2" style="font-size:.85rem;"></i>
                        Concessions & Scholarships
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Fee Concessions & Overrides / छूट एवं विशेष शुल्क</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Manage special fee discounts, sibling concessions, scholarships, and custom student rates.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('tenant.fees.structures.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-receipt-2 me-1"></i> Fee Structures
                    </a>
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: #fff; color: #0f766e; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);"
                            data-bs-toggle="modal" data-bs-target="#addOverrideModal">
                        <i class="ti tabler-plus me-1"></i> Add Concession
                    </button>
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

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.fees.overrides.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Academic Year</label>
                    <select name="academic_year_id" class="form-select form-select-sm">
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}" {{ $yearId == $year->id ? 'selected' : '' }}>
                                {{ $year->name }} {{ $year->is_active ? '(Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Fee Head</label>
                    <select name="fee_head_id" class="form-select form-select-sm">
                        <option value="">All Fee Heads</option>
                        @foreach($feeHeads as $head)
                            <option value="{{ $head->id }}" {{ $feeHeadId == $head->id ? 'selected' : '' }}>
                                {{ $head->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">Search Student</label>
                    <input type="text" name="search" class="form-select form-select-sm"
                           placeholder="Name or Admission No..." value="{{ $search }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('tenant.fees.overrides.index') }}" class="btn btn-sm btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Overrides Table --}}
    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Class & Section</th>
                        <th>Fee Head</th>
                        <th>Academic Year</th>
                        <th>Override Amount</th>
                        <th>Reason / Concession Type</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($overrides as $item)
                        <tr>
                            <td>
                                <strong class="d-block">{{ $item->student?->first_name }} {{ $item->student?->last_name }}</strong>
                                <small class="text-muted">Adm: {{ $item->student?->admission_number }}</small>
                            </td>
                            <td>
                                <span class="badge bg-label-info">
                                    {{ $item->student?->class?->name ?? '—' }} {{ $item->student?->section?->name ? '('.$item->student->section->name.')' : '' }}
                                </span>
                            </td>
                            <td><span class="fw-medium">{{ $item->feeHead?->name ?? '—' }}</span></td>
                            <td class="small">{{ $academicYears->firstWhere('id', $item->academic_year_id)?->name ?? '—' }}</td>
                            <td>
                                <strong class="text-success fs-6">₹{{ number_format($item->amount, 2) }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-label-primary">{{ $item->reason }}</span>
                            </td>
                            <td class="text-center">
                                <form method="POST" action="{{ route('tenant.fees.overrides.destroy', $item->id) }}"
                                      onsubmit="return confirm('Remove this fee concession?')" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete Override">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="avatar avatar-xl bg-label-secondary mx-auto mb-3">
                                    <i class="icon-base ti tabler-receipt-refund fs-1"></i>
                                </div>
                                <h6 class="mb-1">No Fee Concessions or Overrides / कोई शुल्क छूट नहीं मिली</h6>
                                <p class="text-muted small mb-3 mx-auto" style="max-width: 440px;">
                                    No custom fee discounts, staff child concessions, or RTE scholarships have been configured for this filter.
                                </p>
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addOverrideModal">
                                    <i class="icon-base ti tabler-plus me-1"></i> Add Concession / छूट जोड़ें
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($overrides->hasPages())
            <div class="card-footer py-3">
                {{ $overrides->links() }}
            </div>
        @endif
    </div>

</div>

{{-- Add Override Modal --}}
<div class="modal fade" id="addOverrideModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('tenant.fees.overrides.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Student Fee Concession / Override</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Academic Session <span class="text-danger">*</span></label>
                        <select name="academic_year_id" class="form-select" required>
                            @foreach($academicYears as $year)
                                <option value="{{ $year->id }}" {{ $activeYear?->id == $year->id ? 'selected' : '' }}>
                                    {{ $year->name }} {{ $year->is_active ? '(Active)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Search & Select Student <span class="text-danger">*</span></label>
                        <input type="text" class="form-control mb-2" id="student_search_input"
                               placeholder="Type student name or admission number...">
                        <select name="student_profile_id" id="student_select_box" class="form-select" size="4" required>
                            <option value="" disabled>Search above to populate students...</option>
                        </select>
                        <small class="text-muted">Type at least 2 characters to search active students.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fee Head <span class="text-danger">*</span></label>
                        <select name="fee_head_id" class="form-select" required>
                            <option value="">-- Select Fee Head --</option>
                            @foreach($feeHeads as $head)
                                <option value="{{ $head->id }}">{{ $head->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Override Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0" required
                               placeholder="e.g. 500.00 (Enter 0 for 100% scholarship)">
                        <small class="text-muted">This specific student will be billed this amount instead of the standard class fee structure.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Reason / Scholarship Category <span class="text-danger">*</span></label>
                        <input type="text" name="reason" class="form-control" list="reasonSuggestions" required
                               placeholder="e.g. Merit Scholarship, Staff Ward, Sibling Concession">
                        <datalist id="reasonSuggestions">
                            <option value="Merit Scholarship / मेधावी छात्रवृत्ति">
                            <option value="Staff Ward Concession / स्टाफ छूट">
                            <option value="Sibling Concession / सहोदर छूट">
                            <option value="BPL / EWS Scholarship / ईडब्ल्यूएस">
                            <option value="Sports Concession / खेल कोटा">
                            <option value="Special Management Approval">
                        </datalist>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Concession</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('student_search_input');
    const selectBox = document.getElementById('student_select_box');
    let debounceTimer;

    if (searchInput && selectBox) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();

            if (query.length < 2) {
                selectBox.innerHTML = '<option value="" disabled>Type at least 2 characters...</option>';
                return;
            }

            debounceTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('tenant.fees.overrides.search-students') }}?q=${encodeURIComponent(query)}`);
                    if (res.ok) {
                        const items = await res.json();
                        selectBox.innerHTML = '';
                        if (items.length === 0) {
                            selectBox.innerHTML = '<option value="" disabled>No students found.</option>';
                        } else {
                            items.forEach((item, idx) => {
                                const opt = document.createElement('option');
                                opt.value = item.id;
                                opt.textContent = item.text;
                                if (idx === 0) opt.selected = true;
                                selectBox.appendChild(opt);
                            });
                        }
                    }
                } catch(e) {
                    console.error(e);
                }
            }, 300);
        });
    }
});
</script>
@endpush
@endsection
