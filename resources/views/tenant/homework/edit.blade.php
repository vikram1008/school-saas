@extends('layouts.tenant')

@section('title', __('homework.hero.edit_title') . ' — ' . $homework->title)

@section('page-style')
    @include('tenant.homework.partials.form-styles')
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <x-hero-banner
        :title="__('homework.hero.edit_title')"
        :subtitle="$homework->title"
        :badge="__('homework.hero.badge_edit')"
        badgeIcon="edit"
        gradient="info"
    >
        <x-slot:actions>
            <a href="{{ route('tenant.homework.show', $homework) }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('homework.actions.back') }}
            </a>
        </x-slot:actions>
    </x-hero-banner>

    <form method="POST" action="{{ route('tenant.homework.update', $homework) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('tenant.homework.partials.form', ['homework' => $homework])
    </form>
</div>
@endsection
