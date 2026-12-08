@extends('layouts.tenant')

@section('title', 'Collect Fee')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #11998e 0%, #28c76f 55%, #7ff7c0 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.1); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('tenant.fees.collections.index') }}"
                       class="btn btn-icon rounded-circle flex-shrink-0"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.3); color: #fff;">
                        <i class="icon-base ti tabler-arrow-left fs-5"></i>
                    </a>
                    <div>
                        <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.5rem;">
                            <i class="ti tabler-cash" style="font-size:.85rem;"></i>
                            Cashier Desk
                        </span>
                        <h4 class="mb-1" style="color:#fff; font-weight:700;">Collect Fee / शुल्क संग्रह</h4>
                        <p class="mb-0" style="color:rgba(255,255,255,.85);">Search student, select pending dues or add multiple fee heads in one payment receipt.</p>
                    </div>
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

        {{-- Student Search --}}
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="icon-base ti tabler-user-search me-2 text-primary"></i>
                        Select Student
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6 position-relative">
                            <label class="form-label fw-semibold">Search Student</label>
                            <input type="text" id="studentSearchInput"
                                   class="form-control"
                                   placeholder="Type name or admission number..."
                                   value="{{ $student?->full_name }}">
                            <div id="searchDropdown"
                                 class="list-group position-absolute w-100 shadow-sm"
                                 style="z-index:100; display:none;"></div>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ request()->fullUrlWithQuery(['student_id' => '']) }}"
                               class="btn btn-outline-secondary"
                               id="clearStudentBtn"
                               style="{{ $student ? '' : 'display:none' }}">
                                <i class="icon-base ti tabler-x me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($student)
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
                                @if($student->familyDetail?->father_name)
                                    &nbsp;·&nbsp; Father: {{ $student->familyDetail->father_name }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.fees.collections.ledger', ['student_id' => $student->id]) }}"
                       class="btn btn-sm btn-outline-primary">
                        <i class="icon-base ti tabler-file-text me-1"></i> View Ledger
                    </a>
                </div>
            </div>
        </div>

        {{-- Payment Form --}}
        <div class="col-12">
            <form action="{{ route('tenant.fees.collections.store') }}" method="POST" id="paymentForm">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">

                @include('tenant.fees.collections._payment_form_fields', [
                    'student' => $student,
                    'demands' => $demands,
                    'feeHeads' => $feeHeads,
                    'headDefaultAmounts' => $headDefaultAmounts,
                    'headDefaultPeriods' => $headDefaultPeriods,
                    'submitLabel' => 'Confirm Payment',
                ])
            </form>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
const studentSearchUrl = {{ \Illuminate\Support\Js::from(route('tenant.fees.students.search')) }};
let searchTimer2;
const searchInput2   = document.getElementById('studentSearchInput');
const searchDropdown = document.getElementById('searchDropdown');

if (searchInput2) {
    searchInput2.addEventListener('input', function() {
        clearTimeout(searchTimer2);
        const q = this.value.trim();
        if (q.length < 2) { searchDropdown.style.display = 'none'; return; }

        searchTimer2 = setTimeout(async () => {
            const res  = await fetch(`${studentSearchUrl}?q=${encodeURIComponent(q)}`);
            const data = await res.json();

            searchDropdown.innerHTML = '';
            data.results.forEach(s => {
                const item = document.createElement('a');
                item.href  = `?student_id=${s.id}`;
                item.className = 'list-group-item list-group-item-action small';
                item.textContent = s.text;
                searchDropdown.appendChild(item);
            });
            searchDropdown.style.display = data.results.length ? 'block' : 'none';
        }, 300);
    });
}

document.addEventListener('click', function(e) {
    if (searchDropdown && !searchDropdown.contains(e.target) && e.target !== searchInput2) {
        searchDropdown.style.display = 'none';
    }
});
</script>
@endpush
@endsection
