@extends('layouts.tenant')

@section('title', __('data_import.index.page_title'))

@section('content')
    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 55%, #0ea5e9 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 250px; height: 250px; border-radius: 50%; background: rgba(255,255,255,.08); top: -65px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-database-import" style="font-size:.85rem;"></i>
                        {{ __('data_import.index.hero_badge') }}
                    </span>
                    <h4 class="mb-1 text-white fw-bold">{{ __('data_import.index.hero_title') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">
                        {{ __('data_import.index.hero_subtitle') }}
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ route('tenant.data-import.template', $activeType) }}"
                       class="btn fw-bold px-3"
                       style="background: #fff; color: #4338ca; border-radius: .75rem; border: none;">
                        <i class="ti tabler-file-download me-1"></i> {{ __('data_import.index.download_template', ['type' => $activeHandler->label()]) }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('tenant.data-import._stepper', ['step' => 1])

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

    {{-- Import Type Cards --}}
    <div class="row g-3 mb-4">
        @foreach($availableHandlers as $typeKey => $handler)
            @php $isActive = $typeKey === $activeType; @endphp
            <div class="col-md-4">
                <a href="{{ route('tenant.data-import.index', ['type' => $typeKey]) }}"
                   class="card h-100 text-decoration-none {{ $isActive ? 'border-2 border-'.$handler->color().' shadow-sm' : 'border' }}"
                   style="border-radius:.85rem;transition:all .15s;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="avatar-initial rounded bg-label-{{ $handler->color() }}"
                                  style="width:44px;height:44px;display:flex;align-items:center;justify-content:center;border-radius:.75rem!important;font-size:1.3rem;">
                                <i class="ti tabler-{{ $handler->icon() }} text-{{ $handler->color() }}"></i>
                            </span>
                            @if($isActive)
                                <span class="badge bg-{{ $handler->color() }}">{{ __('data_import.index.selected') }}</span>
                            @else
                                <span class="badge bg-label-secondary">{{ __('data_import.index.select') }}</span>
                            @endif
                        </div>
                        <h5 class="fw-bold text-heading mb-1">{{ $handler->label() }}</h5>
                        <p class="text-muted small mb-0">{{ $handler->description() }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        {{-- Upload Form --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="card-title mb-0">
                            <i class="ti tabler-cloud-upload me-2 text-{{ $activeHandler->color() }}"></i>
                            {{ __('data_import.index.upload_heading', ['type' => $activeHandler->label()]) }}
                        </h5>
                        <small class="text-muted">{{ __('data_import.index.upload_subheading') }}</small>
                    </div>
                    <a href="{{ route('tenant.data-import.template', $activeType) }}"
                       class="btn btn-sm btn-outline-success">
                        <i class="ti tabler-file-spreadsheet me-1"></i> {{ __('data_import.index.excel_template_btn') }}
                    </a>
                </div>
                <div class="card-body">
                    <form method="POST"
                          action="{{ route('tenant.data-import.upload') }}"
                          enctype="multipart/form-data"
                          id="dataImportUploadForm">
                        @csrf
                        <input type="hidden" name="type" value="{{ $activeType }}">

                        <div id="importDropZone"
                             class="border border-2 rounded-3 p-5 text-center mb-3"
                             style="border-color: var(--bs-primary) !important; border-style: dashed !important; cursor: pointer; transition: background .2s;"
                             onclick="document.getElementById('importSpreadsheetInput').click()"
                             ondragover="event.preventDefault(); this.style.background='rgba(115,103,240,.06)';"
                             ondragleave="this.style.background='';"
                             ondrop="handleImportFileDrop(event)">
                            <i class="ti tabler-file-upload text-primary" style="font-size:2.75rem;"></i>
                            <p class="mt-2 mb-1 fw-semibold text-heading">
                                {{ __('data_import.index.dropzone_title') }}
                            </p>
                            <p class="text-muted small mb-0">
                                {{ __('data_import.index.dropzone_hint') }}
                            </p>
                        </div>

                        <input type="file"
                               id="importSpreadsheetInput"
                               name="file"
                               accept=".xlsx,.xls,.csv"
                               class="d-none"
                               onchange="previewSelectedUploadFile(this)">

                        <div id="selectedFileBanner" class="d-none mb-3">
                            <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-label-success">
                                <i class="ti tabler-file-check text-success" style="font-size:1.6rem;"></i>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate" id="selectedFileName"></div>
                                    <div class="text-muted small" id="selectedFileSize"></div>
                                </div>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger" onclick="clearSelectedUploadFile()">
                                    <i class="ti tabler-x"></i>
                                </button>
                            </div>
                        </div>

                        @error('file')
                            <div class="text-danger small mb-3">{{ $message }}</div>
                        @enderror

                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-primary px-4" id="stageUploadBtn" disabled>
                                <i class="ti tabler-arrow-right me-1"></i>
                                {{ __('data_import.index.parse_preview_btn') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Expected Columns & Guide --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti tabler-columns me-2 text-primary"></i>
                        {{ __('data_import.index.columns_guide_title') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <strong>{{ __('data_import.index.collision_keys_label') }}</strong>
                        {{ __('data_import.types.'.$activeType.'.collision_hint') }}
                    </div>

                    <div class="mb-2 small fw-semibold text-muted text-uppercase">{{ __('data_import.index.required_columns') }}</div>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach($activeHandler->columnSchema() as $colKey => $colMeta)
                            @if(!empty($colMeta['required']))
                                @php
                                    $colTitle = \Illuminate\Support\Facades\Lang::has("data_import.fields.{$colKey}")
                                        ? __("data_import.fields.{$colKey}")
                                        : $colMeta['label'];
                                @endphp
                                <span class="badge bg-label-danger" title="{{ $colTitle }}"><code>{{ $colKey }}</code></span>
                            @endif
                        @endforeach
                    </div>

                    <div class="mb-2 small fw-semibold text-muted text-uppercase">{{ __('data_import.index.optional_columns') }}</div>
                    <div class="d-flex flex-wrap gap-1" style="max-height:175px;overflow-y:auto;">
                        @foreach($activeHandler->columnSchema() as $colKey => $colMeta)
                            @if(empty($colMeta['required']))
                                @php
                                    $colTitle = \Illuminate\Support\Facades\Lang::has("data_import.fields.{$colKey}")
                                        ? __("data_import.fields.{$colKey}")
                                        : $colMeta['label'];
                                @endphp
                                <span class="badge bg-label-secondary" title="{{ $colTitle }}"><code>{{ $colKey }}</code></span>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Import Batches --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="ti tabler-history me-2 text-primary"></i>
                {{ __('data_import.index.recent_batches_title') }}
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('data_import.index.col_file_type') }}</th>
                        <th>{{ __('data_import.index.col_uploaded_by') }}</th>
                        <th>{{ __('data_import.index.col_rows_summary') }}</th>
                        <th>{{ __('data_import.index.col_status') }}</th>
                        <th>{{ __('data_import.index.col_date') }}</th>
                        <th class="text-end">{{ __('data_import.index.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBatches as $batch)
                        @php $h = $availableHandlers->get($batch->type); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold text-heading">{{ $batch->original_filename }}</div>
                                <span class="badge bg-label-{{ $h?->color() ?? 'secondary' }} mt-1">
                                    {{ $h?->label() ?? $batch->type }}
                                </span>
                            </td>
                            <td class="small">{{ $batch->creator?->name ?? __('data_import.index.system_user') }}</td>
                            <td class="small">
                                @if($batch->isStaged())
                                    {{ __('data_import.index.summary_counts_staged', [
                                        'valid' => $batch->valid_rows,
                                        'collisions' => $batch->collision_rows,
                                        'errors' => $batch->error_rows,
                                    ]) }}
                                @else
                                    {{ __('data_import.index.summary_counts_done', [
                                        'created' => $batch->created_count,
                                        'updated' => $batch->updated_count,
                                        'skipped' => $batch->skipped_count,
                                        'excluded' => $batch->excluded_count,
                                    ]) }}
                                @endif
                            </td>
                            <td>
                                @if($batch->isStaged())
                                    <span class="badge bg-label-warning">{{ __('data_import.index.status_staged') }}</span>
                                @else
                                    <span class="badge bg-label-success">{{ __('data_import.index.status_completed') }}</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $batch->created_at?->format('d M Y, h:i A') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tenant.data-import.show', $batch) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        {{ $batch->isStaged() ? __('data_import.index.resume_preview') : __('data_import.index.view_summary') }}
                                    </a>
                                    @if($batch->isStaged())
                                        <form method="POST"
                                              action="{{ route('tenant.data-import.destroy', $batch) }}"
                                              onsubmit="return confirm(@js(__('data_import.index.discard_confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="{{ __('data_import.index.discard_title') }}">
                                                <i class="ti tabler-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-empty-state
                                    icon="database-import"
                                    color="primary"
                                    compact
                                    :title="__('data_import.index.empty_batches_title')"
                                    :description="__('data_import.index.empty_batches_desc')"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const invalidFileAlert = @json(__('data_import.index.invalid_file_alert'));

    function handleImportFileDrop(e) {
        e.preventDefault();
        const dropZone = document.getElementById('importDropZone');
        dropZone.style.background = '';
        const file = e.dataTransfer.files[0];
        if (!file) return;
        const input = document.getElementById('importSpreadsheetInput');
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        previewSelectedUploadFile(input);
    }

    function previewSelectedUploadFile(input) {
        const file = input.files[0];
        if (!file) return;
        const ext = file.name.split('.').pop().toLowerCase();
        if (!['xlsx', 'xls', 'csv'].includes(ext)) {
            alert(invalidFileAlert);
            clearSelectedUploadFile();
            return;
        }
        document.getElementById('selectedFileName').textContent = file.name;
        document.getElementById('selectedFileSize').textContent = (file.size / 1024).toFixed(1) + ' KB';
        document.getElementById('selectedFileBanner').classList.remove('d-none');
        document.getElementById('importDropZone').classList.add('d-none');
        document.getElementById('stageUploadBtn').removeAttribute('disabled');
    }

    function clearSelectedUploadFile() {
        document.getElementById('importSpreadsheetInput').value = '';
        document.getElementById('selectedFileBanner').classList.add('d-none');
        document.getElementById('importDropZone').classList.remove('d-none');
        document.getElementById('stageUploadBtn').setAttribute('disabled', '');
    }
</script>
@endpush
