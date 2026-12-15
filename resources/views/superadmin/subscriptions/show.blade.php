@extends('layouts.superadmin.superadmin')

@section('title', $school->school_name . ' — Subscription History')

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
        'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
    ])
@endsection

@section('page-style')
<style>
    #billingHistoryTable.dataTable.dtr-column > tbody > tr.dtr-expanded > td.control::before {
        content: "−";
        background-color: var(--bs-secondary);
    }

    #billingHistoryTable > tbody > tr.child > td.child {
        padding: 0.75rem 1.25rem;
        background-color: rgba(var(--bs-primary-rgb), 0.03);
    }

    #billingHistoryTable > tbody > tr.child .billing-dtr-table td {
        padding: 0.45rem 0.35rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--bs-border-color);
    }

    #billingHistoryTable > tbody > tr.child .billing-dtr-table tr:last-child td {
        border-bottom: 0;
    }

    #billingHistoryTable > tbody > tr.child .billing-dtr-label {
        width: 32%;
        font-size: 0.74rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--bs-secondary-color);
        white-space: nowrap;
        padding-inline-end: 0.75rem !important;
    }

    #billingHistoryTable > tbody > tr.child .billing-dtr-value {
        font-size: 0.85rem;
        word-break: break-word;
    }

    #billingHistoryTable td.control {
        width: 40px;
        cursor: pointer;
    }

    .billing-dt-card .dt-length,
    .billing-dt-card .dt-search {
        margin-block: 0 !important;
    }

    .billing-dt-card .dt-layout-table {
        margin-top: 0 !important;
    }

    #billingHistoryTable thead th {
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

    #billingHistoryTable thead th.control {
        width: 40px;
        padding-inline: 0.75rem;
    }

    @media (max-width: 575.98px) {
        .billing-dt-card .dt-search,
        .billing-dt-card .dt-search label {
            width: 100%;
        }
        .billing-dt-card .dt-search label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .billing-dt-card .dt-search .form-control {
            flex: 1 1 auto;
            min-width: 0;
            margin-inline-start: 0 !important;
        }
    }
</style>
@endsection

@section('content')
@php
    $statusColors = [
        'active'         => 'success',
        'grace_warning'  => 'warning',
        'grace_readonly' => 'danger',
        'suspended'      => 'dark',
        'paid'           => 'primary',
        'waived'         => 'info',
    ];
    $heroStatusRgb = [
        'active'         => '40,199,111',
        'grace_warning'  => '255,171,0',
        'grace_readonly' => '255,100,0',
        'suspended'      => '255,75,75',
    ];
    $schoolSubColor = $heroStatusRgb[$school->subscription_status] ?? '140,152,164';
    $oldestOverdueDays = $current?->days_overdue ?? 0;
    $resolvedTotalUnpaid = $totalUnpaidAmount ?? ($current?->amount_due ?? 0);
    $resolvedTotalPaid = $totalPaidAmount ?? 0;
    $resolvedCycleCounts = $cycleCounts ?? ['all' => $history->count(), 'unpaid' => $unpaidCount ?? 0, 'paid' => 0, 'waived' => 0];
@endphp

<div class="container-xxl flex-grow-1 container-p-y">

    {{-- ── Hero Header ──────────────────────────────────────────────── --}}
    <div class="card mb-5" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position:absolute;width:300px;height:300px;border-radius:50%;background:rgba(105,108,255,.08);top:-90px;right:-60px;pointer-events:none;"></span>
        <span style="position:absolute;width:190px;height:190px;border-radius:50%;background:rgba(255,171,0,.07);bottom:-60px;left:100px;pointer-events:none;"></span>

        <div class="card-body py-4 px-4" style="position:relative;z-index:1;">
            <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-4">

                {{-- Back + Avatar --}}
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('superadmin.subscriptions.index') }}"
                       class="btn btn-icon"
                       title="Back to Subscriptions"
                       style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;border-radius:.6rem;flex-shrink:0;">
                        <i class="icon-base ti tabler-arrow-left"></i>
                    </a>
                    <div style="width:64px;height:64px;border-radius:.85rem;background:rgba(255,255,255,.1);border:2px solid rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;padding:4px;">
                        @if($school->hasLogo())
                            <img src="{{ $school->logo_url }}" alt="{{ $school->school_name }}"
                                 style="max-width:56px;max-height:56px;object-fit:contain;">
                        @else
                            <span class="fw-bold" style="font-size:1.35rem;color:#fff;letter-spacing:.04em;">
                                {{ mb_strtoupper(mb_substr($school->school_name, 0, 2)) }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- School Identity & Billing Badges --}}
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge rounded-pill" style="background:rgba(255,255,255,.12);color:rgba(255,255,255,.85);font-size:.7rem;letter-spacing:.04em;text-transform:uppercase;">
                            <i class="icon-base ti tabler-receipt-rupee me-1"></i> Billing &amp; Subscriptions
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                        <h4 class="fw-bold mb-0" style="color:#fff;">{{ $school->school_name }}</h4>
                        <span class="badge rounded-pill" style="background:rgba({{ $school->is_active ? '40,199,111' : '255,75,75' }},.2);color:{{ $school->is_active ? '#28c76f' : '#ff4b4b' }};border:1px solid rgba({{ $school->is_active ? '40,199,111' : '255,75,75' }},.4);font-size:.74rem;padding:.3em .8em;">
                            {{ $school->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <span class="badge rounded-pill" style="background:rgba({{ $schoolSubColor }},.2);color:rgb({{ $schoolSubColor }});border:1px solid rgba({{ $schoolSubColor }},.4);font-size:.74rem;padding:.3em .8em;">
                            {{ ucfirst(str_replace('_', ' ', $school->subscription_status)) }}
                        </span>
                    </div>
                    <p class="mb-0" style="color:rgba(255,255,255,.65); font-size:.82rem;">
                        @if($school->plan)
                            <span class="badge rounded-pill me-1" style="background:rgba(255,255,255,.15);color:#fff;">
                                <i class="icon-base ti tabler-packages me-1"></i>{{ $school->plan->name }} Plan
                            </span>
                        @endif
                        <i class="icon-base ti tabler-calendar-repeat me-1"></i>{{ ucfirst(str_replace('_', ' ', $school->billing_cycle)) }} Cycle
                        &nbsp;·&nbsp;
                        <i class="icon-base ti tabler-currency-rupee me-1"></i>₹{{ number_format($school->per_student_rate) }}/student
                        @if($school->domains->first()?->domain)
                            &nbsp;·&nbsp;
                            <i class="icon-base ti tabler-world me-1"></i>{{ $school->domains->first()->domain }}
                        @endif
                    </p>
                </div>

                {{-- Hero Actions --}}
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    @if(($unpaidCount ?? 0) > 1)
                        <button type="button" class="btn btn-success fw-semibold shadow-sm" style="border-radius:.7rem;" data-bs-toggle="modal" data-bs-target="#markAllPaidModal">
                            <i class="icon-base ti tabler-checks me-1"></i>
                            Pay All ({{ $unpaidCount }})
                        </button>
                        <button type="button" class="btn btn-warning fw-semibold shadow-sm" style="border-radius:.7rem;" data-bs-toggle="modal" data-bs-target="#waiveAllModal">
                            <i class="icon-base ti tabler-gift me-1"></i>
                            Waive All ({{ $unpaidCount }})
                        </button>
                    @endif
                    @if($school->subscription_status === 'suspended')
                        <form action="{{ route('superadmin.subscriptions.reactivate', $school) }}"
                              method="POST"
                              onsubmit="return confirm('Reactivate {{ addslashes($school->school_name) }}?')">
                            @csrf
                            <button type="submit" class="btn btn-info fw-semibold shadow-sm" style="border-radius:.7rem;">
                                <i class="icon-base ti tabler-refresh me-1"></i>
                                Reactivate School
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('superadmin.schools.show', $school) }}" class="btn btn-outline-light fw-semibold" style="border-radius:.7rem;">
                        <i class="icon-base ti tabler-school me-1"></i>
                        School Profile
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- ── Alerts ──────────────────────────────────────────────────── --}}
    @if(session('success'))
        <x-alert color="success" class="mb-4">
            {{ session('success') }}
        </x-alert>
    @endif

    @if(($overdueCount ?? 0) > 0 && $current)
        @php
            $alertColor = $school->subscription_status === 'grace_warning' ? 'warning' : 'danger';
            $alertTitle = match ($school->subscription_status) {
                'suspended' => 'School Access Suspended',
                'grace_readonly' => 'School in Read-Only Mode',
                default => 'Payment Overdue Warning',
            };
        @endphp
        <x-alert :color="$alertColor" :dismissible="false" :title="$alertTitle" class="mb-4">
            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-2">
                <span class="small">
                    Oldest unpaid cycle (<strong>{{ $current->period_start->format('d M Y') }} → {{ $current->period_end->format('d M Y') }}</strong>)
                    is <strong>{{ $oldestOverdueDays }} days overdue</strong>.
                    @if(($unpaidCount ?? 0) > 1)
                        Total unpaid across <strong>{{ $unpaidCount }} cycles</strong>: <strong>₹{{ number_format($resolvedTotalUnpaid) }}</strong>
                        (₹{{ number_format($totalOverdueAmount ?? 0) }} overdue).
                    @else
                        Pending amount due: <strong>₹{{ number_format($resolvedTotalUnpaid) }}</strong>.
                    @endif
                </span>
            </div>
        </x-alert>
    @endif

    {{-- ── KPI Stat Cards ──────────────────────────────────────────── --}}
    <div class="row g-4 mb-5">
        <div class="col-sm-6 col-lg-3">
            <x-stat-card
                title="Pending Balance"
                value="₹{{ number_format($resolvedTotalUnpaid) }}"
                icon="wallet"
                color="{{ ($unpaidCount ?? 0) > 0 ? (($overdueCount ?? 0) > 0 ? 'danger' : 'warning') : 'success' }}"
                badge="{{ ($unpaidCount ?? 0) > 0 ? ($unpaidCount . ' Unpaid') : 'Settled' }}"
                subtitle="{{ ($overdueCount ?? 0) > 0 ? '₹' . number_format($totalOverdueAmount ?? 0) . ' overdue (' . $overdueCount . ' ' . Str::plural('cycle', $overdueCount) . ')' : 'No overdue balance' }}"
            />
        </div>

        <div class="col-sm-6 col-lg-3">
            <x-stat-card
                title="Total Collected"
                value="₹{{ number_format($resolvedTotalPaid) }}"
                icon="cash"
                color="success"
                badge="{{ $resolvedCycleCounts['paid'] }} Paid"
                subtitle="{{ $resolvedCycleCounts['waived'] }} {{ Str::plural('cycle', $resolvedCycleCounts['waived']) }} waived"
            />
        </div>

        <div class="col-sm-6 col-lg-3">
            <x-stat-card
                title="Oldest Overdue"
                value="{{ $oldestOverdueDays > 0 ? $oldestOverdueDays . 'd' : '0d' }}"
                icon="{{ $oldestOverdueDays > 0 ? 'clock-exclamation' : 'circle-check' }}"
                color="{{ $oldestOverdueDays > 0 ? 'danger' : 'primary' }}"
                badge="{{ $oldestOverdueDays > 0 ? 'Overdue' : 'On Time' }}"
                subtitle="{{ $current ? 'Since ' . $current->period_end->format('d M Y') : 'All cycles settled' }}"
            />
        </div>

        <div class="col-sm-6 col-lg-3">
            <x-stat-card
                title="{{ $school->plan ? $school->plan->name . ' Plan' : 'Billing Plan' }}"
                value="₹{{ number_format($school->per_student_rate) }}/student"
                icon="calendar-stats"
                color="info"
                badge="{{ ucfirst(str_replace('_', ' ', $school->billing_cycle)) }}"
                subtitle="{{ $current ? number_format($current->student_count_snapshot) . ' students snapshotted' : 'No active cycle' }}"
            />
        </div>
    </div>

    <div class="row g-4">

        {{-- ── Left — Billing History DataTable ────────────────────── --}}
        <div class="col-lg-8">
            <div class="card" style="border-radius:1rem; border:none;">
                <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 py-3 border-bottom" style="background:transparent;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar-initial rounded bg-label-primary" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                            <i class="icon-base ti tabler-history text-primary" style="font-size:1rem;"></i>
                        </span>
                        <div>
                            <h5 class="mb-0 fw-bold">Billing History</h5>
                            <p class="text-muted small mb-0">{{ $resolvedCycleCounts['all'] }} total {{ Str::plural('cycle', $resolvedCycleCounts['all']) }} · Click <strong>+</strong> for cycle details</p>
                        </div>
                    </div>

                    {{-- Status Filter Pills --}}
                    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filter billing history">
                        <a href="{{ route('superadmin.subscriptions.show', $school) }}"
                           class="btn {{ empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary' }}">
                            All ({{ $resolvedCycleCounts['all'] }})
                        </a>
                        <a href="{{ route('superadmin.subscriptions.show', [$school, 'status' => 'unpaid']) }}"
                           class="btn {{ ($statusFilter ?? null) === 'unpaid' ? 'btn-danger' : 'btn-outline-secondary' }}">
                            Unpaid ({{ $resolvedCycleCounts['unpaid'] }})
                        </a>
                        <a href="{{ route('superadmin.subscriptions.show', [$school, 'status' => 'paid']) }}"
                           class="btn {{ ($statusFilter ?? null) === 'paid' ? 'btn-success' : 'btn-outline-secondary' }}">
                            Paid ({{ $resolvedCycleCounts['paid'] }})
                        </a>
                        <a href="{{ route('superadmin.subscriptions.show', [$school, 'status' => 'waived']) }}"
                           class="btn {{ ($statusFilter ?? null) === 'waived' ? 'btn-info' : 'btn-outline-secondary' }}">
                            Waived ({{ $resolvedCycleCounts['waived'] }})
                        </a>
                    </div>
                </div>

                @if($history->isEmpty())
                    <div class="card-body p-0">
                        <x-empty-state
                            icon="receipt-off"
                            color="secondary"
                            compact
                            title="{{ $statusFilter ? 'No ' . $statusFilter . ' billing cycles found.' : 'No billing history yet.' }}"
                        />
                    </div>
                @else
                    <div class="card-datatable billing-dt-card pt-0">
                        <table id="billingHistoryTable" class="datatables-basic table table-hover mb-0 w-100">
                            <thead>
                                <tr>
                                    <th class="control" aria-label="Expand details"></th>
                                    <th>Period</th>
                                    <th class="text-end">Amount Due</th>
                                    <th class="text-end">Paid</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Actions</th>
                                    <th class="none">Billing Cycle</th>
                                    <th class="none">Due Date</th>
                                    <th class="none">Students × Rate</th>
                                    <th class="none">Payment Reference</th>
                                    <th class="none">Paid Date</th>
                                    <th class="none">Notes / Reason</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($history as $sub)
                                    @php
                                        $rowBg = match ($sub->status) {
                                            'grace_warning'  => 'rgba(255,171,0,.04)',
                                            'grace_readonly' => 'rgba(255,100,0,.05)',
                                            'suspended'      => 'rgba(255,75,75,.05)',
                                            default          => '',
                                        };
                                        $canSettle = in_array($sub->status, ['active', 'grace_warning', 'grace_readonly', 'suspended'], true);
                                    @endphp
                                    <tr style="vertical-align:middle; {{ $rowBg ? 'background:' . $rowBg . ';' : '' }}">
                                        <td class="control"></td>

                                        {{-- Period --}}
                                        <td data-order="{{ $sub->period_start->timestamp }}">
                                            <div class="fw-semibold small text-nowrap">
                                                {{ $sub->period_start->format('d M Y') }}
                                                <span class="text-muted mx-1">→</span>
                                                {{ $sub->period_end->format('d M Y') }}
                                            </div>
                                            <div class="mt-1 d-flex gap-1 flex-wrap">
                                                @if($sub->resolvedPlanName())
                                                    <span class="badge bg-label-primary" style="font-size:.68rem;">
                                                        {{ $sub->resolvedPlanName() }}
                                                    </span>
                                                @endif
                                                <span class="badge bg-label-secondary" style="font-size:.68rem;">
                                                    {{ ucfirst(str_replace('_', ' ', $sub->billing_cycle)) }}
                                                </span>
                                            </div>
                                        </td>

                                        {{-- Amount Due --}}
                                        <td class="text-end fw-bold text-nowrap" data-order="{{ $sub->amount_due }}">
                                            ₹{{ number_format($sub->amount_due) }}
                                        </td>

                                        {{-- Amount Paid --}}
                                        <td class="text-end text-nowrap" data-order="{{ $sub->amount_paid ?? -1 }}">
                                            @if($sub->amount_paid !== null)
                                                <span class="text-success fw-semibold">
                                                    ₹{{ number_format($sub->amount_paid) }}
                                                </span>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>

                                        {{-- Status --}}
                                        <td class="text-center text-nowrap">
                                            <span class="badge rounded-pill bg-label-{{ $statusColors[$sub->status] ?? 'secondary' }}">
                                                {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                                            </span>
                                            @if($sub->days_overdue > 0)
                                                <span class="badge bg-danger ms-1" style="font-size:.68rem;">
                                                    {{ $sub->days_overdue }}d
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Actions --}}
                                        <td class="text-center text-nowrap">
                                            @if($canSettle)
                                                <div class="d-flex justify-content-center gap-1">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-success"
                                                            style="border-radius:.55rem;"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#markPaidModal{{ $sub->id }}">
                                                        <i class="icon-base ti tabler-check me-1"></i>Pay
                                                    </button>
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-warning"
                                                            style="border-radius:.55rem;"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#waiveModal{{ $sub->id }}">
                                                        <i class="icon-base ti tabler-gift me-1"></i>Waive
                                                    </button>
                                                </div>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>

                                        {{-- Expandable Child Details --}}
                                        <td>{{ ucfirst(str_replace('_', ' ', $sub->billing_cycle)) }}</td>
                                        <td>{{ $sub->due_date->format('d M Y') }}</td>
                                        <td>
                                            <strong>{{ number_format($sub->student_count_snapshot) }}</strong> students × ₹{{ number_format($sub->per_student_rate) }}
                                        </td>
                                        <td>{{ $sub->payment_reference ?: '—' }}</td>
                                        <td>{{ $sub->paid_at ? $sub->paid_at->format('d M Y, h:i A') : '—' }}</td>
                                        <td>
                                            @if($sub->notes)
                                                <span><i class="icon-base ti tabler-note me-1 text-info"></i>{{ $sub->notes }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- ── Right — Enforcement & School Info ───────────────────── --}}
        <div class="col-lg-4 d-flex flex-column gap-4">

            {{-- Enforcement & Current Cycle --}}
            <div class="card" style="border-radius:1rem; border:none;">
                <div class="card-header py-3 border-bottom d-flex align-items-center gap-2" style="background:transparent;">
                    <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                        <i class="icon-base ti tabler-shield-check text-warning" style="font-size:1rem;"></i>
                    </span>
                    <h5 class="mb-0 fw-bold">Current Status</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted small">Access State</span>
                        <span class="badge rounded-pill bg-label-{{ $statusColors[$school->subscription_status] ?? 'secondary' }}">
                            {{ ucfirst(str_replace('_', ' ', $school->subscription_status)) }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted small">ERP Plan</span>
                        <span class="fw-semibold small">
                            @if($school->plan)
                                <span class="badge bg-label-{{ $school->plan->badge_color ?: 'primary' }} rounded-pill">{{ $school->plan->name }}</span>
                            @else
                                Custom
                            @endif
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted small">Billing Cycle</span>
                        <span class="fw-semibold small">{{ ucfirst(str_replace('_', ' ', $school->billing_cycle)) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted small">Per-Student Rate</span>
                        <span class="fw-semibold small">₹{{ number_format($school->per_student_rate) }}/month</span>
                    </div>

                    @if($current)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted small">Oldest Unpaid</span>
                            <span class="fw-semibold small text-end">
                                {{ $current->period_start->format('d M Y') }} → {{ $current->period_end->format('d M Y') }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2 {{ $current->days_overdue > 0 ? 'border-bottom' : '' }}">
                            <span class="text-muted small">Total Pending</span>
                            <span class="fw-bold text-primary">₹{{ number_format($resolvedTotalUnpaid) }}</span>
                        </div>
                        @if(($unpaidCount ?? 1) > 1)
                            <div class="text-end text-muted small mt-1">
                                Across {{ $unpaidCount }} unpaid cycles
                                @if(($overdueCount ?? 0) > 0)
                                    (₹{{ number_format($totalOverdueAmount ?? 0) }} overdue)
                                @endif
                            </div>
                        @endif
                        @if($current->days_overdue > 0)
                            <div class="alert alert-danger py-2 px-3 small mb-0 mt-3">
                                <i class="icon-base ti tabler-alert-circle me-1"></i>
                                <strong>{{ $current->days_overdue }} days overdue</strong> (oldest cycle)
                            </div>
                        @endif
                    @else
                        <div class="alert alert-success py-2 px-3 small mb-0 mt-3">
                            <i class="icon-base ti tabler-circle-check me-1"></i>
                            All billing cycles are settled.
                        </div>
                    @endif
                </div>
            </div>

            {{-- School Info --}}
            <div class="card" style="border-radius:1rem; border:none;">
                <div class="card-header py-3 border-bottom d-flex align-items-center gap-2" style="background:transparent;">
                    <span class="avatar-initial rounded bg-label-info" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;font-size:1rem;flex-shrink:0;">
                        <i class="icon-base ti tabler-building text-info" style="font-size:1rem;"></i>
                    </span>
                    <h5 class="mb-0 fw-bold">School Info</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <p class="text-muted small mb-1">Email</p>
                        <p class="fw-semibold mb-0">
                            <a href="mailto:{{ $school->email }}">{{ $school->email }}</a>
                        </p>
                    </div>
                    <div class="mb-3">
                        <p class="text-muted small mb-1">Domain</p>
                        <p class="fw-semibold mb-0">
                            @if($school->domains->first()?->domain)
                                <a href="http://{{ $school->domains->first()->domain }}" target="_blank">
                                    {{ $school->domains->first()->domain }}
                                </a>
                            @else
                                —
                            @endif
                        </p>
                    </div>
                    <div class="mb-3">
                        <p class="text-muted small mb-1">Provisioned</p>
                        <p class="fw-semibold mb-0">
                            {{ $school->provisioned_at?->format('d M Y') ?? '—' }}
                        </p>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <a href="{{ route('superadmin.schools.show', $school) }}" class="btn btn-outline-primary btn-sm fw-semibold">
                            <i class="icon-base ti tabler-external-link me-1"></i>
                            View School Details
                        </a>
                        <a href="{{ route('superadmin.schools.edit', $school) }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                            <i class="icon-base ti tabler-settings me-1"></i>
                            Edit Rate &amp; Billing Cycle
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- ── Per-Cycle Action Modals (outside DataTable DOM) ────────────── --}}
@foreach($history as $sub)
    @if(in_array($sub->status, ['active', 'grace_warning', 'grace_readonly', 'suspended'], true))
        <div class="modal fade" id="markPaidModal{{ $sub->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" style="border-radius:1rem; border:none;">
                    <form action="{{ route('superadmin.subscriptions.mark-paid', $sub) }}" method="POST">
                        @csrf
                        <div class="modal-header border-bottom" style="background:var(--bs-success-bg-subtle);">
                            <h5 class="modal-title d-flex align-items-center gap-2">
                                <span class="avatar-initial rounded bg-label-success" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                                    <i class="icon-base ti tabler-check text-success" style="font-size:1rem;"></i>
                                </span>
                                Mark Cycle as Paid
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="p-3 rounded-3 mb-3" style="background:var(--bs-info-bg-subtle); border:1px solid var(--bs-info-border-subtle);">
                                <p class="small mb-1"><strong>{{ $school->school_name }}</strong></p>
                                <p class="small mb-0">
                                    Cycle: <strong>{{ $sub->period_start->format('d M Y') }} → {{ $sub->period_end->format('d M Y') }}</strong>
                                    · Due: <strong class="text-success">₹{{ number_format($sub->amount_due) }}</strong>
                                </p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Amount Received <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">₹</span>
                                    <input type="number" name="amount_paid" class="form-control" value="{{ $sub->amount_due }}" step="0.01" min="0" required>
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

        <div class="modal fade" id="waiveModal{{ $sub->id }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" style="border-radius:1rem; border:none;">
                    <form action="{{ route('superadmin.subscriptions.waive', $sub) }}" method="POST">
                        @csrf
                        <div class="modal-header border-bottom" style="background:var(--bs-warning-bg-subtle);">
                            <h5 class="modal-title d-flex align-items-center gap-2">
                                <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                                    <i class="icon-base ti tabler-gift text-warning" style="font-size:1rem;"></i>
                                </span>
                                Waive Subscription Cycle
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="p-3 rounded-3 mb-3" style="background:var(--bs-warning-bg-subtle); border:1px solid var(--bs-warning-border-subtle);">
                                <p class="small mb-0">
                                    Waiving <strong class="text-warning">₹{{ number_format($sub->amount_due) }}</strong>
                                    for <strong>{{ $sub->period_start->format('d M Y') }} → {{ $sub->period_end->format('d M Y') }}</strong>.
                                </p>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Reason for waiving this cycle..." required></textarea>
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
    @endif
@endforeach

@if(($unpaidCount ?? 0) > 1)
    <div class="modal fade" id="markAllPaidModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius:1rem; border:none;">
                <form action="{{ route('superadmin.subscriptions.mark-all-paid', $school) }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom" style="background:var(--bs-success-bg-subtle);">
                        <h5 class="modal-title d-flex align-items-center gap-2">
                            <span class="avatar-initial rounded bg-label-success" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                                <i class="icon-base ti tabler-checks text-success" style="font-size:1rem;"></i>
                            </span>
                            Mark All {{ $unpaidCount }} Unpaid Cycles as Paid
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 rounded-3 mb-3" style="background:var(--bs-info-bg-subtle); border:1px solid var(--bs-info-border-subtle);">
                            <p class="small mb-1"><strong>{{ $school->school_name }}</strong></p>
                            <p class="small mb-0">
                                Settling <strong>{{ $unpaidCount }} unpaid cycles</strong> · Total due: <strong class="text-success">₹{{ number_format($totalUnpaidAmount) }}</strong>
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

    <div class="modal fade" id="waiveAllModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius:1rem; border:none;">
                <form action="{{ route('superadmin.subscriptions.waive-all', $school) }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom" style="background:var(--bs-warning-bg-subtle);">
                        <h5 class="modal-title d-flex align-items-center gap-2">
                            <span class="avatar-initial rounded bg-label-warning" style="width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:.6rem!important;">
                                <i class="icon-base ti tabler-gift text-warning" style="font-size:1rem;"></i>
                            </span>
                            Waive All {{ $unpaidCount }} Unpaid Cycles
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 rounded-3 mb-3" style="background:var(--bs-warning-bg-subtle); border:1px solid var(--bs-warning-border-subtle);">
                            <p class="small mb-0">
                                This will waive all <strong>{{ $unpaidCount }} unpaid cycles</strong> totaling <strong class="text-warning">₹{{ number_format($totalUnpaidAmount) }}</strong>.
                            </p>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Reason for waiving these cycles..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning fw-semibold">
                            <i class="icon-base ti tabler-gift me-1"></i> Confirm Waive All
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
    ])
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('billingHistoryTable');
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

        new window.DataTable(tableEl, {
            order: [[1, 'desc']],
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            layout: {
                topStart: {
                    rowClass: 'row mx-0 px-4 py-3 my-0 justify-content-between align-items-center border-bottom gap-2',
                    features: [
                        {
                            pageLength: {
                                menu: [10, 25, 50, 100],
                                text: 'Show _MENU_ cycles'
                            }
                        }
                    ]
                },
                topEnd: {
                    search: {
                        placeholder: 'Search period, ref, status...'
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
                { targets: 2, responsivePriority: 2 },
                { targets: 3, responsivePriority: 4 },
                { targets: 4, responsivePriority: 2 },
                {
                    targets: 5,
                    orderable: false,
                    searchable: false,
                    responsivePriority: 3
                }
            ],
            language: {
                search: '',
                searchPlaceholder: 'Search period, ref, status...',
                lengthMenu: 'Show _MENU_ cycles',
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
                                    <td class="billing-dtr-label">${escapeHtml(col.title)}</td>
                                    <td class="billing-dtr-value">${col.data}</td>
                                </tr>`;
                            })
                            .join('');

                        const wrapper = document.createElement('div');
                        const table = document.createElement('table');
                        table.className = 'table table-sm table-borderless billing-dtr-table mb-0';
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
    });
</script>
@endpush
