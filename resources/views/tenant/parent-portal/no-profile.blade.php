@extends('layouts.tenant')

@section('title', 'Parent Profile Not Found / अभिभावक प्रोफाइल')

@section('content')
<div class="parent-portal-no-profile">
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body text-center py-5">
            <div class="avatar avatar-xl rounded-circle bg-label-warning mx-auto mb-3" style="width: 76px; height: 76px;">
                <i class="icon-base ti tabler-user-exclamation fs-1 text-warning"></i>
            </div>
            <h4 class="fw-bold text-heading mb-2">No Parent Profile Linked / कोई प्रोफाइल नहीं मिली</h4>
            <p class="text-muted max-w-md mx-auto mb-4" style="line-height: 1.6;">
                Your login account is active, but it is currently not linked with a student parent profile.<br>
                कृपया अपने बच्चे के प्रवेश विवरण के साथ विद्यालय प्रशासन से संपर्क करें।
            </p>

            <div class="d-flex justify-content-center gap-3 flex-wrap">
                @if(tenant('phone'))
                    <a href="tel:{{ tenant('phone') }}" class="btn btn-outline-primary rounded-pill px-4">
                        <i class="icon-base ti tabler-phone me-1"></i> Call School: {{ tenant('phone') }}
                    </a>
                @endif
                @if(tenant('email'))
                    <a href="mailto:{{ tenant('email') }}" class="btn btn-primary rounded-pill px-4">
                        <i class="icon-base ti tabler-mail me-1"></i> Email School: {{ tenant('email') }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection