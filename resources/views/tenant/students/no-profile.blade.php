@extends('layouts.tenant')

@section('title', 'Student Portal - Profile Pending')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y d-flex align-items-center justify-content-center" style="min-height: 70vh;">
    <div class="card border-0 shadow-sm text-center p-4" style="max-width: 520px; border-radius: 1.25rem;">
        <div class="card-body">
            <x-empty-state
                icon="user-exclamation"
                color="warning"
                class="p-0 mb-4"
                title="Student Profile Not Linked"
                description="Your login account is registered, but has not yet been linked to an active student record for the current academic session."
            />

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
