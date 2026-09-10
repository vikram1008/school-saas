@extends('layouts.tenant')

@section('title', 'Student Portal - Profile Pending')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y d-flex align-items-center justify-content-center" style="min-height: 70vh;">
    <div class="card border-0 shadow-sm text-center p-4" style="max-width: 520px; border-radius: 1.25rem;">
        <div class="card-body">
            <div class="avatar avatar-xl mx-auto mb-3" style="width: 76px; height: 76px;">
                <span class="avatar-initial rounded-circle bg-label-warning">
                    <i class="ti tabler-user-exclamation fs-1"></i>
                </span>
            </div>
            
            <h4 class="fw-bold text-dark mb-2">Student Profile Not Linked</h4>
            <p class="text-muted mb-4">
                Your login account is registered, but has not yet been linked to an active student record for the current academic session.
            </p>

            <div class="alert alert-primary text-start small mb-4">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="ti tabler-info-circle"></i>
                    <strong>What should I do?</strong>
                </div>
                Please reach out to the school administrative office or your class teacher with your admission number to link your account.
            </div>

            <div class="d-flex justify-content-center gap-2">
                <form action="{{ route('tenant.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="ti tabler-logout me-1"></i> Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
