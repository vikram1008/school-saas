@extends('layouts.tenant')
@section('title', 'Notifications')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Notifications</h4>
        <p class="text-muted mb-0">
            {{ $unreadCount > 0 ? "{$unreadCount} unread notification(s)" : 'You are all caught up.' }}
        </p>
    </div>
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('tenant.notifications.mark-all-read') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="ti tabler-checks me-1"></i>Mark all read
            </button>
        </form>
    @endif
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notification)
            @php $d = $notification->data; @endphp
            <a href="{{ route('tenant.notifications.read', $notification->id) }}"
               class="list-group-item list-group-item-action py-3 px-4 d-flex gap-3 align-items-start {{ $notification->read_at ? '' : 'bg-light' }}">
                <div class="avatar avatar-sm flex-shrink-0 mt-1">
                    <span class="avatar-initial rounded-circle bg-label-{{ $d['color'] ?? 'primary' }}">
                        <i class="icon-base ti {{ $d['icon'] ?? 'tabler-bell' }}"></i>
                    </span>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold">{{ $d['title'] ?? 'Notification' }}</span>
                        <span class="small text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    @if(!empty($d['message']))
                        <p class="text-muted small mb-0 mt-1">{{ $d['message'] }}</p>
                    @endif
                </div>
                @if(!$notification->read_at)
                    <span class="badge bg-primary rounded-pill align-self-center">New</span>
                @endif
            </a>
        @empty
            <div class="p-5 text-center text-muted">
                No notifications yet.
            </div>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="card-footer">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
