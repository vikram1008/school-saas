@extends('layouts.superadmin.superadmin')

@section('title', 'Subscription Management')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

  {{-- ── Hero Banner ──────────────────────────────────────────────── --}}
  <x-hero-banner
    badge="Billing & Subscriptions"
    badgeIcon="receipt"
    title="Subscription Management"
    subtitle="Monitor and manage all school subscriptions and billing cycles."
    gradient="dark"
  >
    <x-slot:stats>
      @if($overdueRevenue > 0)
        <div class="app-hero-stat-box" style="background: rgba(255,75,75,.15); border-color: rgba(255,75,75,.3);">
          <div style="color:rgba(255,255,255,.7); font-size:.72rem; margin-bottom:.15rem;">Revenue at Risk</div>
          <div style="color:#ff6b6b; font-weight:800; font-size:1.2rem;">₹{{ number_format($overdueRevenue) }}</div>
        </div>
      @endif

      <form action="{{ route('superadmin.subscriptions.run-check') }}" method="POST">
        @csrf
        <x-button type="submit" variant="warning" icon="refresh" class="fw-semibold px-4 shadow-sm" onclick="return confirm('Run subscription check now?')">
          Run Check
        </x-button>
      </form>
    </x-slot:stats>
  </x-hero-banner>

  {{-- ── Alerts ──────────────────────────────────────────────────── --}}
  @if(session('success'))
    <x-alert color="success" class="mb-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>{{ session('success') }}</span>
        @if(session('check_output'))
          <button type="button" class="btn btn-sm btn-outline-success fw-semibold" data-bs-toggle="modal" data-bs-target="#checkOutputModal">
            <i class="icon-base ti tabler-file-text me-1"></i> View Details
          </button>
        @endif
      </div>
    </x-alert>
  @endif

  @if(session('check_output'))
    <div class="modal fade" id="checkOutputModal" tabindex="-1" aria-labelledby="checkOutputModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:1rem; border:none;">
          <div class="modal-header border-bottom" style="background:var(--bs-info-bg-subtle);">
            <h5 class="modal-title d-flex align-items-center gap-2" id="checkOutputModalLabel">
              <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                <i class="ti tabler-terminal-2 text-info" style="font-size:1rem;"></i>
              </span>
              Subscription Check Details
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <pre class="mb-0 p-3 rounded-3 small bg-dark text-light" style="white-space: pre; overflow-x: auto; font-family: var(--bs-font-monospace); line-height: 1.55;">{{ trim(session('check_output')) }}</pre>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
  @endif

  {{-- ── Stat Cards ───────────────────────────────────────────────── --}}
  <div class="row g-4 mb-5">

    <div class="col-sm-6 col-lg-3">
      <x-stat-card
        title="Total Schools"
        value="{{ $stats['total'] }}"
        icon="school"
        color="primary"
        badge="Total"
      />
    </div>

    <div class="col-sm-6 col-lg-3">
      <x-stat-card
        title="Active"
        value="{{ $stats['active'] }}"
        icon="circle-check"
        color="success"
        badge="Healthy"
      />
    </div>

    <div class="col-sm-6 col-lg-3">
      <x-stat-card
        title="In Grace Period"
        value="{{ $stats['grace_warning'] + $stats['grace_readonly'] }}"
        icon="alert-triangle"
        color="warning"
        badge="At Risk"
      />
    </div>

    <div class="col-sm-6 col-lg-3">
      <x-stat-card
        title="Suspended"
        value="{{ $stats['suspended'] }}"
        icon="lock"
        color="danger"
        badge="Locked"
      />
    </div>

  </div>

  {{-- ── Subscriptions Table ──────────────────────────────────────── --}}
  <div class="card" style="border-radius:1rem; border:none;">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 py-3 border-bottom" style="background:transparent;">
      <div class="d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
          <i class="ti tabler-receipt text-warning" style="font-size:1rem;"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">All School Subscriptions</h5>
          <p class="text-muted small mb-0">Current billing cycle per school</p>
        </div>
      </div>
      <div class="d-flex gap-2">
        <select class="form-select" id="statusFilter" style="width:auto;" onchange="filterTable()">
          <option value="">All Statuses</option>
          <option value="active">Active</option>
          <option value="grace_warning">Grace Warning</option>
          <option value="grace_readonly">Read-Only</option>
          <option value="suspended">Suspended</option>
        </select>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover mb-0" id="subscriptionsTable">
        <thead>
          <tr style="font-size:.72rem; letter-spacing:.06em; text-transform:uppercase;">
            <th style="min-width:180px; white-space:nowrap; padding-left:1.5rem;">School</th>
            <th style="white-space:nowrap;">Cycle</th>
            <th style="min-width:180px; white-space:nowrap;">Period</th>
            <th class="text-center" style="white-space:nowrap;">Students</th>
            <th class="text-end" style="white-space:nowrap;">Amount Due</th>
            <th class="text-center" style="white-space:nowrap;">Overdue</th>
            <th class="text-center" style="white-space:nowrap;">Status</th>
            <th class="text-center" style="white-space:nowrap;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($subscriptions as $sub)
            @php
              $rowBg = match($sub->status) {
                'grace_warning'  => 'rgba(255,171,0,.04)',
                'grace_readonly' => 'rgba(255,100,0,.05)',
                'suspended'      => 'rgba(255,75,75,.05)',
                default          => '',
              };
              $statusColors = [
                'active'         => 'success',
                'grace_warning'  => 'warning',
                'grace_readonly' => 'danger',
                'suspended'      => 'dark',
              ];
            @endphp
            <tr data-status="{{ $sub->status }}" style="vertical-align:middle; {{ $rowBg ? 'background:'.$rowBg.';' : '' }}">

              {{-- School --}}
              <td style="padding-left:1.5rem;">
                <div class="d-flex align-items-center gap-2">
                  <span class="avatar-initial rounded fw-bold" style="width:36px;height:36px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;border-radius:.55rem!important;font-size:.78rem;background:var(--bs-primary-bg-subtle);color:var(--bs-primary);">
                    {{ mb_strtoupper(mb_substr($sub->tenant->school_name, 0, 2)) }}
                  </span>
                  <div>
                    <a href="{{ route('superadmin.subscriptions.show', $sub->tenant) }}" class="fw-semibold text-body d-block" style="font-size:.875rem;">
                      {{ $sub->tenant->school_name }}
                    </a>
                    <span class="text-muted small">{{ $sub->tenant->domains->first()?->domain ?? '—' }}</span>
                  </div>
                </div>
              </td>

              {{-- Cycle --}}
              <td>
                <span class="badge bg-label-secondary">{{ ucfirst(str_replace('_', ' ', $sub->billing_cycle)) }}</span>
              </td>

              {{-- Period --}}
              <td>
                @php
                  $unpaidCount = $sub->unpaid_count ?? 1;
                  $overdueCount = $sub->overdue_count ?? ($sub->days_overdue > 0 ? 1 : 0);
                  $totalUnpaidAmount = $sub->total_unpaid_amount ?? $sub->amount_due;
                  $periodEnd = $sub->latest_period_end ?? $sub->period_end;
                @endphp
                <span class="small fw-semibold">{{ $sub->period_start->format('d M Y') }}</span>
                <span class="text-muted small mx-1">→</span>
                <span class="small fw-semibold">{{ $periodEnd->format('d M Y') }}</span>
                @if($unpaidCount > 1)
                  <div class="mt-1">
                    <span class="badge bg-label-danger" style="font-size:.68rem;">
                      {{ $unpaidCount }} unpaid cycles{{ $overdueCount > 0 ? " ({$overdueCount} overdue)" : '' }}
                    </span>
                  </div>
                @endif
              </td>

              {{-- Students --}}
              <td class="text-center fw-semibold">{{ number_format($sub->student_count_snapshot) }}</td>

              {{-- Amount --}}
              <td class="text-end fw-bold">
                ₹{{ number_format($totalUnpaidAmount) }}
                @if($unpaidCount > 1)
                  <div class="text-muted fw-normal" style="font-size:.72rem;">across {{ $unpaidCount }} cycles</div>
                @endif
              </td>

              {{-- Overdue --}}
              <td class="text-center">
                @if($sub->days_overdue > 0)
                  <span class="badge bg-danger fw-semibold" style="min-width:60px;">{{ $sub->days_overdue }}d</span>
                @else
                  <span class="text-muted small">—</span>
                @endif
              </td>

              {{-- Status --}}
              <td class="text-center">
                <span class="badge rounded-pill bg-label-{{ $statusColors[$sub->status] ?? 'secondary' }}" style="font-size:.75rem; padding:.35em .9em;">
                  {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                </span>
              </td>

              {{-- Actions --}}
              <td class="text-center">
                <div class="d-flex justify-content-center gap-1">
                  <a href="{{ route('superadmin.subscriptions.show', $sub->tenant) }}"
                     class="btn btn-sm btn-icon btn-outline-primary" title="View History" style="border-radius:.55rem;">
                    <i class="icon-base ti tabler-eye"></i>
                  </a>
                  @if(in_array($sub->status, ['grace_warning', 'grace_readonly', 'suspended']))
                    <button type="button" class="btn btn-sm btn-icon btn-outline-success" title="Mark Paid" style="border-radius:.55rem;"
                            data-bs-toggle="modal" data-bs-target="#markPaidModal{{ $sub->id }}">
                      <i class="icon-base ti tabler-check"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-icon btn-outline-warning" title="Waive" style="border-radius:.55rem;"
                            data-bs-toggle="modal" data-bs-target="#waiveModal{{ $sub->id }}">
                      <i class="icon-base ti tabler-gift"></i>
                    </button>
                  @endif
                  @if($sub->status === 'suspended')
                    <form action="{{ route('superadmin.subscriptions.reactivate', $sub->tenant) }}" method="POST"
                          onsubmit="return confirm('Reactivate {{ $sub->tenant->school_name }}?')">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-icon btn-outline-info" title="Reactivate" style="border-radius:.55rem;">
                        <i class="icon-base ti tabler-refresh"></i>
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>

            {{-- Mark Paid Modal --}}
            <div class="modal fade" id="markPaidModal{{ $sub->id }}" tabindex="-1">
              <div class="modal-dialog">
                <div class="modal-content" style="border-radius:1rem; border:none;">
                  <form action="{{ $unpaidCount > 1 ? route('superadmin.subscriptions.mark-all-paid', $sub->tenant) : route('superadmin.subscriptions.mark-paid', $sub) }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom" style="background:var(--bs-success-bg-subtle);">
                      <h5 class="modal-title d-flex align-items-center gap-2">
                        <span class="avatar-initial rounded bg-label-success" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                          <i class="ti tabler-check text-success" style="font-size:1rem;"></i>
                        </span>
                        {{ $unpaidCount > 1 ? "Mark All {$unpaidCount} Cycles as Paid" : 'Mark as Paid' }}
                      </h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="p-3 rounded-3 mb-3" style="background:var(--bs-info-bg-subtle); border:1px solid var(--bs-info-border-subtle);">
                        <p class="small mb-1"><strong>{{ $sub->tenant->school_name }}</strong></p>
                        <p class="small mb-0">Amount due: <strong class="text-success">₹{{ number_format($totalUnpaidAmount) }}</strong>
                          · {{ $sub->period_start->format('d M Y') }} → {{ $periodEnd->format('d M Y') }}
                          @if($unpaidCount > 1)
                            ({{ $unpaidCount }} cycles)
                          @endif
                        </p>
                      </div>
                      <div class="mb-3">
                        <label class="form-label fw-semibold">Amount Received <span class="text-danger">*</span></label>
                        <div class="input-group">
                          <span class="input-group-text fw-bold">₹</span>
                          <input type="number" name="amount_paid" class="form-control" value="{{ $totalUnpaidAmount }}" step="0.01" min="0" required>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label fw-semibold">Payment Reference</label>
                        <input type="text" name="payment_reference" class="form-control" placeholder="UPI ref, cheque no, transaction ID...">
                      </div>
                      <div class="mb-3">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-success fw-semibold">
                        <i class="icon-base ti tabler-check me-1"></i> Confirm Payment
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            {{-- Waive Modal --}}
            <div class="modal fade" id="waiveModal{{ $sub->id }}" tabindex="-1">
              <div class="modal-dialog">
                <div class="modal-content" style="border-radius:1rem; border:none;">
                  <form action="{{ $unpaidCount > 1 ? route('superadmin.subscriptions.waive-all', $sub->tenant) : route('superadmin.subscriptions.waive', $sub) }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom" style="background:var(--bs-warning-bg-subtle);">
                      <h5 class="modal-title d-flex align-items-center gap-2">
                        <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                          <i class="ti tabler-gift text-warning" style="font-size:1rem;"></i>
                        </span>
                        {{ $unpaidCount > 1 ? "Waive All {$unpaidCount} Unpaid Cycles" : 'Waive Subscription' }}
                      </h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="p-3 rounded-3 mb-3" style="background:var(--bs-warning-bg-subtle); border:1px solid var(--bs-warning-border-subtle);">
                        <p class="small mb-0">Waiving <strong class="text-warning">₹{{ number_format($totalUnpaidAmount) }}</strong> for <strong>{{ $sub->tenant->school_name }}</strong>{{ $unpaidCount > 1 ? " ({$unpaidCount} unpaid cycles)" : '' }}. Next active cycle will continue automatically.</p>
                      </div>
                      <div class="mb-3">
                        <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Reason for waiving this subscription..." required></textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-warning fw-semibold">
                        <i class="icon-base ti tabler-gift me-1"></i> Confirm Waive
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

          @empty
            <tr>
              <td colspan="8" class="p-0">
                <x-empty-state
                  icon="receipt-off"
                  color="secondary"
                  title="No subscriptions found."
                />
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

</div>

@push('scripts')
<script>
  function filterTable() {
    const filter = document.getElementById('statusFilter').value;
    const rows   = document.querySelectorAll('#subscriptionsTable tbody tr[data-status]');
    rows.forEach(row => {
      row.style.display = (!filter || row.dataset.status === filter) ? '' : 'none';
    });
  }
</script>
@endpush

@endsection