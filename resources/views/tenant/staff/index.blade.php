@php
    use Illuminate\Support\Facades\Storage;

    $currentUser = auth('tenant')->user();
    $isSchoolAdmin = (bool) $currentUser?->isSchoolAdmin();
    $hasStaffAttendanceModule = Helper::hasModule('staff_attendance');
    $canMarkStaffAttendance = $hasStaffAttendanceModule && (bool) $currentUser?->hasPermission('can_mark_staff_attendance');
    $canViewStaffAttendanceReports = $hasStaffAttendanceModule && (bool) $currentUser?->hasPermission('can_view_staff_attendance_reports');
@endphp

@extends('layouts.tenant')

@section('title', 'Staff')

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 55%, #a855f7 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 250px; height: 250px; border-radius: 50%; background: rgba(255,255,255,.08); top: -65px; right: -55px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-users" style="font-size:.85rem;"></i>
                        Staff Management
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Staff / स्टाफ</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Manage all school staff members — teachers, accountants &amp; more.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    @if($canMarkStaffAttendance)
                        <a href="{{ route('tenant.attendance.staff.index') }}"
                           class="btn fw-semibold px-3"
                           style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="ti tabler-id-badge me-1"></i> Staff Attendance
                        </a>
                    @elseif($canViewStaffAttendanceReports)
                        <a href="{{ route('tenant.attendance.reports.staff.monthly') }}"
                           class="btn fw-semibold px-3"
                           style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="ti tabler-report-analytics me-1"></i> Staff Attendance
                        </a>
                    @endif
                    @if(Helper::hasModule('id_cards') && $currentUser?->hasPermission('can_generate_id_cards') && ($isSchoolAdmin || $currentUser?->hasPermission('can_view_staff')))
                        <a href="{{ route('tenant.id-cards.index', ['tab' => 'staff']) }}"
                           class="btn fw-semibold px-3"
                           style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="ti tabler-id me-1"></i> {{ __('id_cards.menu.title') }}
                        </a>
                    @endif
                    @if($isSchoolAdmin)
                        <a href="{{ route('tenant.data-import.index', ['type' => 'staff']) }}"
                           class="btn fw-semibold px-3"
                           style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="ti tabler-database-import me-1"></i> {{ __('data_import.menu.import_staff') }}
                        </a>
                        <a href="{{ route('tenant.staff.create') }}"
                           class="btn fw-bold px-4"
                           style="background: #fff; color: #764ba2; border-radius: .75rem; border: none;">
                            <i class="ti tabler-plus me-1"></i> Add Staff
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-3">
            <div class="card text-center">
                <div class="card-body py-3">
                    <h3 class="fw-bold text-primary mb-1">{{ $staffCounts['total'] }}</h3>
                    <p class="text-muted small mb-0">Total Staff</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card text-center">
                <div class="card-body py-3">
                    <h3 class="fw-bold text-success mb-1">{{ $staffCounts['teaching'] }}</h3>
                    <p class="text-muted small mb-0">Teaching</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card text-center">
                <div class="card-body py-3">
                    <h3 class="fw-bold text-info mb-1">{{ $staffCounts['non_teaching'] }}</h3>
                    <p class="text-muted small mb-0">Non-Teaching</p>
                </div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card text-center">
                <div class="card-body py-3">
                    <h3 class="fw-bold text-warning mb-1">{{ $staffCounts['administrative'] }}</h3>
                    <p class="text-muted small mb-0">Administrative</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.staff.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Search</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="icon-base ti tabler-search"></i>
                            </span>
                            <input type="text" name="search"
                                   class="form-control"
                                   placeholder="Name, Employee Code, Designation..."
                                   value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Staff Type</label>
                        <select name="staff_type" class="form-select">
                            <option value="">All Types</option>
                            @foreach(\App\Models\StaffProfile::typeLabels() as $val => $label)
                                <option value="{{ $val }}"
                                    {{ request('staff_type') == $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All</option>
                            @foreach(['active'=>'Active','inactive'=>'Inactive','on_leave'=>'On Leave','resigned'=>'Resigned'] as $val=>$lbl)
                                <option value="{{ $val }}"
                                    {{ request('status') == $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="icon-base ti tabler-filter me-1"></i> Filter
                            </button>
                            <a href="{{ route('tenant.staff.index') }}"
                               class="btn btn-outline-secondary">
                                <i class="icon-base ti tabler-x"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Staff DataTable --}}
    <div class="card">
        @if($staff->isEmpty())
            <div class="card-header">
                <h5 class="mb-0">
                    All Staff
                    <span class="badge bg-label-primary ms-1">0</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <x-empty-state
                    icon="user-off"
                    color="primary"
                    title="No staff members found."
                >
                    @if($isSchoolAdmin)
                    <x-slot:action>
                        <x-button href="{{ route('tenant.staff.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill">
                            Add First Staff Member
                        </x-button>
                    </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="card-datatable pt-0">
                <table id="staffTable" class="datatables-basic table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Staff Member</th>
                            <th>Type / Designation</th>
                            <th>Department</th>
                            <th>Contact</th>
                            <th>Joining Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Actions</th>
                            <th class="none">Employee Code</th>
                            <th class="none">Email</th>
                            <th class="none">Employment Type</th>
                            <th class="none">Qualification</th>
                            <th class="none">Experience</th>
                            <th class="none">Gender</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staff as $member)
                            @php
                                $typeColors = [
                                    'teaching'       => 'primary',
                                    'non_teaching'   => 'info',
                                    'administrative' => 'warning',
                                ];
                                $statusColors = [
                                    'active'     => 'success',
                                    'inactive'   => 'secondary',
                                    'on_leave'   => 'warning',
                                    'resigned'   => 'danger',
                                    'terminated' => 'dark',
                                ];
                                $employmentLabels = \App\Models\StaffProfile::employmentTypeLabels();
                            @endphp
                            <tr>
                                <td></td>
                                <td data-order="{{ strtolower($member->full_name) }}">
                                    <div class="d-flex align-items-center gap-2">
                                        @if($member->photo)
                                            <img src="{{ Storage::url($member->photo) }}"
                                                 alt="{{ $member->full_name }}"
                                                 class="rounded-circle flex-shrink-0"
                                                 width="36" height="36"
                                                 style="object-fit:cover;">
                                        @else
                                            <div class="avatar avatar-sm flex-shrink-0">
                                                <span class="avatar-initial rounded-circle bg-label-{{ $typeColors[$member->staff_type] ?? 'primary' }}">
                                                    {{ strtoupper(substr($member->first_name, 0, 1)) }}
                                                </span>
                                            </div>
                                        @endif
                                        <div>
                                            <a href="{{ route('tenant.staff.show', $member) }}"
                                               class="fw-semibold text-body d-block">
                                                {{ $member->full_name }}
                                            </a>
                                            @if($member->first_name_hi)
                                                <span class="text-muted small">
                                                    {{ $member->full_name_hi }}
                                                </span>
                                            @endif
                                            <span class="text-muted small d-block">
                                                {{ $member->employee_code }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-label-{{ $typeColors[$member->staff_type] ?? 'secondary' }} d-inline-block mb-1">
                                        {{ \App\Models\StaffProfile::typeLabels()[$member->staff_type] ?? '—' }}
                                    </span>
                                    <div class="text-muted small">
                                        {{ $member->designation ?? '—' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="small">{{ $member->department ?? '—' }}</span>
                                    @if($member->department_hi)
                                        <div class="text-muted small">{{ $member->department_hi }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $member->phone ?? '—' }}
                                    @if($member->email)
                                        <div class="text-muted small">{{ $member->email }}</div>
                                    @endif
                                </td>
                                <td class="small" data-order="{{ $member->joining_date?->timestamp ?? 0 }}">
                                    {{ $member->joining_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-label-{{ $statusColors[$member->status] ?? 'secondary' }}">
                                        {{ ucfirst(str_replace('_', ' ', $member->status)) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('tenant.staff.show', $member) }}"
                                           class="btn btn-sm btn-icon btn-outline-primary"
                                           title="View">
                                            <i class="icon-base ti tabler-eye"></i>
                                        </a>
                                        @if(Helper::hasModule('id_cards') && $currentUser?->hasPermission('can_generate_id_cards') && ($isSchoolAdmin || $currentUser?->hasPermission('can_view_staff')))
                                            <a href="{{ route('tenant.id-cards.staff.print', $member) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-icon btn-outline-dark"
                                               title="{{ __('id_cards.menu.print_id_card') }}">
                                                <i class="icon-base ti tabler-id"></i>
                                            </a>
                                        @endif
                                        @if($isSchoolAdmin)
                                            <a href="{{ route('tenant.staff.edit', $member) }}"
                                               class="btn btn-sm btn-icon btn-outline-warning"
                                               title="Edit">
                                                <i class="icon-base ti tabler-edit"></i>
                                            </a>
                                            <form action="{{ route('tenant.staff.destroy', $member) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Deactivate {{ $member->full_name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-sm btn-icon btn-outline-danger"
                                                        title="Deactivate">
                                                    <i class="icon-base ti tabler-user-off"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $member->employee_code }}</td>
                                <td>{{ $member->email ?? '—' }}</td>
                                <td>{{ $employmentLabels[$member->employment_type] ?? ($member->employment_type ? ucfirst(str_replace('_', ' ', $member->employment_type)) : '—') }}</td>
                                <td>{{ $member->qualification ?? '—' }}</td>
                                <td>{{ $member->experience_years !== null ? $member->experience_years.' '.($member->experience_years === 1 ? 'yr' : 'yrs') : '—' }}</td>
                                <td>{{ $member->gender ? ucfirst($member->gender) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('staffTable');
    if (!tableEl || typeof window.DataTable === 'undefined') {
        return;
    }

    const escapeHtml = (value) => {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const tableTitle = document.createElement('h5');
    tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
    tableTitle.innerHTML = 'All Staff <span class="badge bg-label-primary ms-1">{{ $staff->count() }}</span>';

    new window.DataTable(tableEl, {
        order: [[1, 'asc']],
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        columnDefs: [
            {
                targets: 0,
                className: 'control',
                orderable: false,
                searchable: false,
                responsivePriority: 1
            },
            { targets: 1, responsivePriority: 1 },
            { targets: 2, responsivePriority: 3 },
            { targets: 3, responsivePriority: 5 },
            { targets: 4, responsivePriority: 4 },
            { targets: 5, responsivePriority: 6 },
            { targets: 6, responsivePriority: 2 },
            {
                targets: 7,
                orderable: false,
                searchable: false,
                responsivePriority: 2
            }
        ],
        layout: {
            top2Start: {
                rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3',
                features: [tableTitle]
            },
            topStart: {
                rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                features: [
                    {
                        pageLength: {
                            menu: [10, 25, 50, 100],
                            text: 'Show _MENU_ entries'
                        }
                    }
                ]
            },
            topEnd: {
                search: {
                    placeholder: 'Search staff...'
                }
            },
            bottomStart: {
                rowClass: 'row mx-3 justify-content-between',
                features: ['info']
            },
            bottomEnd: 'paging'
        },
        language: {
            paginate: {
                next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>',
                first: '<i class="icon-base ti tabler-chevrons-left scaleX-n1-rtl icon-18px"></i>',
                last: '<i class="icon-base ti tabler-chevrons-right scaleX-n1-rtl icon-18px"></i>'
            }
        },
        responsive: {
            details: {
                type: 'column',
                target: 0,
                renderer: function (api, rowIdx, columns) {
                    const hiddenCols = columns.filter(function (col) {
                        return col.hidden && col.title !== '';
                    });

                    if (!hiddenCols.length) {
                        return false;
                    }

                    const rowsHtml = hiddenCols
                        .map(function (col) {
                            return `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                <td>${escapeHtml(col.title)}:</td>
                                <td>${col.data}</td>
                            </tr>`;
                        })
                        .join('');

                    const div = document.createElement('div');
                    div.classList.add('table-responsive');
                    const table = document.createElement('table');
                    table.classList.add('table', 'datatables-basic', 'mb-0');
                    const tbody = document.createElement('tbody');
                    tbody.innerHTML = rowsHtml;
                    table.appendChild(tbody);
                    div.appendChild(table);

                    return div;
                }
            }
        },
        initComplete: function () {
            const container = tableEl.closest('.dt-container');
            if (!container) {
                return;
            }
            const elementsToModify = [
                { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-4' },
                { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-4 mb-md-6' },
                { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
            ];

            elementsToModify.forEach(({ selector, classToRemove, classToAdd }) => {
                container.querySelectorAll(selector).forEach((element) => {
                    if (classToRemove) {
                        classToRemove.split(' ').forEach((className) => element.classList.remove(className));
                    }
                    if (classToAdd) {
                        classToAdd.split(' ').forEach((className) => element.classList.add(className));
                    }
                });
            });
        }
    });
});
</script>
@endsection
