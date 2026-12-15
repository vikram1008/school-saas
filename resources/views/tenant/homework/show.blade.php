@extends('layouts.tenant')

@section('title', $homework->title)

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    .hw-submissions-dt.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    .hw-submissions-dt > tbody > tr.child > td.child {
        padding: 0.75rem 1rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    .hw-submissions-dt > tbody > tr.child .hw-sub-dtr-table td {
        padding: 0.4rem 0.25rem;
        border-bottom: 1px solid var(--bs-border-color);
    }

    .hw-submissions-dt > tbody > tr.child .hw-sub-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    .hw-submissions-dt > tbody > tr.child .hw-sub-dtr-label {
        width: 40%;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.75rem !important;
    }
</style>
@endsection

@section('content')
@php
    $statusMeta = \App\Models\HomeworkSubmission::statusMeta();
    $totalStudentsCount = $students->count();
    $checkedCount = $statusCounts['checked'] ?? 0;
    $checkedPct = $totalStudentsCount > 0 ? round(($checkedCount / $totalStudentsCount) * 100) : 0;
@endphp
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <x-hero-banner
        :title="$homework->title"
        :subtitle="$homework->title_hi ?: ($homework->subject_name . ' · ' . ($homework->class?->name ?? '—') . ($homework->section?->name ? ' - ' . $homework->section->name : ' (' . __('homework.statuses.all_sections') . ')'))"
        :badge="($homework->type === 'classwork' ? __('homework.types.classwork') : __('homework.types.homework')) . ' · ' . $homework->subject_name"
        :badgeIcon="$homework->type === 'classwork' ? 'chalkboard' : 'notebook'"
        :gradient="$homework->type === 'classwork' ? 'info' : 'primary'"
    >
        <x-slot:actions>
            <a href="{{ route('tenant.homework.index') }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('homework.actions.all_work') }}
            </a>
            @if($canEdit)
                <a href="{{ route('tenant.homework.edit', $homework) }}"
                   class="btn fw-semibold px-3"
                   style="background: #fff; color: #1d4ed8; border-radius: .75rem; border: none;">
                    <i class="ti tabler-edit me-1"></i> {{ __('homework.actions.edit') }}
                </a>
                <form method="POST" action="{{ route('tenant.homework.destroy', $homework) }}" onsubmit="return confirm(@json(__('homework.actions.confirm_delete')));">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="btn fw-semibold px-3"
                            style="background: rgba(220,38,38,.85); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-trash me-1"></i> {{ __('homework.actions.delete') }}
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-hero-banner>

    @if(session('success'))
        <x-alert color="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">{{ __('homework.show.details') }}</h6>
                    <span class="badge bg-label-{{ $homework->is_published ? 'success' : 'warning' }} rounded-pill">
                        {{ $homework->is_published ? __('homework.statuses.published') : __('homework.statuses.draft') }}
                    </span>
                </div>
                <div class="card-body pt-4">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <div class="text-muted small">{{ __('homework.show.class_section') }}</div>
                            <div class="fw-semibold">{{ $homework->class?->name ?? '—' }}{{ $homework->section?->name ? ' - ' . $homework->section->name : ' (' . __('homework.statuses.all_sections') . ')' }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted small">{{ __('homework.show.work_date') }}</div>
                            <div class="fw-semibold">{{ $homework->work_date?->format('d M Y') }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted small">{{ __('homework.show.due_date') }}</div>
                            <div class="fw-semibold {{ $homework->isDueSoonOrOverdue() ? 'text-danger' : '' }}">
                                {{ $homework->due_date?->format('d M Y') ?? '—' }}
                            </div>
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <div class="text-muted small mb-1">{{ __('homework.show.instructions') }}</div>
                        @if($homework->description)
                            <div style="line-height: 1.7;">{!! nl2br(e($homework->description)) !!}</div>
                        @else
                            <p class="text-muted mb-0 fst-italic">{{ __('homework.show.no_description') }}</p>
                        @endif
                    </div>

                    @if($homework->attachments->isNotEmpty())
                        <div class="border-top mt-3 pt-3">
                            <div class="text-muted small mb-2">{{ __('homework.show.attachments') }} ({{ $homework->attachments->count() }})</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($homework->attachments as $attachment)
                                    <a href="{{ route('tenant.homework.attachments.download', [$homework, $attachment]) }}"
                                       class="btn btn-sm btn-outline-primary rounded-pill">
                                        <i class="ti tabler-download me-1"></i>
                                        {{ $attachment->file_name }}
                                        <span class="text-muted ms-1">({{ $attachment->formattedSize() }})</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header border-bottom">
                    <h6 class="mb-0 fw-bold">{{ __('homework.show.completion_summary') }}</h6>
                </div>
                <div class="card-body pt-4 d-flex flex-column gap-3">
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted fw-semibold">{{ __('homework.stats.checked') }}</span>
                            <span class="fw-bold text-success">{{ $checkedPct }}%</span>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 99px;">
                            <div class="progress-bar bg-success" style="width: {{ $checkedPct }}%"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-label-warning">
                        <span class="fw-semibold"><i class="ti tabler-clock me-1"></i>{{ __('homework.statuses.pending') }}</span>
                        <span class="badge bg-warning">{{ $statusCounts['pending'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-label-info">
                        <span class="fw-semibold"><i class="ti tabler-upload me-1"></i>{{ __('homework.statuses.submitted') }}</span>
                        <span class="badge bg-info">{{ $statusCounts['submitted'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-label-success">
                        <span class="fw-semibold"><i class="ti tabler-circle-check me-1"></i>{{ __('homework.statuses.checked') }}</span>
                        <span class="badge bg-success">{{ $checkedCount }}</span>
                    </div>
                    <div class="text-muted small mt-auto pt-2 border-top">
                        {{ __('homework.show.posted_by') }} <strong>{{ $homework->creator?->name ?? 'Staff' }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Student Completion Tracking with Responsive DataTable --}}
    <div class="card">
        <div class="card-header border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h6 class="mb-0 fw-bold">
                    {{ __('homework.show.tracking_title') }}
                    <span class="badge bg-label-primary ms-1">{{ __('homework.show.students_count', ['count' => $totalStudentsCount]) }}</span>
                </h6>
                <small class="text-muted">{{ __('homework.show.tracking_subtitle') }}</small>
            </div>
            @if($canEdit && $students->isNotEmpty())
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-xs btn-label-info rounded-pill" onclick="bulkSetHomeworkStatus('submitted')">
                        <i class="ti tabler-upload me-1"></i>{{ __('homework.actions.mark_all_submitted') }}
                    </button>
                    <button type="button" class="btn btn-xs btn-label-success rounded-pill" onclick="bulkSetHomeworkStatus('checked')">
                        <i class="ti tabler-checks me-1"></i>{{ __('homework.actions.mark_all_checked') }}
                    </button>
                </div>
            @endif
        </div>

        @if($students->isEmpty())
            <div class="card-body p-0">
                <x-empty-state icon="users-off" color="secondary" :title="__('homework.show.no_students')" />
            </div>
        @else
            <form method="POST" action="{{ route('tenant.homework.submissions.update', $homework) }}">
                @csrf
                <div class="card-datatable table-responsive">
                    <table id="hwSubmissionsTable" class="datatables-basic table table-hover align-middle mb-0 hw-submissions-dt">
                        <thead>
                            <tr>
                                <th class="control"></th>
                                <th>{{ __('homework.show.col_adm_no') }}</th>
                                <th>{{ __('homework.show.col_student') }}</th>
                                <th style="width: 190px;">{{ __('homework.show.col_status') }}</th>
                                <th>{{ __('homework.show.col_remarks') }}</th>
                                <th>{{ __('homework.show.col_checked') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $sub = $submissionsByStudent->get($student->id);
                                    $currentStatus = $sub?->status ?? 'pending';
                                @endphp
                                <tr>
                                    <td class="control"></td>
                                    <td class="small text-muted text-nowrap">{{ $student->admission_number }}</td>
                                    <td class="fw-semibold">{{ $student->full_name }}</td>
                                    <td>
                                        @if($canEdit)
                                            <select name="submissions[{{ $student->id }}][status]" class="form-select form-select-sm hw-status-select">
                                                @foreach($statusMeta as $key => $meta)
                                                    <option value="{{ $key }}" {{ $currentStatus === $key ? 'selected' : '' }}>
                                                        {{ __('homework.statuses.' . $key) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @else
                                            <span class="badge bg-label-{{ $statusMeta[$currentStatus]['color'] ?? 'secondary' }}">
                                                {{ __('homework.statuses.' . $currentStatus) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($canEdit)
                                            <input type="text"
                                                   name="submissions[{{ $student->id }}][remarks]"
                                                   value="{{ $sub?->remarks }}"
                                                   class="form-control form-control-sm"
                                                   maxlength="500"
                                                   placeholder="{{ __('homework.show.remarks_placeholder') }}">
                                        @else
                                            <span class="small text-muted">{{ $sub?->remarks ?? '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted text-nowrap">
                                        @if($sub?->checked_at)
                                            {{ $sub->checked_at->format('d M Y, h:i A') }}
                                            @if($sub->checker)
                                                <span class="d-block">{{ __('homework.show.checked_by', ['name' => $sub->checker->name]) }}</span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($canEdit)
                    <div class="card-footer d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="ti tabler-checks me-1"></i> {{ __('homework.actions.save_completion') }}
                        </button>
                    </div>
                @endif
            </form>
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
function bulkSetHomeworkStatus(status) {
    document.querySelectorAll('.hw-status-select').forEach(select => {
        select.value = status;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const tableEl = document.getElementById('hwSubmissionsTable');
    if (!tableEl || typeof window.DataTable === 'undefined') return;

    const escapeHtml = (value) => {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    new window.DataTable(tableEl, {
        paging: false,
        info: false,
        order: [[2, 'asc']],
        columnDefs: [
            { targets: 0, className: 'control', orderable: false, searchable: false, responsivePriority: 1 },
            { targets: 1, responsivePriority: 5 },
            { targets: 2, responsivePriority: 1 },
            { targets: 3, orderable: false, searchable: false, responsivePriority: 1 },
            { targets: 4, orderable: false, searchable: false, responsivePriority: 2 },
            { targets: 5, responsivePriority: 6 }
        ],
        layout: {
            topStart: null,
            topEnd: {
                rowClass: 'row mx-0 px-3 pt-3 justify-content-end',
                features: [{
                    search: {
                        placeholder: @json(__('homework.table.quick_search'))
                    }
                }]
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
                            <td class="hw-sub-dtr-label">${escapeHtml(col.title)}</td>
                            <td>${col.data}</td>
                        </tr>
                    `).join('');
                    const wrapper = document.createElement('div');
                    const table = document.createElement('table');
                    table.className = 'table table-sm table-borderless hw-sub-dtr-table mb-0';
                    const tbody = document.createElement('tbody');
                    tbody.innerHTML = rowsHtml;
                    table.appendChild(tbody);
                    wrapper.appendChild(table);
                    return wrapper;
                }
            }
        }
    });
});
</script>
@endsection
