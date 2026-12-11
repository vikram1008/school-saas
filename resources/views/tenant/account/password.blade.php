@extends('layouts.tenant')

@section('title', 'Change Password')

@section('content')
@php
    $dashboardRoute = route($user->getDashboardRoute());
    $roleLabel = ucfirst(str_replace('_', ' ', $user->role));
    $portalLabel = match ($user->portalKey()) {
        \App\Models\TenantUser::PORTAL_PARENT => 'Parent Portal',
        \App\Models\TenantUser::PORTAL_STUDENT => 'Student Portal',
        default => 'School / Staff Portal',
    };
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <x-page-header
        title="Change Password"
        subtitle="Update your account password to keep your portal access secure."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Change Password'],
        ]"
    >
        <x-slot:actions>
            <x-button :href="$dashboardRoute" variant="outline-secondary" size="sm" icon="arrow-left">
                Back to Dashboard
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert color="success" class="mb-4">
            {{ session('success') }}
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert color="danger" title="Please check the details below" class="mb-4">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <x-card title="Update Password" subtitle="Enter your current password and choose a strong new password." icon="key" bordered>
                <form action="{{ route('tenant.account.password.update') }}" method="POST" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-4 form-password-toggle">
                        <label class="form-label app-form-label" for="current_password">
                            Current Password <span class="required-mark">*</span>
                        </label>
                        <div class="input-group input-group-merge">
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-control @error('current_password') is-invalid @enderror"
                                placeholder="Enter your current password"
                                autocomplete="current-password"
                                required
                                autofocus
                            />
                            <span class="input-group-text cursor-pointer" title="Show or hide password">
                                <i class="icon-base ti tabler-eye-off"></i>
                            </span>
                        </div>
                        @error('current_password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4 form-password-toggle">
                        <label class="form-label app-form-label" for="password">
                            New Password <span class="required-mark">*</span>
                        </label>
                        <div class="input-group input-group-merge">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimum 8 characters"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            />
                            <span class="input-group-text cursor-pointer" title="Show or hide password">
                                <i class="icon-base ti tabler-eye-off"></i>
                            </span>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <small class="form-text text-muted">
                                Must be at least 8 characters and different from your current password.
                            </small>
                        @enderror
                    </div>

                    <div class="mb-4 form-password-toggle">
                        <label class="form-label app-form-label" for="password_confirmation">
                            Confirm New Password <span class="required-mark">*</span>
                        </label>
                        <div class="input-group input-group-merge">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                class="form-control"
                                placeholder="Re-enter your new password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            />
                            <span class="input-group-text cursor-pointer" title="Show or hide password">
                                <i class="icon-base ti tabler-eye-off"></i>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-2 pt-2">
                        <x-button :href="$dashboardRoute" variant="outline-secondary">
                            Cancel
                        </x-button>
                        <x-button type="submit" variant="primary" icon="check">
                            Save New Password
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="col-lg-5">
            <x-card title="Signed-In Account" icon="shield-lock" bordered class="mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <x-avatar
                        :src="$user->profile_photo_url"
                        :name="$user->name"
                        size="md"
                    />
                    <div>
                        <h6 class="mb-1 fw-bold text-heading">{{ $user->name }}</h6>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-label-primary">{{ $roleLabel }}</span>
                            <span class="badge bg-label-info">{{ $portalLabel }}</span>
                        </div>
                    </div>
                </div>

                <div class="border-top pt-3 small">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <span class="text-muted">Login Identifier</span>
                        <span class="fw-medium text-heading text-break text-end">{{ $user->email }}</span>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Account Status</span>
                        <span class="badge bg-label-{{ $user->is_active ? 'success' : 'danger' }}">
                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </x-card>

            <x-card title="Password Tips" icon="info-circle" bordered>
                <ul class="mb-0 ps-3 small text-muted d-flex flex-column gap-2">
                    <li>Use at least <strong>8 characters</strong> with a mix of letters, numbers, and symbols.</li>
                    <li>Avoid reusing default passwords such as your employee code, admission number, or mobile number.</li>
                    <li>If you forget your password after signing out, contact your school administrator to reset it.</li>
                </ul>
            </x-card>
        </div>
    </div>
</div>
@endsection
