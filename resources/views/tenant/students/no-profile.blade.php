@extends('layouts.tenant')

@section('title', __('student.no_profile.page_title'))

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
                    :title="__('student.no_profile.title')"
                    :description="__('student.no_profile.description')"
                />

                <div class="alert alert-primary text-start small mb-4 rounded-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="icon-base ti tabler-info-circle"></i>
                        <strong>{{ __('student.no_profile.what_to_do') }}</strong>
                    </div>
                    {{ __('student.no_profile.help') }}
                </div>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    @if(tenant('phone'))
                        <a href="tel:{{ tenant('phone') }}" class="btn btn-outline-primary rounded-pill px-3">
                            <i class="icon-base ti tabler-phone me-1"></i> {{ __('student.no_profile.call_school') }}
                        </a>
                    @endif
                    @if(tenant('email'))
                        <a href="mailto:{{ tenant('email') }}" class="btn btn-primary rounded-pill px-3">
                            <i class="icon-base ti tabler-mail me-1"></i> {{ __('student.no_profile.email_office') }}
                        </a>
                    @endif
                    <form action="{{ route('tenant.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                            <i class="icon-base ti tabler-logout me-1"></i> {{ __('student.no_profile.sign_out') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
