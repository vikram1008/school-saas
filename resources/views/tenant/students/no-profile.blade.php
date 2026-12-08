@extends('layouts.tenant')

@section('title', 'Student Portal - Profile Pending')

@section('content')
<div class="stu-portal">
    @include('tenant.students.partials.portal-styles')

    <div class="d-flex align-items-center justify-content-center" style="min-height: 62vh;">
        <div class="card stu-card text-center p-3 p-md-4 w-100" style="max-width: 560px;">
            <div class="card-body">
                <x-empty-state
                    icon="user-exclamation"
                    color="warning"
                    class="p-0 mb-4"
                    title="Student Profile Not Linked"
                    description="Your login account is registered, but has not yet been linked to an active student record for the current academic session."
                />

                <div class="alert alert-primary text-start small mb-4 rounded-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="icon-base ti tabler-info-circle"></i>
                        <strong>What should I do?</strong>
                    </div>
                    Please reach out to the school administrative office or your class teacher with your admission number to link your account.
                </div>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    @if(tenant('phone'))
                        <a href="tel:{{ tenant('phone') }}" class="btn btn-outline-primary rounded-pill px-3">
                            <i class="icon-base ti tabler-phone me-1"></i> Call School
                        </a>
                    @endif
                    @if(tenant('email'))
                        <a href="mailto:{{ tenant('email') }}" class="btn btn-primary rounded-pill px-3">
                            <i class="icon-base ti tabler-mail me-1"></i> Email Office
                        </a>
                    @endif
                    <form action="{{ route('tenant.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                            <i class="icon-base ti tabler-logout me-1"></i> Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
