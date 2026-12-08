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

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notification)
            @php
                $d = $notification->data;
                $isUnread = is_null($notification->read_at);
            @endphp
            <a href="{{ route('tenant.notifications.read', $notification->id) }}"
               class="list-group-item list-group-item-action py-3 px-4 d-flex gap-3 align-items-start notification-item {{ $isUnread ? 'notification-item-unread' : '' }}">
                <div class="avatar avatar-sm flex-shrink-0 mt-1">
                    <span class="avatar-initial rounded-circle bg-label-{{ $d['color'] ?? 'primary' }}">
                        <i class="icon-base ti {{ $d['icon'] ?? 'tabler-bell' }}"></i>
                    </span>
                </div>
                <div class="flex-grow-1" style="min-width: 0;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="{{ $isUnread ? 'fw-bold' : 'fw-medium' }} text-heading">{{ $d['title'] ?? 'Notification' }}</span>
                            @if($isUnread)
                                <span class="badge bg-label-primary rounded-pill" style="font-size: 11px;">New</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <span class="small text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                            @if($isUnread)
                                <span class="d-inline-block rounded-circle bg-primary" style="width: 8px; height: 8px;" aria-label="Unread"></span>
                            @endif
                        </div>
                    </div>
                    @if(!empty($d['message']))
                        <p class="{{ $isUnread ? 'text-body' : 'text-muted' }} small mb-0 mt-1">{{ $d['message'] }}</p>
                    @endif
                </div>
            </a>
        @empty
            <x-empty-state
                icon="bell-off"
                color="secondary"
                title="No notifications yet"
                description="Fee receipts, notices, and leave updates will appear here."
            />
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="card-footer">
            {{ $notifications->links() }}
        </div>
    @endif
</div>

<style>
.notification-item {
    transition: background-color 0.15s ease;
}
.notification-item-unread {
    background-color: rgba(var(--bs-primary-rgb), 0.06);
    box-shadow: inset 3px 0 0 var(--bs-primary);
}
.notification-item-unread:hover,
.notification-item-unread:focus {
    background-color: rgba(var(--bs-primary-rgb), 0.1);
}
</style>
@endsection
