@extends('layouts.tenant')

@section('title', 'Parent Profile Not Found / अभिभावक प्रोफाइल')

@section('content')
<div class="parent-portal-no-profile">
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <x-empty-state
                icon="user-exclamation"
                color="warning"
                title="No Parent Profile Linked / कोई प्रोफाइल नहीं मिली"
                description="Your login account is active, but it is currently not linked with a student parent profile. कृपया अपने बच्चे के प्रवेश विवरण के साथ विद्यालय प्रशासन से संपर्क करें।"
            >
                @if(tenant('phone') || tenant('email'))
                    <x-slot:action>
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            @if(tenant('phone'))
                                <x-button href="tel:{{ tenant('phone') }}" variant="outline-primary" icon="phone" class="rounded-pill px-4">
                                    Call School: {{ tenant('phone') }}
                                </x-button>
                            @endif
                            @if(tenant('email'))
                                <x-button href="mailto:{{ tenant('email') }}" variant="primary" icon="mail" class="rounded-pill px-4">
                                    Email School: {{ tenant('email') }}
                                </x-button>
                            @endif
                        </div>
                    </x-slot:action>
                @endif
            </x-empty-state>
        </div>
    </div>
</div>
@endsection