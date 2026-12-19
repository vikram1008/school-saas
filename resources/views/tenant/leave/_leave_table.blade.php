{{-- Shared leave history table partial --}}
{{-- Variables: $leaves (Collection), $showApprover (bool), $showCancelBtn (bool) --}}
@php $showApprover = $showApprover ?? false; $showCancelBtn = $showCancelBtn ?? false; @endphp

@if($leaves->isEmpty())
    <div class="card-body p-0">
        <x-empty-state
            icon="calendar-off"
            color="primary"
            :title="__('leave.table.empty_title')"
            :description="__('leave.table.empty_description')"
        >
            <x-slot:action>
                <x-button href="{{ route('tenant.leave.create') }}" variant="primary" size="sm" icon="plus" class="rounded-pill px-4">
                    {{ __('leave.index.apply') }}
                </x-button>
            </x-slot:action>
        </x-empty-state>
    </div>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('leave.table.leave_type') }}</th>
                    <th>{{ __('leave.table.duration') }}</th>
                    <th>{{ __('leave.table.days') }}</th>
                    <th>{{ __('leave.table.reason') }}</th>
                    <th>{{ __('leave.table.applied_on') }}</th>
                    @if($showApprover) <th>{{ __('leave.table.reviewed_by') }}</th> @endif
                    <th class="text-center">{{ __('leave.table.status') }}</th>
                    <th class="text-center">{{ __('leave.table.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($leaves as $leave)
                    <tr>
                        <td>
                            <span class="badge bg-label-primary">{{ $leave->leaveType?->localized('name') }}</span>
                            @if(isset($leave->studentProfile))
                                <br><small class="text-muted">{{ $leave->studentProfile?->full_name }}</small>
                            @endif
                        </td>
                        <td class="small">
                            <strong>{{ $leave->from_date->format('d M Y') }}</strong><br>
                            <span class="text-muted">{{ __('leave.table.to') }} {{ $leave->to_date->format('d M Y') }}</span>
                        </td>
                        <td>
                            <span class="fw-bold">{{ $leave->total_days }}</span>
                            <small class="text-muted">{{ trans_choice('leave.days', $leave->total_days, ['count' => $leave->total_days]) }}</small>
                        </td>
                        <td class="small text-muted" style="max-width:180px">{{ Str::limit($leave->reason, 60) }}</td>
                        <td class="small text-muted">{{ $leave->created_at->format('d M Y') }}</td>
                        @if($showApprover)
                            <td class="small">
                                @if($leave->reviewer)
                                    <span class="text-muted">{{ $leave->reviewer->name }}</span><br>
                                    <span class="text-muted" style="font-size:11px">{{ $leave->reviewed_at?->format('d M Y') }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endif
                        <td class="text-center">
                            <span class="badge bg-label-{{ $leave->statusColor() }}">
                                <i class="icon-base ti
                                    @if($leave->status === 'pending') tabler-clock
                                    @elseif($leave->status === 'approved') tabler-check
                                    @elseif($leave->status === 'rejected') tabler-x
                                    @else tabler-ban
                                    @endif
                                    me-1" style="font-size:11px"></i>
                                {{ $leave->statusLabel() }}
                            </span>
                            @if($leave->status === 'rejected' && $leave->rejection_reason)
                                <br><small class="text-danger" style="font-size:10px" title="{{ $leave->rejection_reason }}">
                                    <i class="icon-base ti tabler-info-circle me-1"></i>{{ Str::limit($leave->rejection_reason, 30) }}
                                </small>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('tenant.leave.show', $leave) }}" class="btn btn-sm btn-icon btn-outline-primary" title="{{ __('leave.table.view_details') }}">
                                    <i class="icon-base ti tabler-eye"></i>
                                </a>
                                @if($showCancelBtn && $leave->isPending())
                                    <form method="POST" action="{{ route('tenant.leave.cancel', $leave) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-secondary" title="{{ __('leave.table.cancel_application') }}"
                                            data-swal-confirm data-message="{{ __('leave.table.cancel_confirmation') }}">
                                            <i class="icon-base ti tabler-ban"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
