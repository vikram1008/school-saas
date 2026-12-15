@extends('layouts.superadmin.superadmin')

@section('title', 'Subscription Management')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
    'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
  ])
@endsection

@section('page-style')
<style>
  #subscriptionsTable.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
    content: "−";
    background-color: var(--bs-secondary);
  }

  #subscriptionsTable > tbody > tr.child > td.child {
    padding: 0.75rem 1.25rem;
    background-color: rgba(var(--bs-primary-rgb), 0.03);
  }

  #subscriptionsTable > tbody > tr.child .subs-dtr-table td {
    padding: 0.45rem 0.35rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--bs-border-color);
  }

  #subscriptionsTable > tbody > tr.child .subs-dtr-table tr:last-child td {
    border-bottom: 0;
  }

  #subscriptionsTable > tbody > tr.child .subs-dtr-label {
    width: 32%;
    font-size: 0.74rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--bs-secondary-color);
    white-space: nowrap;
    padding-inline-end: 0.75rem !important;
  }

  #subscriptionsTable > tbody > tr.child .subs-dtr-value {
    font-size: 0.85rem;
    word-break: break-word;
  }

  #subscriptionsTable td.control {
    width: 40px;
    cursor: pointer;
  }

  .subs-dt-card .dt-length,
  .subs-dt-card .dt-search {
    margin-block: 0 !important;
  }

  .subs-dt-card .dt-layout-table {
    margin-top: 0 !important;
  }

  #subscriptionsTable thead th {
    background-color: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding-top: 0.85rem;
    padding-bottom: 0.85rem;
    white-space: nowrap;
    border-top: 0;
    border-bottom: 1px solid var(--bs-border-color);
  }

  #subscriptionsTable thead th.control {
    width: 40px;
    padding-inline: 0.75rem;
  }

  @media (max-width: 575.98px) {
    .subs-dt-card .dt-search,
    .subs-dt-card .dt-search label {
      width: 100%;
    }
    .subs-dt-card .dt-search label {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .subs-dt-card .dt-search .form-control {
      flex: 1 1 auto;
      min-width: 0;
      margin-inline-start: 0 !important;
    }
  }
</style>
@endsection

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
                <i class="icon-base ti tabler-terminal-2 text-info" style="font-size:1rem;"></i>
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

  {{-- ── Subscriptions DataTable ──────────────────────────────────── --}}
  <div class="card" style="border-radius:1rem; border:none;">
    <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 py-3 border-bottom" style="background:transparent;">
      <div class="d-flex align-items-center gap-2">
        <span class="avatar-initial rounded bg-label-warning" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
          <i class="icon-base ti tabler-receipt text-warning" style="font-size:1rem;"></i>
        </span>
        <div>
          <h5 class="mb-0 fw-bold">All School Subscriptions</h5>
          <p class="text-muted small mb-0">{{ $subscriptions->count() }} {{ Str::plural('school', $subscriptions->count()) }} with open cycles · Click <strong>+</strong> for breakdown</p>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <select class="form-select form-select-sm" id="statusFilter" style="min-width:170px;">
          <option value="">All Statuses</option>
          <option value="active">Active ({{ $stats['active'] }})</option>
          <option value="grace_warning">Grace Warning ({{ $stats['grace_warning'] }})</option>
          <option value="grace_readonly">Read-Only ({{ $stats['grace_readonly'] }})</option>
          <option value="suspended">Suspended ({{ $stats['suspended'] }})</option>
        </select>
      </div>
    </div>

    @if($subscriptions->isEmpty())
      <div class="card-body p-0">
        <x-empty-state
          icon="receipt-off"
          color="secondary"
          title="No subscriptions found."
        />
      </div>
    @else
      <div class="card-datatable subs-dt-card pt-0">
        <table class="datatables-basic table table-hover mb-0 w-100" id="subscriptionsTable">
          <thead>
            <tr>
              <th class="control" aria-label="Expand details"></th>
              <th>School</th>
              <th>Period</th>
              <th class="text-end">Amount Due</th>
              <th class="text-center">Overdue</th>
              <th class="text-center">Status</th>
              <th class="text-center">Actions</th>
              <th class="none">Billing Cycle</th>
              <th class="none">Students × Rate</th>
              <th class="none">Unpaid Cycles</th>
              <th class="none">Overdue Amount</th>
              <th class="none">Oldest Due Date</th>
              <th class="none">School Email</th>
            </tr>
          </thead>
          <tbody>
            @foreach($subscriptions as $sub)
              @php
                $rowBg = match ($sub->status) {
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
                $unpaidCount = $sub->unpaid_count ?? 1;
                $overdueCount = $sub->overdue_count ?? ($sub->days_overdue > 0 ? 1 : 0);
                $totalUnpaidAmount = $sub->total_unpaid_amount ?? $sub->amount_due;
                $totalOverdueAmount = $sub->total_overdue_amount ?? ($sub->days_overdue > 0 ? $sub->amount_due : 0);
                $periodEnd = $sub->latest_period_end ?? $sub->period_end;
              @endphp
              <tr data-status="{{ $sub->status }}" style="vertical-align:middle; {{ $rowBg ? 'background:' . $rowBg . ';' : '' }}">
                <td class="control"></td>

                {{-- School --}}
                <td data-order="{{ strtolower($sub->tenant->school_name) }}">
                  <div class="d-flex align-items-center gap-2">
                    @if($sub->tenant->hasLogo())
                      <img src="{{ $sub->tenant->logo_url }}" alt="{{ $sub->tenant->school_name }}"
                           style="width:36px;height:36px;object-fit:contain;border-radius:.55rem;background:var(--bs-body-bg);padding:2px;border:1px solid var(--bs-border-color);flex-shrink:0;">
                    @else
                      <span class="avatar-initial rounded fw-bold" style="width:36px;height:36px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;border-radius:.55rem!important;font-size:.78rem;background:var(--bs-primary-bg-subtle);color:var(--bs-primary);">
                        {{ mb_strtoupper(mb_substr($sub->tenant->school_name, 0, 2)) }}
                      </span>
                    @endif
                    <div>
                      <a href="{{ route('superadmin.subscriptions.show', $sub->tenant) }}" class="fw-semibold text-body d-block" style="font-size:.875rem;">
                        {{ $sub->tenant->school_name }}
                      </a>
                      <span class="text-muted small">{{ $sub->tenant->domains->first()?->domain ?? '—' }}</span>
                    </div>
                  </div>
                </td>

                {{-- Period --}}
                <td data-order="{{ $sub->period_start->timestamp }}">
                  <div class="fw-semibold small text-nowrap">
                    {{ $sub->period_start->format('d M Y') }}
                    <span class="text-muted mx-1">→</span>
                    {{ $periodEnd->format('d M Y') }}
                  </div>
                  <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                    @if($sub->resolvedPlanName())
                      <span class="badge bg-label-primary" style="font-size:.68rem;">
                        {{ $sub->resolvedPlanName() }}
                      </span>
                    @endif
                    <span class="badge bg-label-secondary" style="font-size:.68rem;">
                      {{ ucfirst(str_replace('_', ' ', $sub->billing_cycle)) }}
                    </span>
                    @if($unpaidCount > 1)
                      <span class="badge bg-label-danger" style="font-size:.68rem;">
                        {{ $unpaidCount }} unpaid cycles{{ $overdueCount > 0 ? " ({$overdueCount} overdue)" : '' }}
                      </span>
                    @endif
                  </div>
                </td>

                {{-- Amount Due --}}
                <td class="text-end fw-bold text-nowrap" data-order="{{ $totalUnpaidAmount }}">
                  ₹{{ number_format($totalUnpaidAmount) }}
                  @if($unpaidCount > 1)
                    <div class="text-muted fw-normal" style="font-size:.72rem;">across {{ $unpaidCount }} cycles</div>
                  @endif
                </td>

                {{-- Overdue --}}
                <td class="text-center text-nowrap" data-order="{{ $sub->days_overdue }}">
                  @if($sub->days_overdue > 0)
                    <span class="badge bg-danger fw-semibold" style="min-width:56px;">{{ $sub->days_overdue }}d</span>
                  @else
                    <span class="text-muted small">—</span>
                  @endif
                </td>

                {{-- Status --}}
                <td class="text-center text-nowrap">
                  <span class="badge rounded-pill bg-label-{{ $statusColors[$sub->status] ?? 'secondary' }}" style="font-size:.75rem; padding:.35em .9em;">
                    {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                  </span>
                </td>

                {{-- Actions --}}
                <td class="text-center text-nowrap">
                  <div class="d-flex justify-content-center gap-1">
                    <a href="{{ route('superadmin.subscriptions.show', $sub->tenant) }}"
                       class="btn btn-sm btn-icon btn-outline-primary" title="View History" style="border-radius:.55rem;">
                      <i class="icon-base ti tabler-eye"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-icon btn-outline-success" title="Mark Paid" style="border-radius:.55rem;"
                            data-bs-toggle="modal" data-bs-target="#markPaidModal{{ $sub->id }}">
                      <i class="icon-base ti tabler-check"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-icon btn-outline-warning" title="Waive" style="border-radius:.55rem;"
                            data-bs-toggle="modal" data-bs-target="#waiveModal{{ $sub->id }}">
                      <i class="icon-base ti tabler-gift"></i>
                    </button>
                    @if($sub->status === 'suspended')
                      <form action="{{ route('superadmin.subscriptions.reactivate', $sub->tenant) }}" method="POST"
                            onsubmit="return confirm('Reactivate {{ addslashes($sub->tenant->school_name) }}?')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-icon btn-outline-info" title="Reactivate" style="border-radius:.55rem;">
                          <i class="icon-base ti tabler-refresh"></i>
                        </button>
                      </form>
                    @endif
                  </div>
                </td>

                {{-- Expandable Child Details --}}
                <td>{{ ucfirst(str_replace('_', ' ', $sub->billing_cycle)) }}</td>
                <td>
                  <strong>{{ number_format($sub->student_count_snapshot) }}</strong> students × ₹{{ number_format($sub->per_student_rate) }}
                </td>
                <td>
                  {{ $unpaidCount }} {{ Str::plural('cycle', $unpaidCount) }}
                  @if($overdueCount > 0)
                    <span class="text-danger fw-semibold">({{ $overdueCount }} overdue)</span>
                  @endif
                </td>
                <td>
                  @if($totalOverdueAmount > 0)
                    <span class="text-danger fw-semibold">₹{{ number_format($totalOverdueAmount) }}</span>
                  @else
                    <span class="text-muted">₹0</span>
                  @endif
                </td>
                <td>{{ $sub->due_date->format('d M Y') }}</td>
                <td>
                  <a href="mailto:{{ $sub->tenant->email }}">{{ $sub->tenant->email }}</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

</div>

{{-- ── Action Modals (outside DataTable DOM) ───────────────────────── --}}
@foreach($subscriptions as $sub)
  @php
    $unpaidCount = $sub->unpaid_count ?? 1;
    $totalUnpaidAmount = $sub->total_unpaid_amount ?? $sub->amount_due;
    $periodEnd = $sub->latest_period_end ?? $sub->period_end;
  @endphp

  {{-- Mark Paid Modal --}}
  <div class="modal fade" id="markPaidModal{{ $sub->id }}" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content" style="border-radius:1rem; border:none;">
        <form action="{{ $unpaidCount > 1 ? route('superadmin.subscriptions.mark-all-paid', $sub->tenant) : route('superadmin.subscriptions.mark-paid', $sub) }}" method="POST">
          @csrf
          <div class="modal-header border-bottom" style="background:var(--bs-success-bg-subtle);">
            <h5 class="modal-title d-flex align-items-center gap-2">
              <span class="avatar-initial rounded bg-label-success" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                <i class="icon-base ti tabler-check text-success" style="font-size:1rem;"></i>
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
            <div class="mb-0">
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
                <i class="icon-base ti tabler-gift text-warning" style="font-size:1rem;"></i>
              </span>
              {{ $unpaidCount > 1 ? "Waive All {$unpaidCount} Unpaid Cycles" : 'Waive Subscription' }}
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="p-3 rounded-3 mb-3" style="background:var(--bs-warning-bg-subtle); border:1px solid var(--bs-warning-border-subtle);">
              <p class="small mb-0">Waiving <strong class="text-warning">₹{{ number_format($totalUnpaidAmount) }}</strong> for <strong>{{ $sub->tenant->school_name }}</strong>{{ $unpaidCount > 1 ? " ({$unpaidCount} unpaid cycles)" : '' }}. Next active cycle will continue automatically.</p>
            </div>
            <div class="mb-0">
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
@endforeach

@endsection

@section('vendor-script')
  @vite([
    'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
  ])
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const tableEl = document.getElementById('subscriptionsTable');
    const statusFilterEl = document.getElementById('statusFilter');

    if (!tableEl || typeof window.DataTable === 'undefined') {
      return;
    }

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

    window.DataTable.ext.search.push(function (settings, data, dataIndex) {
      if (settings.nTable !== tableEl) {
        return true;
      }

      const selectedStatus = statusFilterEl ? statusFilterEl.value : '';
      if (!selectedStatus) {
        return true;
      }

      const rowNode = settings.aoData[dataIndex]?.nTr;
      return rowNode ? rowNode.dataset.status === selectedStatus : true;
    });

    const dt = new window.DataTable(tableEl, {
      order: [[4, 'desc']],
      pageLength: 15,
      lengthMenu: [10, 15, 25, 50, 100],
      layout: {
        topStart: {
          rowClass: 'row mx-0 px-4 py-3 my-0 justify-content-between align-items-center border-bottom gap-2',
          features: [
            {
              pageLength: {
                menu: [10, 15, 25, 50, 100],
                text: 'Show _MENU_ schools'
              }
            }
          ]
        },
        topEnd: {
          search: {
            placeholder: 'Search school, domain, cycle...'
          }
        },
        bottomStart: {
          rowClass: 'row mx-0 px-4 py-3 my-0 justify-content-between align-items-center border-top gap-2',
          features: ['info']
        },
        bottomEnd: 'paging'
      },
      columnDefs: [
        {
          targets: 0,
          className: 'control',
          orderable: false,
          searchable: false,
          responsivePriority: 1
        },
        { targets: 1, responsivePriority: 1 },
        { targets: 2, responsivePriority: 3 },
        { targets: 3, responsivePriority: 2 },
        { targets: 4, responsivePriority: 2 },
        { targets: 5, responsivePriority: 2 },
        {
          targets: 6,
          orderable: false,
          searchable: false,
          responsivePriority: 1
        }
      ],
      language: {
        search: '',
        searchPlaceholder: 'Search school, domain, cycle...',
        lengthMenu: 'Show _MENU_ schools',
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
            const hiddenCols = columns.filter(function (col) {
              return col.hidden && col.title !== '';
            });

            if (!hiddenCols.length) {
              return false;
            }

            const rowsHtml = hiddenCols
              .map(function (col) {
                return `<tr data-dt-row="${col.rowIndex}" data-dt-column="${col.columnIndex}">
                  <td class="subs-dtr-label">${escapeHtml(col.title)}</td>
                  <td class="subs-dtr-value">${col.data}</td>
                </tr>`;
              })
              .join('');

            const wrapper = document.createElement('div');
            const table = document.createElement('table');
            table.className = 'table table-sm table-borderless subs-dtr-table mb-0';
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
        if (!container) {
          return;
        }
        container.querySelectorAll('.dt-layout-table').forEach((el) => {
          el.classList.remove('row', 'mt-2');
        });
        container.querySelectorAll('.dt-layout-full').forEach((el) => {
          el.classList.remove('col-md', 'col-12');
        });
      }
    });

    if (statusFilterEl) {
      statusFilterEl.addEventListener('change', function () {
        dt.draw();
      });
    }
  });
</script>
@endpush
