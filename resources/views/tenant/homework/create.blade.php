@extends('layouts.tenant')

@section('title', __('homework.hero.create_title'))

@section('page-style')
    @include('tenant.homework.partials.form-styles')
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        :title="__('homework.hero.create_title')"
        :subtitle="__('homework.hero.create_subtitle')"
        :badge="__('homework.hero.badge_create')"
        badgeIcon="notebook"
        gradient="primary"
    >
        <x-slot:actions>
            <a href="{{ route('tenant.homework.index') }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('homework.actions.back') }}
            </a>
        </x-slot:actions>
    </x-hero-banner>

    <form method="POST" action="{{ route('tenant.homework.store') }}" enctype="multipart/form-data">
        @csrf
        @include('tenant.homework.partials.form')
    </form>
</div>
@endsection
