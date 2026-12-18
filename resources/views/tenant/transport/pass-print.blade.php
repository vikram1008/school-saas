@php
    use App\Helpers\Helpers;
    use App\Models\SchoolSettings;
    use App\Models\TransportAllocation;
    use Illuminate\Support\Facades\Storage;

    $orientation = 'portrait';
    $sch = $schoolSettings ?? SchoolSettings::current();
    $currency = Helpers::currencySymbol();
    $isStudent = $allocation->passenger_type === TransportAllocation::PASSENGER_STUDENT;
    $profile = $isStudent ? $allocation->student : $allocation->staff;

    $passengerName = $allocation->passengerName();
    $passengerInitials = collect(explode(' ', trim($passengerName)))
        ->filter()
        ->take(2)
        ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $photoUrl = ($profile && ! empty($profile->photo)) ? Storage::url($profile->photo) : null;
    $fatherName = $isStudent ? ($allocation->student?->familyDetail?->father_name ?? null) : null;
    $emergencyPhone = $isStudent
        ? ($allocation->student?->familyDetail?->father_mobile ?? $allocation->student?->familyDetail?->mother_mobile ?? $allocation->student?->phone)
        : ($allocation->staff?->phone ?? null);
    $bloodGroup = $profile?->blood_group ?? null;

    $tripLabels = TransportAllocation::tripTypeLabels();
    $tripLabel = $tripLabels[$allocation->trip_type] ?? $allocation->trip_type;
    $routeStops = $allocation->route?->stops ?? collect();
    $sessionLabel = $allocation->academicYear?->name ?? date('Y');
@endphp
@extends('layouts.print', ['orientation' => 'portrait'])

@section('title', 'Bus Pass — '.$allocation->pass_number)

@section('print-styles')
<style>
    @page {
        size: A4 portrait;
        margin: 8mm;
    }

    .print-sheet {
        border-radius: 6px;
        border-color: #cbd5e1;
        background: #ffffff;
    }

    .bp-page {
        padding: 18px 20px 20px;
        color: #0f172a;
    }

    /* Cuttable Front & Back Bus Pass Pair */
    .bp-pair-section {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .bp-cut-caption {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748b;
        margin-bottom: 8px;
        text-align: center;
    }

    .bp-pair-frame {
        position: relative;
        padding: 3mm;
        display: inline-flex;
        gap: 4mm;
        align-items: stretch;
        justify-content: center;
    }

    .bp-crop {
        position: absolute;
        width: 2.5mm;
        height: 2.5mm;
        pointer-events: none;
    }
    .bp-crop-tl { top: 0; left: 0; border-right: 0.3mm solid #94a3b8; border-bottom: 0.3mm solid #94a3b8; }
    .bp-crop-tr { top: 0; right: 0; border-left: 0.3mm solid #94a3b8; border-bottom: 0.3mm solid #94a3b8; }
    .bp-crop-bl { bottom: 0; left: 0; border-right: 0.3mm solid #94a3b8; border-top: 0.3mm solid #94a3b8; }
    .bp-crop-br { bottom: 0; right: 0; border-left: 0.3mm solid #94a3b8; border-top: 0.3mm solid #94a3b8; }

    .bp-card {
        width: 88mm;
        min-height: 56mm;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        position: relative;
    }

    .bp-card-head {
        background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%);
        color: #ffffff;
        padding: 6px 9px;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .bp-card-logo {
        width: 24px;
        height: 24px;
        border-radius: 5px;
        background: #ffffff;
        padding: 2px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .bp-card-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .bp-card-school {
        flex: 1;
        min-width: 0;
    }

    .bp-card-school-name {
        font-size: 9.5px;
        font-weight: 700;
        line-height: 1.15;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin: 0;
    }

    .bp-card-school-sub {
        font-size: 7.5px;
        opacity: 0.9;
        margin: 1px 0 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .bp-card-ribbon {
        background: var(--brand-soft);
        border-bottom: 1px solid var(--brand-border);
        padding: 3px 9px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--brand-dark);
    }

    .bp-card-body {
        padding: 7px 9px;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 5px;
    }

    .bp-profile-row {
        display: flex;
        gap: 8px;
        align-items: flex-start;
    }

    .bp-photo {
        width: 44px;
        height: 52px;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        flex-shrink: 0;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        color: var(--brand);
    }

    .bp-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .bp-holder-meta {
        flex: 1;
        min-width: 0;
    }

    .bp-holder-name {
        font-size: 11px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        margin: 0 0 2px;
    }

    .bp-kv {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.2px;
        line-height: 1.3;
    }

    .bp-kv td {
        padding: 1px 0;
        vertical-align: top;
    }

    .bp-kv-k {
        width: 52px;
        color: #64748b;
        font-weight: 600;
    }

    .bp-kv-v {
        color: #0f172a;
        font-weight: 600;
    }

    .bp-route-strip {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 5px 7px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px 8px;
        font-size: 8px;
    }

    .bp-route-pill {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px dashed #cbd5e1;
        padding-bottom: 3px;
        margin-bottom: 1px;
    }

    .bp-route-code {
        background: var(--brand);
        color: #ffffff;
        font-weight: 700;
        font-size: 8px;
        padding: 1px 6px;
        border-radius: 99px;
    }

    .bp-card-foot {
        border-top: 1px solid #e2e8f0;
        padding: 4px 9px;
        background: #f8fafc;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        font-size: 7.5px;
        color: #475569;
    }

    .bp-sig-mini {
        text-align: right;
        font-weight: 700;
        color: #0f172a;
    }

    .bp-sig-mini-line {
        width: 72px;
        border-top: 1px solid #64748b;
        margin-bottom: 1px;
        margin-left: auto;
    }

    .bp-back-title {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin: 0;
    }

    .bp-back-box {
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 5px 7px;
        background: #f8fafc;
    }

    .bp-rules {
        margin: 0;
        padding-left: 13px;
        font-size: 7.6px;
        color: #475569;
        line-height: 1.38;
    }

    /* Cut Divider */
    .bp-divider {
        margin: 18px 0 16px;
        border-top: 1.5px dashed #94a3b8;
        position: relative;
        text-align: center;
    }

    .bp-divider span {
        position: relative;
        top: -9px;
        background: #ffffff;
        padding: 0 10px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #64748b;
    }

    /* Official A4 Boarding Slip Below Cut Line */
    .bp-slip {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 14px 16px;
    }

    .bp-slip-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 8px;
        border-bottom: 2px solid #1e293b;
        margin-bottom: 12px;
    }

    .bp-slip-title {
        font-size: 13.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #0f172a;
        margin: 0;
    }

    .bp-slip-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }

    .bp-slip-panel {
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 9px 11px;
        background: #fcfdff;
    }

    .bp-slip-panel h6 {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin: 0 0 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #e2e8f0;
    }

    .bp-slip-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }

    .bp-slip-table td {
        padding: 2.5px 0;
        vertical-align: top;
    }

    .bp-slip-table td:first-child {
        width: 110px;
        color: #64748b;
        font-weight: 600;
    }

    .bp-slip-sigs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 36px;
        margin-top: 24px;
    }

    .bp-slip-sig {
        text-align: center;
        font-size: 11px;
        font-weight: 600;
        color: #334155;
    }

    .bp-slip-sig-line {
        border-top: 1px solid #475569;
        padding-top: 4px;
        margin-top: 22px;
    }

    @media print {
        .bp-page {
            padding: 0;
        }
        .bp-card {
            box-shadow: none;
        }
    }
</style>
@endsection

@section('toolbar')
    <div class="print-toolbar-group">
        <a href="javascript:void(0)" onclick="closePrintView('{{ route('tenant.transport.allocations') }}')" class="print-btn print-btn-outline">
            ← Back to Allocations
        </a>
    </div>
    <div class="print-toolbar-end">
        <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
            Print Bus Pass
        </button>
    </div>
@endsection

@section('sheet')
<div class="bp-page">
    {{-- Cuttable Front & Back Bus Pass Card Pair --}}
    <div class="bp-pair-section">
        <div class="bp-cut-caption">Wallet / Lanyard Bus Pass — Front &amp; Back (Cut along corner crop marks)</div>

        <div class="bp-pair-frame">
            <span class="bp-crop bp-crop-tl" aria-hidden="true"></span>
            <span class="bp-crop bp-crop-tr" aria-hidden="true"></span>
            <span class="bp-crop bp-crop-bl" aria-hidden="true"></span>
            <span class="bp-crop bp-crop-br" aria-hidden="true"></span>

            {{-- FRONT SIDE --}}
            <div class="bp-card">
                <div class="bp-card-head">
                    @if($sch?->logo)
                        <div class="bp-card-logo">
                            <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.bp-card-logo').style.display='none'">
                        </div>
                    @endif
                    <div class="bp-card-school">
                        <p class="bp-card-school-name">{{ $sch?->school_name ?: config('app.name') }}</p>
                        @if($sch?->city || $sch?->phone)
                            <p class="bp-card-school-sub">{{ implode(' · ', array_filter([$sch?->city, $sch?->phone])) }}</p>
                        @endif
                    </div>
                </div>

                <div class="bp-card-ribbon">
                    <span>School Bus Pass</span>
                    <span class="font-mono">{{ $allocation->pass_number }} · {{ $sessionLabel }}</span>
                </div>

                <div class="bp-card-body">
                    <div class="bp-profile-row">
                        <div class="bp-photo">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" alt="{{ $passengerName }}" onerror="this.style.display='none';this.nextElementSibling.style.display='inline';">
                                <span style="display:none;">{{ $passengerInitials ?: 'BP' }}</span>
                            @else
                                <span>{{ $passengerInitials ?: 'BP' }}</span>
                            @endif
                        </div>

                        <div class="bp-holder-meta">
                            <p class="bp-holder-name">{{ $passengerName }}</p>
                            <table class="bp-kv">
                                @if($isStudent && $fatherName)
                                    <tr>
                                        <td class="bp-kv-k">Father</td>
                                        <td class="bp-kv-v">{{ $fatherName }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="bp-kv-k">{{ $isStudent ? 'Class' : 'Role' }}</td>
                                    <td class="bp-kv-v">{{ $allocation->passengerContext() }}</td>
                                </tr>
                                <tr>
                                    <td class="bp-kv-k">ID / Code</td>
                                    <td class="bp-kv-v font-mono">{{ $allocation->passengerCode() }}</td>
                                </tr>
                                @if($bloodGroup)
                                    <tr>
                                        <td class="bp-kv-k">Blood Grp</td>
                                        <td class="bp-kv-v text-danger">{{ $bloodGroup }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    <div class="bp-route-strip">
                        <div class="bp-route-pill">
                            <span class="bp-route-code">{{ $allocation->route?->route_code }}</span>
                            <span class="fw-bold" style="color:#0f172a;">{{ $allocation->route?->displayName() }}</span>
                            <span class="text-muted">{{ $tripLabel }}</span>
                        </div>
                        <div>
                            <div class="text-muted" style="font-size:7px;">PICKUP STOP</div>
                            <div class="fw-bold">{{ $allocation->pickupStop?->displayName() ?? 'Route Start' }}</div>
                            @if($allocation->pickupStop?->pickup_time)
                                <div class="text-muted">{{ $allocation->pickupStop->pickup_time }}</div>
                            @endif
                        </div>
                        <div>
                            <div class="text-muted" style="font-size:7px;">DROP STOP · SEAT</div>
                            <div class="fw-bold">{{ $allocation->dropStop?->displayName() ?? ($allocation->pickupStop?->displayName() ?? '—') }}</div>
                            <div class="text-muted">Seat: {{ $allocation->seat_number ?: 'Open' }}</div>
                        </div>
                    </div>
                </div>

                <div class="bp-card-foot">
                    <div>
                        Valid: <strong>{{ $allocation->effective_from?->format('d M Y') }}</strong>
                        @if($allocation->effective_to)
                            – <strong>{{ $allocation->effective_to->format('d M Y') }}</strong>
                        @endif
                    </div>
                    <div class="bp-sig-mini">
                        <div class="bp-sig-mini-line"></div>
                        Authorized Signatory
                    </div>
                </div>
            </div>

            {{-- BACK SIDE --}}
            <div class="bp-card">
                <div class="bp-card-head">
                    <div class="bp-card-school">
                        <p class="bp-back-title">Route, Crew &amp; Emergency Details</p>
                        <p class="bp-card-school-sub">{{ $sch?->school_name ?: config('app.name') }}</p>
                    </div>
                    <span class="font-mono" style="font-size:8px;font-weight:700;">{{ $allocation->pass_number }}</span>
                </div>

                <div class="bp-card-body">
                    <div class="bp-back-box">
                        <table class="bp-kv">
                            <tr>
                                <td class="bp-kv-k">Vehicle</td>
                                <td class="bp-kv-v">{{ $allocation->route?->vehicle?->vehicle_code ?? '—' }} ({{ $allocation->route?->vehicle?->registration_number ?? '—' }})</td>
                            </tr>
                            <tr>
                                <td class="bp-kv-k">Driver</td>
                                <td class="bp-kv-v">{{ $allocation->route?->driver?->displayName() ?? '—' }} {{ $allocation->route?->driver?->phone ? '· '.$allocation->route->driver->phone : '' }}</td>
                            </tr>
                            <tr>
                                <td class="bp-kv-k">Attendant</td>
                                <td class="bp-kv-v">{{ $allocation->route?->attendant?->displayName() ?? '—' }} {{ $allocation->route?->attendant?->phone ? '· '.$allocation->route->attendant->phone : '' }}</td>
                            </tr>
                            <tr>
                                <td class="bp-kv-k">Emergency</td>
                                <td class="bp-kv-v">{{ $emergencyPhone ?: ($sch?->phone ?? '—') }}</td>
                            </tr>
                            @if($sch?->phone)
                                <tr>
                                    <td class="bp-kv-k">Helpline</td>
                                    <td class="bp-kv-v">{{ $sch->phone }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>

                    @if($routeStops->isNotEmpty())
                        <div class="bp-back-box" style="background:#ffffff;">
                            <div style="font-size:7.3px;font-weight:700;text-transform:uppercase;color:#64748b;margin-bottom:2px;">Route Stops Sequence</div>
                            <div style="font-size:7.5px;color:#334155;line-height:1.35;">
                                {{ $routeStops->map(fn ($st) => $st->displayName().($st->pickup_time ? ' ('.$st->pickup_time.')' : ''))->implode(' → ') }}
                            </div>
                        </div>
                    @endif

                    <div>
                        <div style="font-size:7.5px;font-weight:700;text-transform:uppercase;color:#0f172a;margin-bottom:2px;">Important Transport Rules</div>
                        <ol class="bp-rules">
                            <li>Carry this bus pass daily and present it to the bus attendant/driver on request.</li>
                            <li>Reach the boarding stop at least 5 minutes prior to the scheduled pickup time.</li>
                            <li>If lost or found, please report or return immediately to the school transport office.</li>
                        </ol>
                    </div>
                </div>

                <div class="bp-card-foot">
                    <span>Status: <strong>{{ ucfirst($allocation->status) }}</strong></span>
                    <span>Transport Dept. · {{ $sessionLabel }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="bp-divider"><span>Official Transport Issue Record &amp; Boarding Slip</span></div>

    <div class="bp-slip">
        <div class="bp-slip-head">
            <div>
                <h2 class="bp-slip-title">{{ $sch?->school_name ?: config('app.name') }} — Bus Pass Issue Slip</h2>
                <div class="small text-muted">Session: {{ $sessionLabel }} · Issued on {{ now()->format('d M Y') }}</div>
            </div>
            <div class="text-end">
                <div class="small text-muted">Pass Number</div>
                <div class="fw-bold font-mono">{{ $allocation->pass_number }}</div>
            </div>
        </div>

        <div class="bp-slip-grid">
            <div class="bp-slip-panel">
                <h6>Commuter Profile</h6>
                <table class="bp-slip-table">
                    <tr><td>Name</td><td class="fw-bold">{{ $passengerName }}</td></tr>
                    @if($isStudent && $fatherName)
                        <tr><td>Father's Name</td><td>{{ $fatherName }}</td></tr>
                    @endif
                    <tr><td>ID / Code</td><td class="font-mono">{{ $allocation->passengerCode() }}</td></tr>
                    <tr><td>{{ $isStudent ? 'Class / Section' : 'Designation' }}</td><td>{{ $allocation->passengerContext() }}</td></tr>
                    <tr><td>Emergency Phone</td><td>{{ $emergencyPhone ?: '—' }}</td></tr>
                    <tr><td>Monthly Fee</td><td class="fw-bold">{{ $currency }}{{ number_format((float) $allocation->monthly_fee, 2) }}</td></tr>
                </table>
            </div>

            <div class="bp-slip-panel">
                <h6>Assigned Route &amp; Boarding</h6>
                <table class="bp-slip-table">
                    <tr><td>Route</td><td class="fw-bold">{{ $allocation->route?->route_code }} — {{ $allocation->route?->displayName() }}</td></tr>
                    <tr><td>Vehicle</td><td>{{ $allocation->route?->vehicle?->vehicle_code ?? '—' }} ({{ $allocation->route?->vehicle?->registration_number ?? '—' }})</td></tr>
                    <tr><td>Pickup Stop</td><td>{{ $allocation->pickupStop?->displayName() ?? 'Route Start' }} {{ $allocation->pickupStop?->pickup_time ? '('.$allocation->pickupStop->pickup_time.')' : '' }}</td></tr>
                    <tr><td>Drop Stop</td><td>{{ $allocation->dropStop?->displayName() ?? ($allocation->pickupStop?->displayName() ?? '—') }} {{ $allocation->dropStop?->drop_time ? '('.$allocation->dropStop->drop_time.')' : '' }}</td></tr>
                    <tr><td>Trip / Seat</td><td>{{ $tripLabel }} · Seat: {{ $allocation->seat_number ?: 'Open Seating' }}</td></tr>
                    <tr><td>Driver</td><td>{{ $allocation->route?->driver?->displayName() ?? '—' }} {{ $allocation->route?->driver?->phone ? '· '.$allocation->route->driver->phone : '' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="bp-slip-sigs">
            <div class="bp-slip-sig"><div class="bp-slip-sig-line">Parent / Commuter Signature</div></div>
            <div class="bp-slip-sig"><div class="bp-slip-sig-line">Transport In-Charge / Principal</div></div>
        </div>
    </div>
</div>
@endsection
