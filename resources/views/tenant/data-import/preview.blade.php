@extends('layouts.tenant')

@section('title', __('data_import.preview.page_title', ['type' => $handler->label()]))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('content')
    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 55%, #0ea5e9 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 250px; height: 250px; border-radius: 50%; background: rgba(255,255,255,.08); top: -65px; right: -50px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-{{ $handler->icon() }}" style="font-size:.85rem;"></i>
                        {{ __('data_import.preview.hero_badge', ['type' => $handler->label()]) }}
                    </span>
                    <h4 class="mb-1 text-white fw-bold">{{ $batch->original_filename }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ __('data_import.preview.hero_subtitle') }}
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ route('tenant.data-import.index', ['type' => $batch->type]) }}"
                       class="btn btn-sm fw-semibold"
                       style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                        <i class="ti tabler-arrow-left me-1"></i> {{ __('data_import.preview.back_to_center') }}
                    </a>
                    @unless($batch->hasStartedCommit())
                        <form method="POST"
                              action="{{ route('tenant.data-import.destroy', $batch) }}"
                              onsubmit="return confirm(@js(__('data_import.preview.discard_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-sm fw-semibold"
                                    style="background: rgba(220,38,38,.35); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                                <i class="ti tabler-trash me-1"></i> {{ __('data_import.preview.discard_batch') }}
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    @include('tenant.data-import._stepper', ['step' => 2])

    @if($batch->hasStartedCommit())
        <div class="alert alert-warning mb-4">
            <i class="icon-base ti tabler-progress me-1"></i>
            {{ __('data_import.preview.partial_resume_notice', [
                'processed' => (int) ($batch->created_count + $batch->updated_count),
                'total' => (int) ($batch->summary['total_committable'] ?? $breakdown['committable']),
            ]) }}
        </div>
    @endif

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

    <div id="importLiveAlert" class="d-none mb-4"></div>

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">{{ __('data_import.preview.valid_rows') }}</span>
                        <span class="badge bg-label-success">{{ __('data_import.preview.ready_badge') }}</span>
                    </div>
                    <h3 class="fw-bold text-success mb-0" id="kpiValidRows">{{ $batch->valid_rows }}</h3>
                    <small class="text-muted" id="kpiOutOfTotal">{{ __('data_import.preview.out_of_total', ['total' => $batch->total_rows]) }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">{{ __('data_import.preview.collisions_title') }}</span>
                        <span class="badge bg-label-warning">{{ __('data_import.preview.review_badge') }}</span>
                    </div>
                    <h3 class="fw-bold text-warning mb-0" id="kpiCollisionRows">{{ $batch->collision_rows }}</h3>
                    <small class="text-muted" id="kpiCanUpdateText">{{ __('data_import.preview.can_update_count', ['count' => $updatableCollisionsCount]) }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">{{ __('data_import.preview.errors_title') }}</span>
                        <span class="badge bg-label-danger">{{ __('data_import.preview.fix_exclude_badge') }}</span>
                    </div>
                    <h3 class="fw-bold text-danger mb-0" id="kpiErrorRows">{{ $batch->error_rows }}</h3>
                    <small class="text-muted">{{ __('data_import.preview.fix_hint') }}</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100 border-primary">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small fw-semibold">{{ __('data_import.preview.commit_plan') }}</span>
                        <span class="badge bg-label-primary">{{ __('data_import.preview.transaction_badge') }}</span>
                    </div>
                    <div class="fw-bold text-primary fs-5 mb-0" id="planCommitSummary">
                        <span id="planCreateCount">{{ $breakdown['create'] }}</span> &middot;
                        <span id="planUpdateCount">{{ $breakdown['update'] }}</span>
                        <small class="fw-normal text-muted" style="font-size:.75rem;" id="planCreateUpdateLabel">
                            ({{ __('data_import.preview.plan_create_update', ['create' => $breakdown['create'], 'update' => $breakdown['update']]) }})
                        </small>
                    </div>
                    <small class="text-muted">
                        <span id="planSkipCount">{{ $breakdown['skip'] }}</span> / <span id="planExcludeCount">{{ $breakdown['exclude'] }}</span>
                        <span id="planSkipExcludeLabel">({{ __('data_import.preview.plan_skip_exclude', ['skip' => $breakdown['skip'], 'exclude' => $breakdown['exclude']]) }})</span>
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Actions + Confirm Toolbar --}}
    <div class="card mb-4">
        <div class="card-body py-3 d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-semibold text-muted me-1">{{ __('data_import.preview.bulk_label') }}</span>
                @unless($batch->hasStartedCommit())
                    <span id="bulkCollisionsBar" class="{{ $batch->collision_rows > 0 ? 'd-inline-flex flex-wrap gap-2' : 'd-none' }}">
                        <form method="POST" action="{{ route('tenant.data-import.resolutions.update', $batch) }}" class="d-inline js-bulk-action-form" data-no-loading="true">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="bulk_action" value="skip_collisions">
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                <i class="ti tabler-player-skip-forward me-1"></i> {{ __('data_import.preview.skip_all_collisions') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('tenant.data-import.resolutions.update', $batch) }}" id="btnBulkUpdateCollisions" class="{{ $updatableCollisionsCount > 0 ? 'd-inline' : 'd-none' }} js-bulk-action-form" data-no-loading="true">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="bulk_action" value="update_collisions">
                            <button type="submit" class="btn btn-sm btn-outline-info">
                                <i class="ti tabler-refresh me-1"></i>
                                <span id="bulkUpdateCollisionsLabel">{{ __('data_import.preview.update_existing_count', ['count' => $updatableCollisionsCount]) }}</span>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('tenant.data-import.resolutions.update', $batch) }}" id="btnBulkContactCollisions" class="{{ $contactCollisionsCount > 0 ? 'd-inline' : 'd-none' }} js-bulk-action-form" data-no-loading="true">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="bulk_action" value="create_contact_collisions">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="ti tabler-user-plus me-1"></i>
                                <span id="bulkContactCollisionsLabel">{{ __('data_import.preview.allow_contact_matches', ['count' => $contactCollisionsCount]) }}</span>
                            </button>
                        </form>
                    </span>
                @endunless

                <a href="{{ route('tenant.data-import.report', ['batch' => $batch, 'scope' => 'issues']) }}"
                   class="btn btn-sm btn-outline-secondary"
                   data-no-loading="true">
                    <i class="ti tabler-file-download me-1"></i> {{ __('data_import.preview.download_issues_excel') }}
                </a>
            </div>

            <form method="POST"
                  action="{{ route('tenant.data-import.commit', $batch) }}"
                  id="commitImportForm"
                  data-no-loading="true">
                @csrf
                <div id="commitHiddenResolutions"></div>
                <button type="submit"
                        class="btn btn-success fw-bold px-4"
                        id="confirmCommitBtn"
                        {{ $breakdown['committable'] === 0 && $batch->total_rows === 0 ? 'disabled' : '' }}>
                    <i class="ti tabler-check me-1"></i>
                    <span id="planCommittableLabel">{{ __('data_import.preview.confirm_commit_btn', ['count' => $breakdown['committable']]) }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Filter Tabs & Server-Side DataTable --}}
    <div class="card">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 border-bottom">
            <ul class="nav nav-pills gap-1" id="previewStatusTabs">
                <li class="nav-item">
                    <a class="nav-link js-status-tab {{ $statusFilter === 'all' ? 'active' : '' }}"
                       data-status-filter="all"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'all', 'search' => $search]) }}">
                        {{ __('data_import.preview.tab_all') }} <span class="badge rounded-pill bg-label-secondary ms-1" id="tabAllCount">{{ $batch->total_rows }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-status-tab {{ $statusFilter === 'valid' ? 'active' : '' }}"
                       data-status-filter="valid"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'valid', 'search' => $search]) }}">
                        {{ __('data_import.preview.tab_valid') }} <span class="badge rounded-pill bg-label-success ms-1" id="tabValidCount">{{ $batch->valid_rows }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-status-tab {{ $statusFilter === 'collision' ? 'active' : '' }}"
                       data-status-filter="collision"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'collision', 'search' => $search]) }}">
                        {{ __('data_import.preview.tab_collision') }} <span class="badge rounded-pill bg-label-warning ms-1" id="tabCollisionCount">{{ $batch->collision_rows }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link js-status-tab {{ $statusFilter === 'error' ? 'active' : '' }}"
                       data-status-filter="error"
                       href="{{ route('tenant.data-import.show', ['batch' => $batch, 'status' => 'error', 'search' => $search]) }}">
                        {{ __('data_import.preview.tab_error') }} <span class="badge rounded-pill bg-label-danger ms-1" id="tabErrorCount">{{ $batch->error_rows }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-datatable table-responsive">
            <table id="importPreviewTable" class="datatables-basic table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:75px;">{{ __('data_import.preview.col_row') }}</th>
                        <th>{{ __('data_import.preview.col_record') }}</th>
                        <th>{{ __('data_import.preview.col_findings') }}</th>
                        <th style="width:210px;">{{ __('data_import.preview.col_resolution') }}</th>
                        <th class="text-end" style="width:95px;">{{ __('data_import.preview.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $preview = $handler->rowPreviewSummary($row);
                            $rowStatusBadge = match($row->validation_status) {
                                \App\Models\ImportBatchRow::VALIDATION_VALID => ['bg-label-success', __('data_import.preview.badge_valid')],
                                \App\Models\ImportBatchRow::VALIDATION_COLLISION => ['bg-label-warning', __('data_import.preview.badge_collision')],
                                default => ['bg-label-danger', __('data_import.preview.badge_error')],
                            };
                            $rowHighlightClass = match($row->validation_status) {
                                \App\Models\ImportBatchRow::VALIDATION_ERROR => 'table-danger bg-opacity-10',
                                \App\Models\ImportBatchRow::VALIDATION_COLLISION => 'table-warning bg-opacity-10',
                                default => '',
                            };
                        @endphp
                        <tr class="{{ $rowHighlightClass }}">
                            <td>
                                <span class="fw-bold text-heading">#{{ $row->row_number }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-heading">{{ $preview['primary'] }}</div>
                                <div class="small text-muted">{{ $preview['secondary'] }}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach($preview['badges'] as $badge)
                                        <span class="badge bg-label-{{ $badge['color'] }}">{{ $badge['label'] }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $rowStatusBadge[0] }} mb-1">{{ $rowStatusBadge[1] }}</span>

                                @if(!empty($row->errors))
                                    <ul class="mb-0 ps-3 small text-danger">
                                        @foreach($row->errors as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif

                                @if(!empty($row->collisions))
                                    <ul class="mb-0 ps-3 small text-warning-emphasis">
                                        @foreach($row->collisions as $col)
                                            <li>
                                                <strong>{{ $col['label'] ?? __('data_import.preview.collision_fallback_label') }}:</strong>
                                                {{ $col['summary'] ?? '' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                @if(empty($row->errors) && empty($row->collisions))
                                    <div class="small text-success">{{ __('data_import.preview.no_conflicts') }}</div>
                                @endif
                            </td>
                            <td>
                                <select class="form-select form-select-sm js-row-resolution"
                                        data-row-id="{{ $row->id }}"
                                        {{ $batch->hasStartedCommit() ? 'disabled' : '' }}
                                        onchange="saveSingleResolution(this)">
                                    @foreach($row->resolutionOptions() as $resKey => $resLabel)
                                        <option value="{{ $resKey }}" {{ $row->resolution === $resKey ? 'selected' : '' }}>
                                            {{ $resLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-end">
                                @unless($batch->hasStartedCommit())
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-row-id="{{ $row->id }}"
                                            data-row-number="{{ $row->row_number }}"
                                            data-update-url="{{ route('tenant.data-import.rows.update', [$batch, $row]) }}"
                                            data-fields="{{ json_encode($row->normalized_data ?? []) }}"
                                            data-errors="{{ json_encode($row->errors ?? []) }}"
                                            data-collisions="{{ json_encode(array_map(fn ($c) => $c['summary'] ?? '', $row->collisions ?? [])) }}"
                                            onclick="openFixRowModal(this)">
                                        <i class="ti tabler-edit me-1"></i> {{ __('data_import.preview.fix_btn') }}
                                    </button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <template id="importPreviewEmptyTpl">
        <x-empty-state
            icon="filter-off"
            color="secondary"
            compact
            :title="__('data_import.preview.empty_filter')"
        />
    </template>

    {{-- Chunked Heavy-Data Progress Modal --}}
    <div class="modal fade" id="chunkImportModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">
                        <i class="ti tabler-database-import me-2 text-primary"></i>
                        {{ __('data_import.preview.chunk_modal_title') }}
                    </h5>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">{{ __('data_import.preview.chunk_modal_subtitle') }}</p>
                    <div class="d-flex justify-content-between align-items-center mb-1 small fw-semibold">
                        <span id="chunkProcessedLabel">0 / 0</span>
                        <span id="chunkProgressPercent">0%</span>
                    </div>
                    <div class="progress mb-3" style="height: 12px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                             id="chunkProgressBar"
                             role="progressbar"
                             style="width: 0%;"></div>
                    </div>
                    <div class="d-flex justify-content-center gap-3 small">
                        <span class="badge bg-label-success" id="chunkCreatedCount">{{ __('data_import.preview.chunk_created_label', ['count' => 0]) }}</span>
                        <span class="badge bg-label-info" id="chunkUpdatedCount">{{ __('data_import.preview.chunk_updated_label', ['count' => 0]) }}</span>
                    </div>
                    <div id="chunkErrorBox" class="alert alert-danger mt-3 mb-0 small d-none"></div>
                </div>
                <div class="modal-footer border-top d-none" id="chunkModalFooter">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('data_import.preview.close_btn') }}</button>
                    <button type="button" class="btn btn-primary" id="chunkResumeBtn" onclick="runChunkedCommit()">
                        <i class="ti tabler-player-play me-1"></i> {{ __('data_import.preview.chunk_resume_btn') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Fix Row Modal --}}
    <div class="modal fade" id="fixRowModal" tabindex="-1" aria-labelledby="fixRowModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form method="POST" id="fixRowForm" action="#" class="modal-content" data-no-loading="true">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title" id="fixRowModalLabel">
                        <i class="ti tabler-edit me-2 text-primary"></i>
                        <span id="fixRowModalTitleText">{{ __('data_import.preview.modal_title', ['row' => '']) }}</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                    <div id="fixRowAlerts" class="d-none mb-3"></div>
                    @php
                        $groupedSchema = collect($schema)->groupBy(fn (array $meta): string => $meta['group'] ?? 'General', preserveKeys: true);
                    @endphp
                    @foreach($groupedSchema as $groupName => $groupFields)
                        @php
                            $groupLabel = \Illuminate\Support\Facades\Lang::has("data_import.groups.{$groupName}")
                                ? __("data_import.groups.{$groupName}")
                                : $groupName;
                        @endphp
                        <div class="mb-3 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <h6 class="text-uppercase small fw-bold text-muted mb-2">{{ $groupLabel }}</h6>
                            <div class="row g-3">
                                @foreach($groupFields as $fieldKey => $meta)
                                    @php
                                        $fieldLabel = \Illuminate\Support\Facades\Lang::has("data_import.fields.{$fieldKey}")
                                            ? __("data_import.fields.{$fieldKey}")
                                            : $meta['label'];
                                    @endphp
                                    <div class="col-sm-6 col-md-4">
                                        <label class="form-label small fw-semibold" for="fix_field_{{ $fieldKey }}">
                                            {{ $fieldLabel }}
                                            @if(!empty($meta['required']))
                                                <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        @if(($meta['input_type'] ?? 'text') === 'select' && !empty($meta['options']))
                                            <select name="fields[{{ $fieldKey }}]"
                                                    id="fix_field_{{ $fieldKey }}"
                                                    class="form-select form-select-sm js-fix-input"
                                                    data-field-key="{{ $fieldKey }}">
                                                <option value="">{{ __('data_import.preview.select_option') }}</option>
                                                @foreach($meta['options'] as $optVal => $optLbl)
                                                    @php
                                                        $translatedOpt = \Illuminate\Support\Facades\Lang::has("data_import.options.{$optVal}")
                                                            ? __("data_import.options.{$optVal}")
                                                            : $optLbl;
                                                    @endphp
                                                    <option value="{{ $optVal }}">{{ $translatedOpt }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="text"
                                                   name="fields[{{ $fieldKey }}]"
                                                   id="fix_field_{{ $fieldKey }}"
                                                   class="form-control form-control-sm js-fix-input"
                                                   data-field-key="{{ $fieldKey }}"
                                                   @if($fieldKey === 'academic_year' && !empty($referenceData['academic_years']))
                                                       list="refAcademicYearsList"
                                                   @elseif($fieldKey === 'class' && !empty($referenceData['classes']))
                                                       list="refClassesList"
                                                   @elseif($fieldKey === 'fee_head' && !empty($referenceData['fee_heads']))
                                                       list="refFeeHeadsList"
                                                   @endif
                                                   placeholder="{{ $meta['placeholder'] ?? '' }}">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('data_import.preview.cancel_btn') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-check me-1"></i> {{ __('data_import.preview.save_revalidate_btn') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Datalist suggestions for Fix Modal --}}
    @if(!empty($referenceData['academic_years']))
        <datalist id="refAcademicYearsList">
            @foreach($referenceData['academic_years'] as $yr)
                <option value="{{ $yr }}">
            @endforeach
        </datalist>
    @endif
    @if(!empty($referenceData['classes']))
        <datalist id="refClassesList">
            @foreach($referenceData['classes'] as $cls)
                <option value="{{ $cls['name'] }}">
            @endforeach
        </datalist>
    @endif
    @if(!empty($referenceData['fee_heads']))
        <datalist id="refFeeHeadsList">
            @foreach($referenceData['fee_heads'] as $head)
                <option value="{{ $head }}">
            @endforeach
        </datalist>
    @endif
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
<script>
    const batchShowEndpoint = @json(route('tenant.data-import.show', $batch));
    const resolutionEndpoint = @json(route('tenant.data-import.resolutions.update', $batch));
    const chunkCommitEndpoint = @json(route('tenant.data-import.commit-chunk', $batch));
    const syncCommitThreshold = @json(\App\Services\DataImport\DataImportManager::SYNC_COMMIT_THRESHOLD);
    const batchHasStartedCommit = @json($batch->hasStartedCommit());
    let currentCommittableCount = @json((int) $breakdown['committable']);
    let activeStatusFilter = @json($statusFilter);
    let previewDt = null;
    let pendingResolutionSaves = 0;
    const importRowsCache = new Map();

    const labels = {
        commitBtnTpl: @json(__('data_import.preview.confirm_commit_btn', ['count' => '__COUNT__'])),
        commitDialog: @json(__('data_import.preview.confirm_commit_dialog')),
        modalTitleTpl: @json(__('data_import.preview.modal_title', ['row' => '__ROW__'])),
        outOfTotalTpl: @json(__('data_import.preview.out_of_total', ['total' => '__TOTAL__'])),
        canUpdateTpl: @json(__('data_import.preview.can_update_count', ['count' => '__COUNT__'])),
        planCreateUpdateTpl: @json(__('data_import.preview.plan_create_update', ['create' => '__CREATE__', 'update' => '__UPDATE__'])),
        planSkipExcludeTpl: @json(__('data_import.preview.plan_skip_exclude', ['skip' => '__SKIP__', 'exclude' => '__EXCLUDE__'])),
        bulkUpdateTpl: @json(__('data_import.preview.update_existing_count', ['count' => '__COUNT__'])),
        bulkContactTpl: @json(__('data_import.preview.allow_contact_matches', ['count' => '__COUNT__'])),
        badgeValid: @json(__('data_import.preview.badge_valid')),
        badgeCollision: @json(__('data_import.preview.badge_collision')),
        badgeError: @json(__('data_import.preview.badge_error')),
        collisionFallback: @json(__('data_import.preview.collision_fallback_label')),
        noConflicts: @json(__('data_import.preview.no_conflicts')),
        fixBtn: @json(__('data_import.preview.fix_btn')),
        dtLengthMenu: @json(__('data_import.preview.dt_length_menu')),
        dtSearchLabel: @json(__('data_import.preview.dt_search_label')),
        dtSearchPlaceholder: @json(__('data_import.preview.search_placeholder')),
        dtInfo: @json(__('data_import.preview.dt_info')),
        dtInfoEmpty: @json(__('data_import.preview.dt_info_empty')),
        dtInfoFiltered: @json(__('data_import.preview.dt_info_filtered')),
        dtProcessing: @json(__('data_import.preview.dt_processing')),
        chunkProgressTpl: @json(__('data_import.preview.chunk_progress_label', ['processed' => '__PROCESSED__', 'total' => '__TOTAL__'])),
        chunkCreatedTpl: @json(__('data_import.preview.chunk_created_label', ['count' => '__COUNT__'])),
        chunkUpdatedTpl: @json(__('data_import.preview.chunk_updated_label', ['count' => '__COUNT__'])),
        chunkErrorPrefix: @json(__('data_import.preview.chunk_error_prefix')),
    };

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showLiveAlert(message, type = 'success') {
        const container = document.getElementById('importLiveAlert');
        if (!container) {
            return;
        }
        container.className = `alert alert-${type} alert-dismissible mb-4`;
        container.innerHTML = `
            <i class="icon-base ti ${type === 'danger' ? 'tabler-alert-circle' : 'tabler-circle-check'} me-1"></i>
            <span>${escapeHtml(message)}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
    }

    function applyBreakdownCounts(breakdown) {
        if (!breakdown) {
            return;
        }
        currentCommittableCount = Number(breakdown.committable || 0);
        document.getElementById('planCreateCount').textContent = breakdown.create;
        document.getElementById('planUpdateCount').textContent = breakdown.update;
        document.getElementById('planSkipCount').textContent = breakdown.skip;
        document.getElementById('planExcludeCount').textContent = breakdown.exclude;
        document.getElementById('planCreateUpdateLabel').textContent = '(' + labels.planCreateUpdateTpl.replace('__CREATE__', breakdown.create).replace('__UPDATE__', breakdown.update) + ')';
        document.getElementById('planSkipExcludeLabel').textContent = '(' + labels.planSkipExcludeTpl.replace('__SKIP__', breakdown.skip).replace('__EXCLUDE__', breakdown.exclude) + ')';
        document.getElementById('planCommittableLabel').textContent = labels.commitBtnTpl.replace('__COUNT__', breakdown.committable);
    }

    function applyBatchMeta(meta) {
        if (!meta) {
            return;
        }
        if (typeof meta.valid_rows === 'number') {
            document.getElementById('kpiValidRows').textContent = meta.valid_rows;
            document.getElementById('kpiOutOfTotal').textContent = labels.outOfTotalTpl.replace('__TOTAL__', meta.total_rows);
            document.getElementById('kpiCollisionRows').textContent = meta.collision_rows;
            document.getElementById('kpiCanUpdateText').textContent = labels.canUpdateTpl.replace('__COUNT__', meta.updatable_collisions_count || 0);
            document.getElementById('kpiErrorRows').textContent = meta.error_rows;

            document.getElementById('tabAllCount').textContent = meta.total_rows;
            document.getElementById('tabValidCount').textContent = meta.valid_rows;
            document.getElementById('tabCollisionCount').textContent = meta.collision_rows;
            document.getElementById('tabErrorCount').textContent = meta.error_rows;

            const bulkBar = document.getElementById('bulkCollisionsBar');
            if (bulkBar) {
                bulkBar.className = meta.collision_rows > 0 ? 'd-inline-flex flex-wrap gap-2' : 'd-none';
            }
            const updForm = document.getElementById('btnBulkUpdateCollisions');
            if (updForm) {
                updForm.className = (meta.updatable_collisions_count || 0) > 0 ? 'd-inline js-bulk-action-form' : 'd-none js-bulk-action-form';
                document.getElementById('bulkUpdateCollisionsLabel').textContent = labels.bulkUpdateTpl.replace('__COUNT__', meta.updatable_collisions_count || 0);
            }
            const contactForm = document.getElementById('btnBulkContactCollisions');
            if (contactForm) {
                contactForm.className = (meta.contact_collisions_count || 0) > 0 ? 'd-inline js-bulk-action-form' : 'd-none js-bulk-action-form';
                document.getElementById('bulkContactCollisionsLabel').textContent = labels.bulkContactTpl.replace('__COUNT__', meta.contact_collisions_count || 0);
            }
        }
        if (meta.breakdown) {
            applyBreakdownCounts(meta.breakdown);
        }
    }

    async function saveSingleResolution(selectEl) {
        const rowId = selectEl.dataset.rowId;
        const resolution = selectEl.value;
        pendingResolutionSaves++;
        selectEl.classList.add('opacity-75');
        try {
            const res = await fetch(resolutionEndpoint, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    resolutions: { [rowId]: resolution }
                })
            });
            const json = await res.json();
            if (res.ok) {
                applyBreakdownCounts(json.breakdown);
                const cached = importRowsCache.get(Number(rowId));
                if (cached) {
                    cached.resolution = resolution;
                }
            } else {
                showLiveAlert(json.message || 'Could not save resolution.', 'danger');
            }
        } catch (err) {
            console.error('Failed to persist resolution', err);
            showLiveAlert('Failed to persist resolution.', 'danger');
        } finally {
            pendingResolutionSaves = Math.max(0, pendingResolutionSaves - 1);
            selectEl.classList.remove('opacity-75');
        }
    }

    function openFixRowModal(btn) {
        const rowId = Number(btn.dataset.rowId);
        const cached = importRowsCache.get(rowId);

        const rowNumber = cached ? cached.row_number : btn.dataset.rowNumber;
        const updateUrl = cached ? cached.update_url : btn.dataset.updateUrl;
        let fields = cached ? (cached.normalized_data || {}) : {};
        let rowErrors = cached ? (cached.errors || []) : [];
        let rowCollisions = cached ? (cached.collision_summaries || []) : [];

        if (!cached) {
            try { fields = JSON.parse(btn.dataset.fields || '{}'); } catch (e) { fields = {}; }
            try { rowErrors = JSON.parse(btn.dataset.errors || '[]'); } catch (e) { rowErrors = []; }
            try { rowCollisions = JSON.parse(btn.dataset.collisions || '[]'); } catch (e) { rowCollisions = []; }
        }

        document.getElementById('fixRowModalTitleText').textContent = labels.modalTitleTpl.replace('__ROW__', rowNumber);
        document.getElementById('fixRowForm').action = updateUrl;

        renderFixModalAlerts(rowErrors, rowCollisions);

        document.querySelectorAll('.js-fix-input').forEach((el) => {
            const key = el.dataset.fieldKey;
            const value = fields[key] ?? '';
            el.value = value === null ? '' : String(value);
        });

        const modalBody = document.querySelector('#fixRowModal .modal-body');
        if (modalBody) {
            modalBody.scrollTop = 0;
        }

        const modalEl = document.getElementById('fixRowModal');
        window.bootstrap?.Modal.getOrCreateInstance(modalEl)?.show();
    }

    function renderFixModalAlerts(rowErrors, rowCollisions) {
        const alertsEl = document.getElementById('fixRowAlerts');
        alertsEl.innerHTML = '';
        const messages = [...(rowErrors || []), ...(rowCollisions || [])].filter(Boolean);
        if (messages.length > 0) {
            alertsEl.classList.remove('d-none');
            const box = document.createElement('div');
            box.className = 'alert ' + ((rowErrors || []).length > 0 ? 'alert-danger' : 'alert-warning') + ' py-2 px-3 mb-0 small';
            const list = document.createElement('ul');
            list.className = 'mb-0 ps-3';
            messages.forEach((msg) => {
                const li = document.createElement('li');
                li.textContent = msg;
                list.appendChild(li);
            });
            box.appendChild(list);
            alertsEl.appendChild(box);
        } else {
            alertsEl.classList.add('d-none');
        }
    }

    async function runChunkedCommit() {
        const modalEl = document.getElementById('chunkImportModal');
        const modal = window.bootstrap?.Modal.getOrCreateInstance(modalEl);
        const errorBox = document.getElementById('chunkErrorBox');
        const footerEl = document.getElementById('chunkModalFooter');
        const barEl = document.getElementById('chunkProgressBar');

        errorBox.classList.add('d-none');
        footerEl.classList.add('d-none');
        barEl.classList.add('progress-bar-animated');
        modal?.show();

        while (true) {
            try {
                const res = await fetch(chunkCommitEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ chunk_size: 25 })
                });

                const json = await res.json();
                if (!res.ok) {
                    const errMsg = json.errors
                        ? Object.values(json.errors).flat().join(' ')
                        : (json.message || 'Chunk failed.');
                    barEl.classList.remove('progress-bar-animated');
                    errorBox.textContent = labels.chunkErrorPrefix + errMsg;
                    errorBox.classList.remove('d-none');
                    footerEl.classList.remove('d-none');
                    if (previewDt) {
                        previewDt.ajax.reload(null, false);
                    }
                    return;
                }

                const pct = Number(json.progress_percent || 0);
                barEl.style.width = `${pct}%`;
                document.getElementById('chunkProgressPercent').textContent = `${pct}%`;
                document.getElementById('chunkProcessedLabel').textContent = labels.chunkProgressTpl
                    .replace('__PROCESSED__', json.processed_committable ?? 0)
                    .replace('__TOTAL__', json.total_committable ?? 0);
                document.getElementById('chunkCreatedCount').textContent = labels.chunkCreatedTpl.replace('__COUNT__', json.created_count ?? 0);
                document.getElementById('chunkUpdatedCount').textContent = labels.chunkUpdatedTpl.replace('__COUNT__', json.updated_count ?? 0);

                if (json.done) {
                    window.location.href = json.redirect_url;
                    return;
                }
            } catch (err) {
                barEl.classList.remove('progress-bar-animated');
                errorBox.textContent = labels.chunkErrorPrefix + (err?.message || 'Network error.');
                errorBox.classList.remove('d-none');
                footerEl.classList.remove('d-none');
                return;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('importPreviewTable');
        const emptyHtml = document.getElementById('importPreviewEmptyTpl')?.innerHTML || '';

        if (tableEl && typeof window.DataTable !== 'undefined') {
            previewDt = new window.DataTable(tableEl, {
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
                    },
                    dataSrc: function (json) {
                        const rows = Array.isArray(json.data) ? json.data : [];
                        importRowsCache.clear();
                        rows.forEach((r) => importRowsCache.set(Number(r.id), r));
                        applyBatchMeta(json.meta);
                        return rows;
                    }
                },
                order: [[0, 'asc']],
                createdRow: function (tr, row) {
                    tr.classList.remove('table-danger', 'table-warning', 'bg-opacity-10');
                    if (row.validation_status === 'error') {
                        tr.classList.add('table-danger', 'bg-opacity-10');
                    } else if (row.validation_status === 'collision') {
                        tr.classList.add('table-warning', 'bg-opacity-10');
                    }
                },
                columns: [
                    { data: 'row_number' },
                    { data: null, orderable: false, searchable: true },
                    { data: 'validation_status' },
                    { data: 'resolution' },
                    { data: null, orderable: false, searchable: false }
                ],
                columnDefs: [
                    {
                        targets: 0,
                        render: function (data, type, row) {
                            return `<span class="fw-bold text-heading">#${escapeHtml(row.row_number)}</span>`;
                        }
                    },
                    {
                        targets: 1,
                        render: function (data, type, row) {
                            const s = row.summary || {};
                            const badgesHtml = Array.isArray(s.badges)
                                ? s.badges.map((b) => `<span class="badge bg-label-${escapeHtml(b.color || 'secondary')}">${escapeHtml(b.label)}</span>`).join('')
                                : '';
                            return `
                                <div class="fw-semibold text-heading">${escapeHtml(s.primary || '—')}</div>
                                <div class="small text-muted">${escapeHtml(s.secondary || '')}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">${badgesHtml}</div>
                            `;
                        }
                    },
                    {
                        targets: 2,
                        render: function (data, type, row) {
                            let badgeClass = 'bg-label-danger';
                            let badgeText = labels.badgeError;
                            if (row.validation_status === 'valid') {
                                badgeClass = 'bg-label-success';
                                badgeText = labels.badgeValid;
                            } else if (row.validation_status === 'collision') {
                                badgeClass = 'bg-label-warning';
                                badgeText = labels.badgeCollision;
                            }

                            let html = `<span class="badge ${badgeClass} mb-1">${escapeHtml(badgeText)}</span>`;

                            if (Array.isArray(row.errors) && row.errors.length > 0) {
                                html += '<ul class="mb-0 ps-3 small text-danger">' +
                                    row.errors.map((err) => `<li>${escapeHtml(err)}</li>`).join('') +
                                    '</ul>';
                            }

                            if (Array.isArray(row.collisions) && row.collisions.length > 0) {
                                html += '<ul class="mb-0 ps-3 small text-warning-emphasis">' +
                                    row.collisions.map((col) => `<li><strong>${escapeHtml(col.label || labels.collisionFallback)}:</strong> ${escapeHtml(col.summary || '')}</li>`).join('') +
                                    '</ul>';
                            }

                            if ((!row.errors || row.errors.length === 0) && (!row.collisions || row.collisions.length === 0)) {
                                html += `<div class="small text-success">${escapeHtml(labels.noConflicts)}</div>`;
                            }

                            return html;
                        }
                    },
                    {
                        targets: 3,
                        render: function (data, type, row) {
                            const opts = row.resolution_options || {};
                            const optionsHtml = Object.entries(opts)
                                .map(([key, label]) => `<option value="${escapeHtml(key)}"${row.resolution === key ? ' selected' : ''}>${escapeHtml(label)}</option>`)
                                .join('');
                            return `<select class="form-select form-select-sm js-row-resolution" data-row-id="${escapeHtml(row.id)}"${batchHasStartedCommit ? ' disabled' : ''} onchange="saveSingleResolution(this)">${optionsHtml}</select>`;
                        }
                    },
                    {
                        targets: 4,
                        className: 'text-end',
                        render: function (data, type, row) {
                            if (batchHasStartedCommit || !row.update_url) {
                                return '';
                            }
                            return `
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-row-id="${escapeHtml(row.id)}"
                                        onclick="openFixRowModal(this)">
                                    <i class="ti tabler-edit me-1"></i> ${escapeHtml(labels.fixBtn)}
                                </button>
                            `;
                        }
                    }
                ],
                layout: {
                    topStart: {
                        rowClass: 'row mx-0 px-3 my-0 justify-content-between border-bottom py-2',
                        features: [{
                            pageLength: {
                                menu: [10, 25, 50, 100],
                                text: labels.dtLengthMenu
                            }
                        }]
                    },
                    topEnd: {
                        search: {
                            placeholder: labels.dtSearchPlaceholder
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
                    search: labels.dtSearchLabel,
                    info: labels.dtInfo,
                    infoEmpty: labels.dtInfoEmpty,
                    infoFiltered: labels.dtInfoFiltered,
                    processing: labels.dtProcessing,
                    paginate: {
                        next: '<i class="icon-base ti tabler-chevron-right scaleX-n1-rtl icon-18px"></i>',
                        previous: '<i class="icon-base ti tabler-chevron-left scaleX-n1-rtl icon-18px"></i>'
                    }
                }
            });
        }

        // AJAX Status Tab Filtering (never reloads page or loses state)
        document.querySelectorAll('#previewStatusTabs .js-status-tab').forEach((tab) => {
            tab.addEventListener('click', function (e) {
                if (!previewDt) {
                    return;
                }
                e.preventDefault();
                activeStatusFilter = this.dataset.statusFilter || 'all';
                document.querySelectorAll('#previewStatusTabs .js-status-tab').forEach((el) => el.classList.remove('active'));
                this.classList.add('active');

                const url = new URL(window.location.href);
                url.searchParams.set('status', activeStatusFilter);
                window.history.replaceState(null, '', url.toString());

                previewDt.ajax.reload(null, true);
            });
        });

        // AJAX Bulk Resolution Updates
        document.addEventListener('submit', async function (e) {
            const bulkForm = e.target.closest('form.js-bulk-action-form');
            if (!bulkForm) {
                return;
            }
            e.preventDefault();
            const btn = bulkForm.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
            }
            try {
                const res = await fetch(bulkForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(bulkForm)
                });
                const json = await res.json();
                if (res.ok) {
                    applyBreakdownCounts(json.breakdown);
                    if (json.message) {
                        showLiveAlert(json.message, 'success');
                    }
                    previewDt?.ajax.reload(null, false);
                } else {
                    showLiveAlert(json.message || 'Bulk action failed.', 'danger');
                }
            } catch (err) {
                showLiveAlert('Bulk action failed.', 'danger');
            } finally {
                if (btn) {
                    btn.disabled = false;
                }
            }
        });

        // AJAX Fix Row Modal Submit (stays on exact DataTable page & filter)
        const fixForm = document.getElementById('fixRowForm');
        fixForm?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = fixForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const res = await fetch(fixForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(fixForm)
                });
                const json = await res.json();

                if (!res.ok) {
                    const errs = json.errors ? Object.values(json.errors).flat() : [json.message || 'Validation failed.'];
                    renderFixModalAlerts(errs, []);
                    return;
                }

                window.bootstrap?.Modal.getInstance(document.getElementById('fixRowModal'))?.hide();
                applyBatchMeta(json.batch);
                if (json.message) {
                    showLiveAlert(json.message, 'success');
                }
                previewDt?.ajax.reload(null, false);
            } catch (err) {
                renderFixModalAlerts(['Failed to save changes. Please retry.'], []);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });

        // Commit Import Handler: sync for small batches, live chunked progress for heavy batches (>50 rows)
        const commitForm = document.getElementById('commitImportForm');
        commitForm?.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Wait briefly if any row dropdown save is in flight
            let waitTries = 0;
            while (pendingResolutionSaves > 0 && waitTries < 20) {
                await new Promise((r) => setTimeout(r, 100));
                waitTries++;
            }

            if (!window.confirm(labels.commitDialog)) {
                return;
            }

            if (batchHasStartedCommit || currentCommittableCount > syncCommitThreshold) {
                await runChunkedCommit();
                return;
            }

            const btn = document.getElementById('confirmCommitBtn');
            if (btn) {
                btn.disabled = true;
            }
            commitForm.submit();
        });
    });
</script>
@endpush
