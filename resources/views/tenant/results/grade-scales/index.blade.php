@extends('layouts.tenant')

@section('title', 'Grade Scale')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 55%, #075985 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-award" style="font-size:.85rem;"></i>
                        Grading Rules
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Grade Scale / ग्रेड स्केल</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Configure percentage thresholds, remarks, and GPA for {{ $activeYear?->name ?? 'active year' }}.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <form action="{{ route('tenant.results.grade-scales.apply-default') }}"
                          method="POST"
                          onsubmit="return confirm('Apply CBSE grade scale? This will replace existing grades.')">
                        @csrf
                        <button type="submit" class="btn fw-semibold px-3"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="icon-base ti tabler-template me-1"></i> Apply CBSE Default
                        </button>
                    </form>
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: #fff; color: #0284c7; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);"
                            data-bs-toggle="modal" data-bs-target="#addGradeModal">
                        <i class="icon-base ti tabler-plus me-1"></i> Add Grade
                    </button>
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

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Grade</th>
                        <th>Range (%)</th>
                        <th>Grade Point</th>
                        <th>Description</th>
                        <th class="text-center">Color</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($scales as $scale)
                        <tr>
                            <td>
                                <span class="badge bg-{{ $scale->color ?? 'secondary' }} fs-6 px-3">
                                    {{ $scale->grade }}
                                </span>
                            </td>
                            <td class="fw-semibold">
                                {{ $scale->min_percentage }}% — {{ $scale->max_percentage }}%
                            </td>
                            <td>{{ $scale->grade_point }}</td>
                            <td>
                                <p class="mb-0">{{ $scale->description ?? '—' }}</p>
                                @if($scale->description_hi)
                                    <p class="text-muted small mb-0">
                                        <span class="badge bg-label-warning me-1">हिं</span>
                                        {{ $scale->description_hi }}
                                    </p>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $scale->color ?? 'secondary' }}">
                                    {{ $scale->color ?? 'secondary' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <form action="{{ route('tenant.results.grade-scales.destroy', $scale) }}"
                                      method="POST"
                                      onsubmit="return confirm('Delete grade {{ $scale->grade }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-icon btn-outline-danger">
                                        <i class="icon-base ti tabler-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-empty-state
                                    icon="award"
                                    color="primary"
                                    title="No grade scale defined."
                                >
                                    <x-slot:action>
                                        <form action="{{ route('tenant.results.grade-scales.apply-default') }}" method="POST">
                                            @csrf
                                            <x-button type="submit" variant="primary" size="sm" icon="check" class="rounded-pill">
                                                Apply CBSE Default Scale
                                            </x-button>
                                        </form>
                                    </x-slot:action>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- Add Grade Modal --}}
<div class="modal fade" id="addGradeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.results.grade-scales.store') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                <div class="modal-header">
                    <h5 class="modal-title">Add Grade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                Grade <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="grade" class="form-control"
                                   placeholder="e.g. A1" required maxlength="5">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">Min %</label>
                            <input type="number" name="min_percentage" class="form-control"
                                   placeholder="e.g. 91" min="0" max="100" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">Max %</label>
                            <input type="number" name="max_percentage" class="form-control"
                                   placeholder="e.g. 100" min="0" max="100" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">Grade Point</label>
                            <input type="number" name="grade_point" class="form-control"
                                   placeholder="e.g. 10.0" step="0.1" min="0">
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label fw-semibold">Description</label>
                            <input type="text" name="description" class="form-control"
                                   placeholder="e.g. Outstanding"
                                   data-hindi-target="[name='description_hi']">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                विवरण <span class="badge bg-label-warning">हिं</span>
                            </label>
                            <input type="text" name="description_hi" class="form-control"
                                   placeholder="जैसे: उत्कृष्ट">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Color</label>
                            <select name="color" class="form-select">
                                @foreach(['success'=>'Green (success)','primary'=>'Blue (primary)','info'=>'Cyan (info)','warning'=>'Yellow (warning)','danger'=>'Red (danger)','secondary'=>'Grey (secondary)'] as $val=>$lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection