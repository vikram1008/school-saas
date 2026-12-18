@php
    use App\Helpers\Helpers;
    $currency = Helpers::currencySymbol();
@endphp

@if(! $allocation)
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <x-empty-state
                icon="bus-off"
                color="secondary"
                title="No Active School Transport Allocation"
                description="No bus route or transport pass is currently assigned for this academic session."
            />
        </div>
    </div>
@else
    {{-- Bus Pass & Route Summary --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar-initial rounded-3 bg-label-warning text-warning" style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-size:1.35rem;">
                        <i class="ti tabler-bus"></i>
                    </span>
                    <div>
                        <div class="small text-muted">Route &amp; Vehicle</div>
                        <h5 class="fw-bold mb-0 text-heading">
                            {{ $allocation->route?->route_code }} — {{ $allocation->route?->displayName() }}
                        </h5>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-label-primary rounded-pill px-3 py-2 font-monospace">
                        Pass: {{ $allocation->pass_number }}
                    </span>
                    <span class="badge bg-label-success rounded-pill px-3 py-2">
                        {{ ucfirst($allocation->status) }}
                    </span>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Vehicle</div>
                    <div class="fw-bold text-heading mt-1">{{ $allocation->route?->vehicle?->vehicle_code ?? '—' }}</div>
                    <div class="small text-muted">{{ $allocation->route?->vehicle?->registration_number ?? '—' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Pickup Stop</div>
                    <div class="fw-bold text-heading mt-1">{{ $allocation->pickupStop?->displayName() ?? 'Route Start' }}</div>
                    <div class="small text-muted">
                        {{ $allocation->pickupStop?->pickup_time ? 'Morning: ' . $allocation->pickupStop->pickup_time : '—' }}
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Drop Stop</div>
                    <div class="fw-bold text-heading mt-1">{{ $allocation->dropStop?->displayName() ?? ($allocation->pickupStop?->displayName() ?? '—') }}</div>
                    <div class="small text-muted">
                        {{ $allocation->dropStop?->drop_time ? 'Afternoon: ' . $allocation->dropStop->drop_time : ($allocation->pickupStop?->drop_time ? 'Afternoon: ' . $allocation->pickupStop->drop_time : '—') }}
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Monthly Transport Fee</div>
                    <div class="fw-bold text-success mt-1">{{ $currency }}{{ number_format($allocation->monthly_fee, 0) }}/mo</div>
                    <div class="small text-muted">{{ \App\Models\TransportAllocation::tripTypeLabels()[$allocation->trip_type] ?? $allocation->trip_type }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Driver & Attendant Contact + Route Stops --}}
    <div class="row g-4">
        <div class="col-lg-5">
            <x-card title="Driver &amp; Attendant Contacts" icon="steering-wheel" bordered class="h-100">
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 rounded-3 border bg-body-tertiary">
                        <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Driver</div>
                        <div class="fw-bold text-heading mt-1">{{ $allocation->route?->driver?->displayName() ?? 'Not assigned' }}</div>
                        @if($allocation->route?->driver?->phone)
                            <div class="small text-primary mt-1">
                                <i class="ti tabler-phone me-1"></i>{{ $allocation->route->driver->phone }}
                            </div>
                        @endif
                    </div>

                    <div class="p-3 rounded-3 border bg-body-tertiary">
                        <div class="small text-muted text-uppercase fw-semibold" style="font-size:.7rem;">Conductor / Attendant</div>
                        <div class="fw-bold text-heading mt-1">{{ $allocation->route?->attendant?->displayName() ?? 'Not assigned' }}</div>
                        @if($allocation->route?->attendant?->phone)
                            <div class="small text-primary mt-1">
                                <i class="ti tabler-phone me-1"></i>{{ $allocation->route->attendant->phone }}
                            </div>
                        @endif
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-lg-7">
            <x-card title="Route Stops &amp; Timings" icon="map-pin" bordered class="h-100">
                @php $stops = $allocation->route?->activeStops ?? collect(); @endphp
                @if($stops->isEmpty())
                    <x-empty-state icon="map-pin-off" color="secondary" compact title="No stops configured on this route." />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Stop</th>
                                    <th>Pickup</th>
                                    <th>Drop</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stops as $stop)
                                    @php $isMine = $allocation->pickup_stop_id === $stop->id || $allocation->drop_stop_id === $stop->id; @endphp
                                    <tr class="{{ $isMine ? 'table-primary' : '' }}">
                                        <td><span class="badge bg-label-primary rounded-pill">{{ $stop->sort_order }}</span></td>
                                        <td>
                                            <span class="fw-semibold">{{ $stop->displayName() }}</span>
                                            @if($isMine)
                                                <span class="badge bg-primary ms-1" style="font-size:.65rem;">Your Stop</span>
                                            @endif
                                            @if($stop->landmark)
                                                <div class="small text-muted">{{ $stop->landmark }}</div>
                                            @endif
                                        </td>
                                        <td class="small tabular-nums">{{ $stop->pickup_time ?: '—' }}</td>
                                        <td class="small tabular-nums">{{ $stop->drop_time ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endif
