@extends('layouts.tenant')

@section('title', __('homework.hero.parent_title') . ' — ' . $student->localized_full_name)

@section('content')
<div class="parent-portal-homework">

    <x-hero-banner
        :title="__('homework.hero.parent_title')"
        :subtitle="__('homework.hero.parent_subtitle', ['student' => $student->localized_full_name, 'class' => $student->class_section])"
        :badge="__('homework.hero.badge_view')"
        badgeIcon="notebook"
        gradient="primary"
    >
        <x-slot:actions>
            <a href="{{ route('tenant.parent-portal.child', $student->id) }}"
               class="btn fw-semibold px-3"
               style="background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: .75rem;">
                <i class="ti tabler-arrow-left me-1"></i> {{ __('homework.actions.back') }}
            </a>
            <a href="{{ route('tenant.parent-portal.dashboard') }}"
               class="btn fw-semibold px-3"
               style="background: #fff; color: #4f46e5; border-radius: .75rem; border: none;">
                <i class="ti tabler-layout-dashboard me-1"></i> {{ __('homework.actions.dashboard') }}
            </a>
        </x-slot:actions>
    </x-hero-banner>

    {{-- Sibling Switcher --}}
    @if(isset($parent) && $parent->students->count() > 1)
        <div class="card border-0 shadow-sm mb-4 rounded-3 p-2 bg-body">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small fw-semibold px-2">
                    <i class="icon-base ti tabler-users me-1"></i> {{ __('homework.portal.select_child') }}
                </span>
                @foreach($parent->students as $sibling)
                    <a href="{{ route('tenant.parent-portal.homework', $sibling->id) }}"
                       class="btn btn-sm {{ $sibling->id == $student->id ? 'btn-primary' : 'btn-label-secondary' }} rounded-pill">
                        {{ $sibling->localized_full_name }} ({{ $sibling->class?->name ?? __('student.common.class') }})
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('tenant.partials.homework-portal-feed', [
        'filterAction' => route('tenant.parent-portal.homework', $student->id),
        'downloadUrlBuilder' => fn ($hw, $att) => route('tenant.parent-portal.homework.download', [$student->id, $hw, $att]),
    ])

</div>
@endsection
