@extends('layouts.tenant')

@section('title', 'Audit Trail & Activity Logs')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #1e293b 0%, #334155 55%, #475569 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.05); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.03); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-shield-lock" style="font-size:.85rem;"></i>
                        Security & Compliance
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">Audit Trail & Activity Logs / ऑडिट ट्रेल</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.8);">Track, inspect, and verify all administrative modifications, deletions, and operational events across {{ tenant('school_name') }}.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.activity-logs.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Search / खोज</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Description, IP, or action...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Action / क्रिया</label>
                        <select name="action" class="form-select">
                            <option value="">All Actions</option>
                            @foreach($actions as $act)
                                <option value="{{ $act }}" @selected($selectedAction === $act)>
                                    {{ ucwords(str_replace('_', ' ', $act)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Performed By / प्रयोक्ता</label>
                        <select name="user_id" class="form-select">
                            <option value="">All Users</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected($selectedUser == $u->id)>
                                    {{ $u->name }} ({{ ucwords(str_replace('_', ' ', $u->role)) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div class="col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-primary w-100" title="Filter">
                            <i class="icon-base ti tabler-filter"></i>
                        </button>
                        <a href="{{ route('tenant.activity-logs.index') }}" class="btn btn-outline-secondary" title="Reset">
                            <i class="icon-base ti tabler-refresh"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Activity Table Card --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="icon-base ti tabler-history me-2 text-primary"></i>
                Logged Events ({{ $logs->total() }})
            </h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 180px;">User</th>
                        <th style="width: 150px;">Action</th>
                        <th>Description</th>
                        <th style="width: 140px;">IP / Device</th>
                        <th style="width: 170px;">Timestamp</th>
                        <th style="width: 80px;" class="text-center">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $actionColor = match($log->action) {
                                'fee_collected' => 'success',
                                'tc_issued' => 'warning',
                                'tc_cancelled' => 'danger',
                                'student_promoted' => 'primary',
                                'exam_published' => 'success',
                                'exam_unpublished' => 'secondary',
                                default => 'info',
                            };
                        @endphp
                        <tr>
                            <td>
                                @if($log->user)
                                    <div class="fw-semibold text-heading">{{ $log->user->name }}</div>
                                    <span class="badge bg-label-secondary small py-0 px-1">
                                        {{ ucwords(str_replace('_', ' ', $log->user->role)) }}
                                    </span>
                                @else
                                    <span class="text-muted fst-italic">System / Guest</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-label-{{ $actionColor }} text-capitalize">
                                    {{ str_replace('_', ' ', $log->action) }}
                                </span>
                            </td>
                            <td>
                                <div class="text-wrap" style="max-width: 450px;">
                                    {{ $log->description }}
                                </div>
                            </td>
                            <td>
                                <div class="small font-monospace text-muted">{{ $log->ip_address ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $log->created_at?->format('d M Y, h:i A') }}</div>
                                <div class="small text-muted">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="text-center">
                                @if(!empty($log->properties))
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#propsModal{{ $log->id }}"
                                            title="View Metadata">
                                        <i class="icon-base ti tabler-code"></i>
                                    </button>

                                    {{-- Modal --}}
                                    <div class="modal fade" id="propsModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content text-start">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Event Metadata #{{ $log->id }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <pre class="bg-dark text-light p-3 rounded mb-0" style="max-height: 350px; overflow-y: auto; font-size: 12px;"><code>{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center">
                                    <i class="icon-base ti tabler-history-off text-muted mb-2" style="font-size: 3rem;"></i>
                                    <h6 class="text-muted mb-1">No Activity Logs Found</h6>
                                    <p class="text-muted small mb-0">System and administrative events will appear here automatically.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="card-footer d-flex justify-content-between align-items-center py-3">
                <div class="small text-muted">
                    Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} entries
                </div>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
