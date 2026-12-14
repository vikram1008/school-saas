@extends('layouts.tenant')

@section('title', 'Parents')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 55%, #3b82f6 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.1); top: -60px; right: -50px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.07); bottom: -35px; left: 40px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-users-group" style="font-size:.85rem;"></i>
                        People
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Parents / अभिभावक</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Parent accounts are auto-created when students are admitted to the school.</p>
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

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('tenant.parents.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Search</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="icon-base ti tabler-search"></i>
                            </span>
                            <input type="text" name="search" class="form-control"
                                   placeholder="Name or Mobile..."
                                   value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                Active
                            </option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                Inactive
                            </option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="icon-base ti tabler-filter me-1"></i> Filter
                            </button>
                            <a href="{{ route('tenant.parents.index') }}"
                               class="btn btn-outline-secondary">
                                <i class="icon-base ti tabler-x"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                All Parents
                <span class="badge bg-label-primary ms-1">{{ $parents->total() }}</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Parent / अभिभावक</th>
                        <th>Mobile / Login</th>
                        <th>Children</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($parents as $parent)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm">
                                        <span class="avatar-initial rounded-circle bg-label-info">
                                            {{ strtoupper(substr($parent->first_name, 0, 1)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <a href="{{ route('tenant.parents.show', $parent) }}"
                                           class="fw-semibold text-body d-block">
                                            {{ $parent->full_name }}
                                        </a>
                                        @if($parent->first_name_hi)
                                            <span class="text-muted small">
                                                {{ $parent->full_name_hi }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @php
                                    $rawParentMobile = $parent->mobile ?? $parent->phone;
                                    $parentLoginDisplay = $parent->user?->displayLoginId();
                                    $showFullContact = $canViewContactInfo ?? (bool) (auth('tenant')->user()?->isSchoolAdmin() || auth('tenant')->user()?->hasPermission('can_view_student_contact_info'));
                                @endphp
                                <p class="fw-semibold mb-0 small font-monospace">
                                    {{ $rawParentMobile ? ($showFullContact ? $rawParentMobile : \App\Helpers\Helpers::maskPhone($rawParentMobile)) : '—' }}
                                </p>
                                <p class="text-muted small mb-0 font-monospace">
                                    Login ID: {{ $parentLoginDisplay && $parentLoginDisplay !== '—' ? ($showFullContact ? $parentLoginDisplay : \App\Helpers\Helpers::maskLoginId($parentLoginDisplay)) : '—' }}
                                </p>
                            </td>
                            <td>
                                @forelse($parent->students as $student)
                                    <span class="badge bg-label-primary mb-1">
                                        {{ $student->full_name }}
                                        ({{ $student->class_section }})
                                    </span><br>
                                @empty
                                    <span class="text-muted small">No children linked</span>
                                @endforelse
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-{{ $parent->is_active ? 'success' : 'secondary' }}">
                                    {{ $parent->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('tenant.parents.show', $parent) }}"
                                       class="btn btn-sm btn-icon btn-outline-primary"
                                       title="View">
                                        <i class="icon-base ti tabler-eye"></i>
                                    </a>
                                    @if(auth('tenant')->user()?->hasPermission('can_manage_parents'))
                                    <a href="{{ route('tenant.parents.edit', $parent) }}"
                                       class="btn btn-sm btn-icon btn-outline-warning"
                                       title="Edit">
                                        <i class="icon-base ti tabler-edit"></i>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-0">
                                <x-empty-state
                                    icon="user-off"
                                    color="info"
                                    title="No Parents Found"
                                    description="No parents found. They are auto-created when students are admitted."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($parents->hasPages())
            <div class="card-footer">{{ $parents->links() }}</div>
        @endif
    </div>

</div>
@endsection