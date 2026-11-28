@extends('layouts.tenant')
@section('title', 'Contact Enquiries')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Contact Enquiries</h4>
        <p class="text-muted mb-0">Messages submitted from your school's public website contact form.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Status Filter Pills + Search --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tenant.enquiries.index') }}"
               class="btn btn-sm {{ !$status ? 'btn-primary' : 'btn-outline-secondary' }}">
                All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] }}</span>
            </a>
            @foreach(\App\Models\ContactEnquiry::statusLabels() as $key => $label)
                <a href="{{ route('tenant.enquiries.index', ['status' => $key, 'q' => $search]) }}"
                   class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $label }} <span class="badge bg-white text-dark ms-1">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('tenant.enquiries.index') }}" class="d-flex gap-2">
            @if($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm"
                   placeholder="Search name, phone, subject...">
            <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
        </form>
    </div>
</div>

{{-- Enquiries Table --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Sender</th>
                    <th>Subject &amp; Message</th>
                    <th>Status</th>
                    <th>Received</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($enquiries as $enquiry)
                    @php
                        $color = \App\Models\ContactEnquiry::statusColors()[$enquiry->status] ?? 'secondary';
                        $label = \App\Models\ContactEnquiry::statusLabels()[$enquiry->status] ?? ucfirst($enquiry->status);
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $enquiry->name }}</div>
                            <div class="small text-muted">{{ $enquiry->phone }}</div>
                            @if($enquiry->email)
                                <div class="small text-muted">{{ $enquiry->email }}</div>
                            @endif
                        </td>
                        <td style="max-width:360px">
                            <div class="fw-semibold">{{ $enquiry->subject }}</div>
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($enquiry->message, 120) }}</div>
                            @if($enquiry->admin_notes)
                                <div class="small text-info mt-1">
                                    <i class="ti tabler-note me-1"></i>{{ $enquiry->admin_notes }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-label-{{ $color }}">{{ $label }}</span>
                            @if($enquiry->handler)
                                <div class="small text-muted mt-1">by {{ $enquiry->handler->name }}</div>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ Helper::formatDate($enquiry->created_at) }}
                            <div>{{ $enquiry->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#enquiryModal{{ $enquiry->id }}">
                                Manage
                            </button>
                            <form method="POST" action="{{ route('tenant.enquiries.destroy', $enquiry) }}"
                                  class="d-inline" onsubmit="return confirm('Delete this enquiry?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            No contact enquiries found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($enquiries->hasPages())
        <div class="card-footer">
            {{ $enquiries->links() }}
        </div>
    @endif
</div>

{{-- Manage Modals (placed outside table/card for proper Bootstrap backdrop & styling) --}}
@foreach($enquiries as $enquiry)
    <div class="modal fade" id="enquiryModal{{ $enquiry->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('tenant.enquiries.update', $enquiry) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $enquiry->subject }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            <strong>From:</strong> {{ $enquiry->name }} ({{ $enquiry->phone }}@if($enquiry->email), {{ $enquiry->email }}@endif)
                        </p>
                        <div class="p-3 bg-light rounded mb-3 small">{{ $enquiry->message }}</div>

                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                @foreach(\App\Models\ContactEnquiry::statusLabels() as $k => $v)
                                    <option value="{{ $k }}" @selected($enquiry->status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Admin Notes</label>
                            <textarea name="admin_notes" class="form-control" rows="3"
                                      placeholder="Internal follow-up notes...">{{ $enquiry->admin_notes }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
