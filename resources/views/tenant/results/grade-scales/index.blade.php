@extends('layouts.tenant')

@section('title', __('grade_scales.page_title'))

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
                        {{ __('grade_scales.badge') }}
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">{{ __('grade_scales.heading') }}</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">{{ __('grade_scales.subheading', ['year' => $activeYear?->name ?? __('grade_scales.active_year_fallback')]) }}</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <form action="{{ route('tenant.results.grade-scales.apply-default') }}"
                          method="POST"
                          onsubmit="return confirm('{{ __('grade_scales.confirm_apply_default') }}')">
                        @csrf
                        <button type="submit" class="btn fw-semibold px-3"
                                style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                            <i class="icon-base ti tabler-template me-1"></i> {{ __('grade_scales.apply_default') }}
                        </button>
                    </form>
                    <button type="button" class="btn fw-semibold px-3"
                            style="background: #fff; color: #0284c7; border-radius: .75rem; border: none; box-shadow: 0 4px 12px rgba(0,0,0,.1);"
                            data-bs-toggle="modal" data-bs-target="#addGradeModal">
                        <i class="icon-base ti tabler-plus me-1"></i> {{ __('grade_scales.add_grade') }}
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
                        <th>{{ __('grade_scales.table.grade') }}</th>
                        <th>{{ __('grade_scales.table.range') }}</th>
                        <th>{{ __('grade_scales.table.grade_point') }}</th>
                        <th>{{ __('grade_scales.table.description') }}</th>
                        <th class="text-center">{{ __('grade_scales.table.color') }}</th>
                        <th class="text-center">{{ __('grade_scales.table.action') }}</th>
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
                                @php
                                    $localizedDesc = \App\Support\LocaleManager::localizedValue($scale, 'description', '—');
                                @endphp
                                <p class="mb-0">{{ $localizedDesc }}</p>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $scale->color ?? 'secondary' }}">
                                    {{ $scale->color ?? 'secondary' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <form action="{{ route('tenant.results.grade-scales.destroy', $scale) }}"
                                      method="POST"
                                      onsubmit="return confirm('{{ __('grade_scales.confirm_delete', ['grade' => $scale->grade]) }}')">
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
                                    title="{{ __('grade_scales.empty.title') }}"
                                >
                                    <x-slot:action>
                                        <form action="{{ route('tenant.results.grade-scales.apply-default') }}" method="POST">
                                            @csrf
                                            <x-button type="submit" variant="primary" size="sm" icon="check" class="rounded-pill">
                                                {{ __('grade_scales.empty.action') }}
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
                    <h5 class="modal-title">{{ __('grade_scales.modal.title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">
                                {{ __('grade_scales.modal.grade') }} <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="grade" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.grade_placeholder') }}" required maxlength="5">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('grade_scales.modal.min_percentage') }}</label>
                            <input type="number" name="min_percentage" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.min_placeholder') }}" min="0" max="100" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('grade_scales.modal.max_percentage') }}</label>
                            <input type="number" name="max_percentage" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.max_placeholder') }}" min="0" max="100" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold">{{ __('grade_scales.modal.grade_point') }}</label>
                            <input type="number" name="grade_point" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.grade_point_placeholder') }}" step="0.1" min="0">
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label fw-semibold">{{ __('grade_scales.modal.description') }}</label>
                            <input type="text" name="description" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.description_placeholder') }}"
                                   data-hindi-target="[name='description_hi']">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                {{ __('grade_scales.modal.description_hi') }} <span class="badge bg-label-warning">हिं</span>
                            </label>
                            <input type="text" name="description_hi" class="form-control"
                                   placeholder="{{ __('grade_scales.modal.description_hi_placeholder') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('grade_scales.modal.color') }}</label>
                            <select name="color" class="form-select">
                                @foreach(__('grade_scales.colors') as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('grade_scales.modal.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('grade_scales.modal.submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection