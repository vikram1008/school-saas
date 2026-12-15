@extends('layouts.tenant')

@section('title', __('data_import.summary.page_title', ['type' => $handler->label()]))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #059669 0%, #10b981 55%, #0ea5e9 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 250px; height: 250px; border-radius: 50%; background: rgba(255,255,255,.08); top: -65px; right: -50px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-circle-check" style="font-size:.85rem;"></i>
                        {{ __('data_import.summary.hero_badge', ['type' => $handler->label()]) }}
                    </span>
                    <h4 class="mb-1 text-white fw-bold">{{ $batch->original_filename }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ __('data_import.summary.committed_on', [
                            'date' => $batch->committed_at?->format('d M Y, h:i A') ?? $batch->updated_at?->format('d M Y, h:i A'),
                            'user' => $batch->creator?->name ?? __('data_import.index.system_user'),
                        ]) }}
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    @if($hasIssuesReport)
                        <a href="{{ route('tenant.data-import.report', ['batch' => $batch, 'scope' => 'issues']) }}"
                           class="btn btn-sm fw-bold"
                           style="background: #fff; color: #b91c1c; border-radius: .75rem; border: none;">
                            <i class="ti tabler-file-alert me-1"></i> {{ __('data_import.summary.download_error_report') }}
                        </a>
                    @endif
                    <a href="{{ route('tenant.data-import.report', ['batch' => $batch, 'scope' => 'all']) }}"
                       class="btn btn-sm fw-semibold"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-file-spreadsheet me-1"></i> {{ __('data_import.summary.full_report') }}
                    </a>
                    <a href="{{ route('tenant.data-import.index', ['type' => $batch->type]) }}"
                       class="btn btn-sm fw-bold"
                       style="background: #fff; color: #059669; border-radius: .75rem; border: none;">
                        <i class="ti tabler-plus me-1"></i> {{ __('data_import.summary.new_import') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('tenant.data-import._stepper', ['step' => 3])

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Result KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold mb-1">{{ __('data_import.summary.created') }}</div>
                    <h3 class="fw-bold text-success mb-0">{{ $batch->created_count }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold mb-1">{{ __('data_import.summary.updated') }}</div>
                    <h3 class="fw-bold text-info mb-0">{{ $batch->updated_count }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold mb-1">{{ __('data_import.summary.skipped') }}</div>
                    <h3 class="fw-bold text-warning mb-0">{{ $batch->skipped_count }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold mb-1">{{ __('data_import.summary.excluded_errors') }}</div>
                    <h3 class="fw-bold text-danger mb-0">{{ $batch->excluded_count }}</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Generated Credentials (for newly created Students / Staff) --}}
    @if(!empty($createdCredentials))
        <div class="card mb-4 border-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-0">
                        <i class="ti tabler-key me-2 text-primary"></i>
                        {{ __('data_import.summary.credentials_title', ['count' => count($createdCredentials)]) }}
                    </h5>
                    <small class="text-muted">{{ __('data_import.summary.credentials_subtitle') }}</small>
                </div>
            </div>
            <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('data_import.summary.col_row') }}</th>
                            <th>{{ __('data_import.summary.col_name') }}</th>
                            <th>{{ __('data_import.summary.col_login_identifier') }}</th>
                            <th>{{ __('data_import.summary.col_initial_password') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_slice($createdCredentials, 0, 50) as $cred)
                            <tr>
                                <td class="small">#{{ $cred['row_number'] ?? '—' }}</td>
                                <td class="fw-semibold">{{ $cred['name'] ?? '—' }}</td>
                                <td><code>{{ $cred['identifier'] ?? '—' }}</code></td>
                                <td><code>{{ $cred['default_password'] ?? '—' }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(count($createdCredentials) > 50)
                <div class="card-footer py-2 small text-muted bg-body-tertiary">
                    <i class="ti tabler-info-circle me-1 text-primary"></i>
                    {{ __('data_import.summary.credentials_truncated_notice', ['shown' => 50, 'total' => count($createdCredentials)]) }}
                </div>
            @endif
        </div>
    @endif

    {{-- Execution Details Server-Side DataTable --}}
    <div class="card">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 border-bottom">
            <ul class="nav nav-pills gap-1" id="summaryStatusTabs">
                <li class="nav-item">
                    <a class="nav-link js-summary-status-tab {{ $statusFilter === 'all' ? 'active' : '' }}"
                       data-status-filter="all"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'all', 'search' => $search]) }}">
                        {{ __('data_import.summary.tab_all') }} <span class="badge rounded-pill bg-label-secondary ms-1">{{ $batch->total_rows }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-summary-status-tab {{ $statusFilter === 'created' ? 'active' : '' }}"
                       data-status-filter="created"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'created', 'search' => $search]) }}">
                        {{ __('data_import.summary.tab_created') }} <span class="badge rounded-pill bg-label-success ms-1">{{ $batch->created_count }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-summary-status-tab {{ $statusFilter === 'updated' ? 'active' : '' }}"
                       data-status-filter="updated"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'updated', 'search' => $search]) }}">
                        {{ __('data_import.summary.tab_updated') }} <span class="badge rounded-pill bg-label-info ms-1">{{ $batch->updated_count }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-summary-status-tab {{ $statusFilter === 'skipped' ? 'active' : '' }}"
                       data-status-filter="skipped"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'skipped', 'search' => $search]) }}">
                        {{ __('data_import.summary.tab_skipped') }} <span class="badge rounded-pill bg-label-warning ms-1">{{ $batch->skipped_count }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-summary-status-tab {{ $statusFilter === 'excluded' ? 'active' : '' }}"
                       data-status-filter="excluded"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'excluded', 'search' => $search]) }}">
                        {{ __('data_import.summary.tab_excluded') }} <span class="badge rounded-pill bg-label-danger ms-1">{{ $batch->excluded_count }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-datatable table-responsive">
            <table id="importSummaryTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:75px;">{{ __('data_import.summary.col_row') }}</th>
                        <th>{{ __('data_import.summary.col_record') }}</th>
                        <th style="width:130px;">{{ __('data_import.summary.col_outcome') }}</th>
                        <th>{{ __('data_import.summary.col_details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $preview = $handler->rowPreviewSummary($row);
                            $execBadge = match($row->execution_status) {
                                \App\Models\ImportBatchRow::EXEC_CREATED => ['bg-label-success', __('data_import.summary.outcome_created')],
                                \App\Models\ImportBatchRow::EXEC_UPDATED => ['bg-label-info', __('data_import.summary.outcome_updated')],
                                \App\Models\ImportBatchRow::EXEC_SKIPPED => ['bg-label-warning', __('data_import.summary.outcome_skipped')],
                                \App\Models\ImportBatchRow::EXEC_EXCLUDED => ['bg-label-danger', __('data_import.summary.outcome_excluded')],
                                default => ['bg-label-secondary', ucfirst($row->execution_status)],
                            };
                        @endphp
                        <tr>
                            <td class="fw-bold">#{{ $row->row_number }}</td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $preview['primary'] }}</div>
                                <div class="small text-muted">{{ $preview['secondary'] }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $execBadge[0] }}">{{ $execBadge[1] }}</span>
                            </td>
                            <td class="small">{{ $row->execution_message ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <template id="importSummaryEmptyTpl">
        <x-empty-state
            icon="filter-off"
            color="secondary"
            compact
            :title="__('data_import.summary.empty_filter')"
        />
    </template>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('importSummaryTable');
        if (!tableEl || typeof window.DataTable === 'undefined') {
            return;
        }

        const batchShowEndpoint = @json(route('tenant.data-import.show', $batch));
        let activeStatusFilter = @json($statusFilter);
        const emptyHtml = document.getElementById('importSummaryEmptyTpl')?.innerHTML || '';

        const summaryLabels = {
            created: @json(__('data_import.summary.outcome_created')),
            updated: @json(__('data_import.summary.outcome_updated')),
            skipped: @json(__('data_import.summary.outcome_skipped')),
            excluded: @json(__('data_import.summary.outcome_excluded')),
            dtLengthMenu: @json(__('data_import.preview.dt_length_menu')),
            dtSearchLabel: @json(__('data_import.preview.dt_search_label')),
            dtSearchPlaceholder: @json(__('data_import.summary.search_placeholder')),
            dtInfo: @json(__('data_import.preview.dt_info')),
            dtInfoEmpty: @json(__('data_import.preview.dt_info_empty')),
            dtInfoFiltered: @json(__('data_import.preview.dt_info_filtered')),
            dtProcessing: @json(__('data_import.preview.dt_processing')),
        };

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

        const summaryDt = new window.DataTable(tableEl, {
            processing: true,
            serverSide: true,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            search: {
                search: @json($search)
            },
            ajax: {
                url: batchShowEndpoint,
                data: function (d) {
                    d.status = activeStatusFilter;
                }
            },
            order: [[0, 'asc']],
            columns: [
                { data: 'row_number' },
                { data: null, orderable: false, searchable: true },
                { data: 'execution_status' },
                { data: 'execution_message', orderable: false }
            ],
            columnDefs: [
                {
                    targets: 0,
                    render: function (data, type, row) {
                        return `<span class="fw-bold">#${escapeHtml(row.row_number)}</span>`;
                    }
                },
                {
                    targets: 1,
                    render: function (data, type, row) {
                        const s = row.summary || {};
                        return `
                            <div class="fw-semibold text-heading">${escapeHtml(s.primary || '—')}</div>
                            <div class="small text-muted">${escapeHtml(s.secondary || '')}</div>
                        `;
                    }
                },
                {
                    targets: 2,
                    render: function (data, type, row) {
                        const statusMap = {
                            created: ['bg-label-success', summaryLabels.created],
                            updated: ['bg-label-info', summaryLabels.updated],
                            skipped: ['bg-label-warning', summaryLabels.skipped],
                            excluded: ['bg-label-danger', summaryLabels.excluded],
                        };
                        const cfg = statusMap[row.execution_status] || ['bg-label-secondary', String(row.execution_status || '')];
                        return `<span class="badge ${cfg[0]}">${escapeHtml(cfg[1])}</span>`;
                    }
                },
                {
                    targets: 3,
                    render: function (data, type, row) {
                        return `<span class="small">${escapeHtml(row.execution_message || '—')}</span>`;
                    }
                }
            ],
            layout: {
                topStart: {
                    rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom py-2',
                    features: [{
                        pageLength: {
                            menu: [10, 25, 50, 100],
                            text: summaryLabels.dtLengthMenu
                        }
                    }]
                },
                topEnd: {
                    search: {
                        placeholder: summaryLabels.dtSearchPlaceholder
                    }
                },
                bottomStart: {
                    rowClass: 'row mx-3 justify-content-between py-2',
                    features: ['info']
                },
                bottomEnd: 'paging'
            },
            language: {
                emptyTable: emptyHtml,
                zeroRecords: emptyHtml,
                search: summaryLabels.dtSearchLabel,
                info: summaryLabels.dtInfo,
                infoEmpty: summaryLabels.dtInfoEmpty,
                infoFiltered: summaryLabels.dtInfoFiltered,
                processing: summaryLabels.dtProcessing,
                paginate: {
                    next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                    previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>'
                }
            }
        });

        document.querySelectorAll('#summaryStatusTabs .js-summary-status-tab').forEach((tab) => {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                activeStatusFilter = this.dataset.statusFilter || 'all';
                document.querySelectorAll('#summaryStatusTabs .js-summary-status-tab').forEach((el) => el.classList.remove('active'));
                this.classList.add('active');

                const url = new URL(window.location.href);
                url.searchParams.set('status', activeStatusFilter);
                window.history.replaceState(null, '', url.toString());

                summaryDt.ajax.reload(null, true);
            });
        });
    });
</script>
@endpush
