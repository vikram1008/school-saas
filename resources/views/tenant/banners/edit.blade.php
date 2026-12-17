@extends('layouts.tenant')

@section('title', __('banners.form.edit_title'))

@section('vendor-style')
    @vite([
        'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
        'resources/assets/vendor/libs/select2/select2.scss',
    ])
@endsection

@section('page-style')
    @include('tenant.banners.partials.form-styles')
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        :title="__('banners.form.edit_title')"
        :subtitle="__('banners.form.edit_subtitle')"
        :badge="__('banners.hero.badge')"
        badgeIcon="sparkles"
        gradient="primary"
    >
        <x-slot:actions>
            <a href="{{ route('tenant.banners.index') }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('banners.actions.back_to_banners') }}
            </a>
        </x-slot:actions>
    </x-hero-banner>

    <form method="POST" action="{{ route('tenant.banners.update', $banner) }}" enctype="multipart/form-data" id="bannerWorkspaceForm">
        @csrf
        @method('PUT')
        @include('tenant.banners.partials.form')
    </form>
</div>
@endsection

@section('vendor-script')
    @vite([
        'resources/assets/vendor/libs/flatpickr/flatpickr.js',
        'resources/assets/vendor/libs/select2/select2.js',
    ])
@endsection

@section('page-script')
    @include('tenant.banners.partials.form-scripts')
@endsection
