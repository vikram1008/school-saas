@extends('layouts.tenant')

@section('title', __('homework.hero.title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    .homework-dt.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    .homework-dt > tbody > tr.child > td.child {
        padding: 0.75rem 1rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    .homework-dt > tbody > tr.child .homework-dtr-table td {
        padding: 0.45rem 0.25rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .homework-dt > tbody > tr.child .homework-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    .homework-dt > tbody > tr.child .homework-dtr-label {
        width: 38%;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.75rem !important;
    }

    @media (max-width: 575.98px) {
        .card-datatable .dt-search {
            width: 100%;
        }

        .card-datatable .dt-search label {
            display: flex;
            align-items: center;
            width: 100%;
            gap: 0.5rem;
        }

        .card-datatable .dt-search .form-control {
            flex: 1 1 auto;
            min-width: 0;
            margin-inline-start: 0 !important;
        }
    }

    .hw-work-cell {
        max-width: 280px;
    }

    .hw-title-clamp {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.35;
        word-break: break-word;
    }

    .hw-desc-clamp {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <x-hero-banner
        :title="__('homework.hero.title')"
        :subtitle="$canManage ? __('homework.hero.subtitle_manage') : __('homework.hero.subtitle_view')"
        :badge="$canManage ? __('homework.hero.badge_manage') : __('homework.hero.badge_view')"
        badgeIcon="notebook"
        gradient="info"
    >
        @if($canManage)
            <x-slot:actions>
                <a href="{{ route('tenant.homework.create') }}"
                   class="btn fw-semibold px-4"
                   style="background: #fff; color: #0369a1; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.12);">
                    <i class="ti tabler-plus me-1"></i> {{ __('homework.actions.post_work') }}
                </a>
            </x-slot:actions>
        @endif
    </x-hero-banner>

    @if(session('success'))
        <x-alert color="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <x-stat-card
                :title="__('homework.stats.total')"
                :value="$stats['total']"
                icon="notebook"
                color="primary"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                :title="__('homework.stats.homework')"
                :value="$stats['homework']"
                icon="home-edit"
                color="warning"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                :title="__('homework.stats.classwork')"
                :value="$stats['classwork']"
                icon="chalkboard"
                color="info"
            />
        </div>
        <div class="col-6 col-md-3">
            <x-stat-card
                :title="__('homework.stats.checked')"
                :value="$stats['checked']"
                icon="circle-check"
                color="success"
            />
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.homework.index') }}" class="row g-3 align-items-end" id="homeworkFilterForm">
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <label class="form-label app-form-label">{{ __('homework.filters.view') }}</label>
                    <select name="view" class="form-select" id="hwFilterView">
                        <option value="all" {{ $viewMode === 'all' ? 'selected' : '' }}>{{ __('homework.filters.all_dates') }}</option>
                        <option value="daily" {{ $viewMode === 'daily' ? 'selected' : '' }}>{{ __('homework.filters.daily') }}</option>
                        <option value="weekly" {{ $viewMode === 'weekly' ? 'selected' : '' }}>{{ __('homework.filters.weekly') }}</option>
                    </select>
                </div>

                <div class="col-xl-2 col-md-4 col-sm-6">
                    <label class="form-label app-form-label">{{ __('homework.filters.type') }}</label>
                    <select name="type" class="form-select">
                        <option value="">{{ __('homework.filters.all_types') }}</option>
                        <option value="homework" {{ request('type') === 'homework' ? 'selected' : '' }}>{{ __('homework.types.homework') }}</option>
                        <option value="classwork" {{ request('type') === 'classwork' ? 'selected' : '' }}>{{ __('homework.types.classwork') }}</option>
                    </select>
                </div>

                <div class="col-xl-3 col-md-4 col-sm-6">
                    <label class="form-label app-form-label">{{ __('homework.filters.class') }}</label>
                    <select name="class_id" class="form-select" id="hwFilterClass">
                        <option value="">{{ __('homework.filters.all_classes') }}</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ (int) $classId === (int) $class->id ? 'selected' : '' }}>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-2 col-md-4 col-sm-6">
                    <label class="form-label app-form-label">{{ __('homework.filters.section') }}</label>
                    <select name="section_id" class="form-select" id="hwFilterSection">
                        <option value="">{{ __('homework.filters.all_sections') }}</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" {{ (int) $sectionId === (int) $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-3 col-md-4 col-sm-6">
                    <label class="form-label app-form-label">{{ __('homework.filters.subject') }}</label>
                    <select name="subject" class="form-select" id="hwFilterSubject">
                        <option value="">{{ __('homework.filters.all_subjects') }}</option>
                        @foreach($subjects as $subj)
                            <option value="{{ $subj['subject_name'] }}" {{ mb_strtolower(trim((string) request('subject'))) === mb_strtolower(trim($subj['subject_name'])) ? 'selected' : '' }}>
                                {{ $subj['subject_name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-3 col-md-4 col-sm-6" id="hwDateSingleGroup" style="{{ $viewMode === 'all' ? 'display:none;' : '' }}">
                    <x-date-picker
                        name="date"
                        id="hwFilterDate"
                        :label="__('homework.filters.date')"
                        :value="request('date', $referenceDate->toDateString())"
                        :placeholder="__('homework.filters.select_date')"
                    />
                </div>

                <div class="col-xl-3 col-md-4 col-sm-6" id="hwDateRangeFrom" style="{{ $viewMode !== 'all' ? 'display:none;' : '' }}">
                    <x-date-picker
                        name="date_from"
                        id="hwFilterDateFrom"
                        :label="__('homework.filters.date_from')"
                        :value="request('date_from')"
                        :placeholder="__('homework.filters.select_date')"
                    />
                </div>

                <div class="col-xl-3 col-md-4 col-sm-6" id="hwDateRangeTo" style="{{ $viewMode !== 'all' ? 'display:none;' : '' }}">
                    <x-date-picker
                        name="date_to"
                        id="hwFilterDateTo"
                        :label="__('homework.filters.date_to')"
                        :value="request('date_to')"
                        :placeholder="__('homework.filters.select_date')"
                    />
                </div>

                <div class="col-xl-3 col-md-6 col-sm-12">
                    <label class="form-label app-form-label">{{ __('homework.filters.search') }}</label>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="{{ __('homework.filters.search_placeholder') }}">
                </div>

                <div class="col-xl-3 col-md-6 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-filter me-1"></i> {{ __('homework.filters.apply') }}
                    </button>
                    <a href="{{ route('tenant.homework.index') }}" class="btn btn-label-secondary">
                        <i class="ti tabler-refresh me-1"></i> {{ __('homework.filters.reset') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Homework DataTable --}}
    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="homeworkTable" class="datatables-basic table table-hover align-middle mb-0 homework-dt">
                <thead>
                    <tr>
                        <th class="control"></th>
                        <th>{{ __('homework.table.col_work') }}</th>
                        <th>{{ __('homework.table.col_type') }}</th>
                        <th>{{ __('homework.table.col_class') }}</th>
                        <th>{{ __('homework.table.col_subject') }}</th>
                        <th>{{ __('homework.table.col_work_date') }}</th>
                        <th>{{ __('homework.table.col_due_date') }}</th>
                        <th class="text-center">{{ __('homework.table.col_attachments') }}</th>
                        <th class="text-center">{{ __('homework.table.col_completion') }}</th>
                        <th class="text-center">{{ __('homework.table.col_status') }}</th>
                        <th class="text-end">{{ __('homework.table.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($homeworks as $hw)
                        <tr>
                            <td class="control"></td>
                            <td>
                                <div class="hw-work-cell">
                                    <a href="{{ route('tenant.homework.show', $hw) }}" class="fw-semibold text-heading text-decoration-none hw-title-clamp" title="{{ $hw->title }}">
                                        {{ $hw->title }}
                                    </a>
                                    @if($hw->description)
                                        <div class="text-muted small mt-1 hw-desc-clamp" title="{{ strip_tags($hw->description) }}">{{ strip_tags($hw->description) }}</div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $hw->type === 'classwork' ? 'info' : 'primary' }} rounded-pill">
                                    <i class="ti {{ $hw->type === 'classwork' ? 'tabler-chalkboard' : 'tabler-notebook' }} me-1"></i>
                                    {{ $hw->type === 'classwork' ? __('homework.types.classwork') : __('homework.types.homework') }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-medium text-heading">{{ $hw->class?->name ?? '—' }}</span>
                                <span class="text-muted small d-block">{{ $hw->section?->name ? $hw->section->name : __('homework.statuses.all_sections') }}</span>
                            </td>
                            <td>
                                <span class="badge bg-label-secondary">{{ $hw->subject_name }}</span>
                            </td>
                            <td class="small text-nowrap" data-order="{{ $hw->work_date?->toDateString() }}">
                                {{ $hw->work_date?->format('d M Y') }}
                            </td>
                            <td class="small text-nowrap" data-order="{{ $hw->due_date?->toDateString() ?? '9999-12-31' }}">
                                @if($hw->due_date)
                                    <span class="{{ $hw->isDueSoonOrOverdue() ? 'text-danger fw-semibold' : '' }}">
                                        {{ $hw->due_date->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($hw->attachments_count > 0)
                                    <span class="badge bg-label-dark rounded-pill">
                                        <i class="ti tabler-paperclip me-1"></i>{{ $hw->attachments_count }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center small">
                                <span class="badge bg-label-success">{{ __('homework.table.checked_badge', ['count' => $hw->checked_count]) }}</span>
                                <span class="text-muted d-block mt-1" style="font-size: .72rem;">{{ __('homework.table.submitted_plus', ['count' => $hw->submitted_count]) }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $hw->is_published ? 'success' : 'warning' }}">
                                    {{ $hw->is_published ? __('homework.statuses.published') : __('homework.statuses.draft') }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tenant.homework.show', $hw) }}" class="btn btn-sm btn-icon btn-label-primary" title="{{ __('homework.actions.view_review') }}">
                                        <i class="ti tabler-eye"></i>
                                    </a>
                                    @if($canManage)
                                        <a href="{{ route('tenant.homework.edit', $hw) }}" class="btn btn-sm btn-icon btn-label-secondary" title="{{ __('homework.actions.edit') }}">
                                            <i class="ti tabler-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('tenant.homework.destroy', $hw) }}" class="d-inline" onsubmit="return confirm(@json(__('homework.actions.confirm_delete')));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger" title="{{ __('homework.actions.delete') }}">
                                                <i class="ti tabler-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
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
document.addEventListener('DOMContentLoaded', () => {
    const viewEl = document.getElementById('hwFilterView');
    const singleGroup = document.getElementById('hwDateSingleGroup');
    const rangeFrom = document.getElementById('hwDateRangeFrom');
    const rangeTo = document.getElementById('hwDateRangeTo');
    const classEl = document.getElementById('hwFilterClass');
    const sectionEl = document.getElementById('hwFilterSection');
    const subjectEl = document.getElementById('hwFilterSubject');

    if (viewEl) {
        viewEl.addEventListener('change', () => {
            const isAll = viewEl.value === 'all';
            singleGroup.style.display = isAll ? 'none' : '';
            rangeFrom.style.display = isAll ? '' : 'none';
            rangeTo.style.display = isAll ? '' : 'none';
        });
    }

    async function refreshMetadata() {
        const classId = classEl?.value || '';
        const sectionId = sectionEl?.value || '';
        if (!classId) {
            sectionEl.innerHTML = `<option value="">${@json(__('homework.filters.all_sections'))}</option>`;
            subjectEl.innerHTML = `<option value="">${@json(__('homework.filters.all_subjects'))}</option>`;
            return;
        }
        const url = new URL(@json(route('tenant.homework.metadata')), window.location.origin);
        url.searchParams.set('class_id', classId);
        if (sectionId) url.searchParams.set('section_id', sectionId);
        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();

        const prevSec = sectionEl.value;
        sectionEl.innerHTML = `<option value="">${@json(__('homework.filters.all_sections'))}</option>`;
        (data.sections || []).forEach(sec => {
            const opt = document.createElement('option');
            opt.value = sec.id;
            opt.textContent = sec.name;
            if (String(sec.id) === String(prevSec)) opt.selected = true;
            sectionEl.appendChild(opt);
        });

        const prevSubj = subjectEl.value;
        subjectEl.innerHTML = `<option value="">${@json(__('homework.filters.all_subjects'))}</option>`;
        (data.subjects || []).forEach(subj => {
            const opt = document.createElement('option');
            opt.value = subj.subject_name;
            opt.textContent = subj.subject_name;
            if (subj.subject_name.toLowerCase() === prevSubj.toLowerCase()) opt.selected = true;
            subjectEl.appendChild(opt);
        });
    }

    classEl?.addEventListener('change', () => {
        if (sectionEl) sectionEl.value = '';
        refreshMetadata();
    });
    sectionEl?.addEventListener('change', refreshMetadata);

    const tableEl = document.getElementById('homeworkTable');
    if (tableEl && typeof window.DataTable !== 'undefined') {
        const escapeHtml = (value) => {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        };

        const tableTitle = document.createElement('h5');
        tableTitle.classList.add('card-title', 'mb-0', 'text-md-start', 'text-center', 'pb-md-0', 'pb-2');
        tableTitle.innerHTML = @json(__('homework.table.title')) + ' <span class="badge bg-label-primary ms-1">' + @json($homeworks->count()) + '</span>';

        const emptyDesc = @json($canManage ? __('homework.table.empty_manage') : __('homework.table.empty_view'));
        const emptyStateHtml = `
            <div class="text-center py-5">
                <span class="avatar avatar-lg bg-label-primary rounded-circle mb-3 d-inline-flex align-items-center justify-content-center">
                    <i class="ti tabler-notebook-off fs-2"></i>
                </span>
                <h6 class="fw-bold mb-1">${escapeHtml(@json(__('homework.table.empty_title')))}</h6>
                <p class="text-muted small mb-0">${escapeHtml(emptyDesc)}</p>
            </div>
        `;

        new window.DataTable(tableEl, {
            order: [[5, 'desc']],
            pageLength: 15,
            lengthMenu: [10, 15, 25, 50, 100],
            columnDefs: [
                { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
                { targets: 1, responsivePriority: 1 },
                { targets: 2, responsivePriority: 5 },
                { targets: 3, responsivePriority: 3 },
                { targets: 4, responsivePriority: 4 },
                { targets: 5, responsivePriority: 6 },
                { targets: 6, responsivePriority: 7 },
                { targets: 7, orderable: false, searchable: false, responsivePriority: 9 },
                { targets: 8, orderable: false, responsivePriority: 8 },
                { targets: 9, responsivePriority: 10 },
                { targets: 10, orderable: false, searchable: false, responsivePriority: 2 }
            ],
            layout: {
                top2Start: {
                    rowClass: 'row card-header flex-column flex-md-row border-bottom mx-0 px-3 py-3',
                    features: [tableTitle]
                },
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom',
                    features: [
                        {
                            pageLength: {
                                menu: [10, 15, 25, 50, 100],
                                text: @json(__('homework.table.show_entries'))
                            }
                        }
                    ]
                },
                topEnd: {
                    search: {
                        placeholder: @json(__('homework.table.quick_search'))
                    }
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                emptyTable: emptyStateHtml,
                zeroRecords: emptyStateHtml,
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
                        const hiddenCols = columns.filter(col => col.hidden && col.title !== '');
                        if (!hiddenCols.length) return false;

                        const rowsHtml = hiddenCols.map(col => `
                            <tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                                <td class="homework-dtr-label">${escapeHtml(col.title)}</td>
                                <td>${col.data}</td>
                            </tr>
                        `).join('');

                        const wrapper = document.createElement('div');
                        const table = document.createElement('table');
                        table.className = 'table table-sm table-borderless homework-dtr-table mb-0';
                        const tbody = document.createElement('tbody');
                        tbody.innerHTML = rowsHtml;
                        table.appendChild(tbody);
                        wrapper.appendChild(table);
                        return wrapper;
                    }
                }
            },
            initComplete: function () {
                const container = tableEl.closest('.dt-container');
                if (!container) return;
                [
                    { selector: '.dt-search .form-control', classToRemove: 'form-control-sm', classToAdd: 'ms-sm-3' },
                    { selector: '.dt-length .form-select', classToRemove: 'form-select-sm' },
                    { selector: '.dt-layout-table', classToRemove: 'row mt-2' },
                    { selector: '.dt-layout-end', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-end .dt-search', classToAdd: 'mt-0 mt-md-6 mb-4 mb-md-6' },
                    { selector: '.dt-layout-start', classToAdd: 'mt-0' },
                    { selector: '.dt-layout-full', classToRemove: 'col-md col-12' }
                ].forEach(({ selector, classToRemove, classToAdd }) => {
                    container.querySelectorAll(selector).forEach((element) => {
                        if (classToRemove) classToRemove.split(' ').forEach(c => element.classList.remove(c));
                        if (classToAdd) classToAdd.split(' ').forEach(c => element.classList.add(c));
                    });
                });
            }
        });
    }
});
</script>
@endsection
