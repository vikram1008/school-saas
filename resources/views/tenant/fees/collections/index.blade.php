@extends('layouts.tenant')

@section('title', 'Fee Collection')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #11998e 0%, #28c76f 55%, #7ff7c0 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 260px; height: 260px; border-radius: 50%; background: rgba(255,255,255,.1); top: -70px; right: -60px; pointer-events: none;"></span>
        <span style="position: absolute; width: 150px; height: 150px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -40px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-cash" style="font-size:.85rem;"></i>
                        Finance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Fee Collection / शुल्क संग्रह</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Collect fees, manage demands, and track student payments.</p>
                </div>
                <div class="d-flex gap-2 flex-shrink-0 flex-wrap">
                    @if(auth('tenant')->user()?->hasPermission('can_view_fee_reports'))
                    <a href="{{ route('tenant.fees.metrics.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-chart-area-line me-1"></i> {{ __('fees.nav.metrics_short') }}
                    </a>
                    <a href="{{ route('tenant.fees.reports.index') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-chart-pie me-1"></i> {{ __('fees.nav.reports') }}
                    </a>
                    @endif
                    <a href="{{ route('tenant.fees.collections.export') }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-file-spreadsheet me-1"></i> Export
                    </a>
                    @if(auth('tenant')->user()?->hasPermission('can_manage_fee_setup'))
                    <a href="{{ route('tenant.data-import.index', ['type' => 'fee_balances']) }}"
                       class="btn fw-semibold px-3"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-database-import me-1"></i> {{ __('data_import.menu.import_fee_balances') }}
                    </a>
                    @endif
                    @if(auth('tenant')->user()?->hasPermission('can_collect_fees'))
                    <form action="{{ route('tenant.fees.collections.generate-demands') }}" method="POST"
                          onsubmit="return confirm('Generate fee demands for this month?')">
                        @csrf
                        <button type="submit"
                                class="btn fw-semibold px-3"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="ti tabler-refresh me-1"></i> Generate Demands
                        </button>
                    </form>
                    <a href="{{ route('tenant.fees.collections.create') }}"
                       class="btn fw-semibold px-4"
                       style="background: #fff; color: #11998e; border-radius: .75rem; border: none; font-weight: 700;">
                        <i class="ti tabler-cash me-1"></i> Collect Fee
                    </a>
                    @endif
                </div>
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

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Stats --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="icon-base ti tabler-cash"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-success">Today</span>
                    </div>
                    <h3 class="fw-bold mb-1">₹{{ number_format($stats['total_collected_today']) }}</h3>
                    <p class="text-muted small mb-0">Collected Today</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="icon-base ti tabler-calendar-stats"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-primary">This Month</span>
                    </div>
                    <h3 class="fw-bold mb-1">₹{{ number_format($stats['total_collected_month']) }}</h3>
                    <p class="text-muted small mb-0">Collected This Month</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="icon-base ti tabler-clock-exclamation"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-warning">Pending</span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($stats['pending_demands']) }}</h3>
                    <p class="text-muted small mb-0">Pending Demands</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="icon-base ti tabler-alert-triangle"></i>
                            </span>
                        </div>
                        <span class="badge bg-label-danger">Overdue</span>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($stats['overdue_demands']) }}</h3>
                    <p class="text-muted small mb-0">Overdue Demands</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Quick Search --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="icon-base ti tabler-search me-2 text-primary"></i>
                        Student Ledger
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        Search for a student to view their complete fee ledger.
                    </p>
                    <form action="{{ route('tenant.fees.collections.ledger') }}" method="GET">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Search Student</label>
                            <input type="text" name="q" id="studentSearch"
                                   class="form-control"
                                   placeholder="Name or Admission No...">
                            <input type="hidden" name="student_id" id="selectedStudentId">
                        </div>
                        <div id="searchResults" class="mb-3" style="display:none;">
                            <div class="list-group" id="searchResultsList"></div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="icon-base ti tabler-eye me-1"></i>
                            View Ledger
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Recent Collections --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="icon-base ti tabler-receipt me-2 text-success"></i>
                        Recent Collections
                    </h5>
                    <a href="{{ route('tenant.fees.collections.export') }}" class="btn btn-sm btn-outline-success">
                        <i class="icon-base ti tabler-file-spreadsheet me-1"></i>
                        Export Excel
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Receipt</th>
                                <th>Student</th>
                                <th>Mode</th>
                                <th class="text-end">Amount</th>
                                <th>Date</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentCollections as $collection)
                                @php
                                    $modeColors = [
                                        'cash'          => 'success',
                                        'upi'           => 'primary',
                                        'bank_transfer' => 'info',
                                        'cheque'        => 'warning',
                                        'dd'            => 'warning',
                                        'online'        => 'primary',
                                    ];
                                @endphp
                                <tr>
                                    <td>
                                        <span class="fw-semibold small font-monospace">
                                            {{ $collection->receipt_number }}
                                        </span>
                                    </td>
                                    <td>
                                        <p class="fw-semibold mb-0 small">
                                            {{ $collection->student?->full_name }}
                                        </p>
                                        <p class="text-muted small mb-0">
                                            {{ $collection->student?->class_section }}
                                        </p>
                                    </td>
                                    <td>
                                        <span class="badge bg-label-{{ $modeColors[$collection->payment_mode] ?? 'secondary' }}">
                                            {{ strtoupper($collection->payment_mode) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        ₹{{ number_format($collection->total_amount) }}
                                    </td>
                                    <td class="small text-muted">
                                        {{ $collection->collection_date->format('d M Y') }}
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('tenant.fees.receipt', $collection) }}"
                                               class="btn btn-sm btn-icon btn-outline-primary"
                                               title="View Receipt" target="_blank">
                                                <i class="icon-base ti tabler-receipt"></i>
                                            </a>
                                            @if(auth('tenant')->user()?->isSchoolAdmin())
                                                <a href="{{ route('tenant.fees.collections.edit', $collection) }}"
                                                   class="btn btn-sm btn-icon btn-outline-warning"
                                                   title="Edit Fee Receipt">
                                                    <i class="icon-base ti tabler-edit"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-0">
                                        <x-empty-state
                                            icon="cash-off"
                                            color="secondary"
                                            compact
                                            title="No collections yet."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
let searchTimer;
const searchInput    = document.getElementById('studentSearch');
const searchResults  = document.getElementById('searchResults');
const resultsList    = document.getElementById('searchResultsList');
const selectedIdInput = document.getElementById('selectedStudentId');

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (q.length < 2) { searchResults.style.display = 'none'; return; }

    searchTimer = setTimeout(async () => {
        const res  = await fetch(`{{ route('tenant.fees.students.search') }}?q=${encodeURIComponent(q)}`);
        const data = await res.json();

        resultsList.innerHTML = '';
        if (data.results.length === 0) {
            resultsList.innerHTML = '<div class="list-group-item text-muted small">No students found.</div>';
        } else {
            data.results.forEach(s => {
                const item = document.createElement('button');
                item.type  = 'button';
                item.className = 'list-group-item list-group-item-action small';
                item.textContent = s.text;
                item.addEventListener('click', () => {
                    searchInput.value    = s.text;
                    selectedIdInput.value = s.id;
                    searchResults.style.display = 'none';
                });
                resultsList.appendChild(item);
            });
        }
        searchResults.style.display = 'block';
    }, 300);
});

document.addEventListener('click', function(e) {
    if (!searchResults.contains(e.target) && e.target !== searchInput) {
        searchResults.style.display = 'none';
    }
});
</script>
@endpush

@endsection