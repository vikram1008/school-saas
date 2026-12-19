@extends('layouts.tenant')

@section('title', __('student.id_card.title'))

@section('content')
@include('tenant.id-cards._card_styles')

<style>
    .id-card-page {
        width: 100%;
    }

    .id-card-page-header {
        width: 100%;
    }

    .id-card-preview-stage {
        min-height: 360px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background:
            radial-gradient(circle at top left, rgba(79, 70, 229, 0.08), transparent 36%),
            linear-gradient(145deg, #f8fafc, #eef2ff);
        padding: 28px 20px;
    }

    .id-card-preview-stage .id-card-cell {
        flex-shrink: 0;
    }

    .id-card-preview-stage.orientation-landscape .id-card-pair,
    .id-card-preview-stage.orientation-portrait .id-card-pair {
        transform-origin: center;
    }

    @media (max-width: 576px) {
        .id-card-page-header {
            align-items: flex-start !important;
            flex-wrap: wrap;
        }

        .id-card-page-header .id-card-print-button {
            width: 100%;
            justify-content: center;
        }

        .id-card-preview-stage {
            min-height: 300px;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
        }

        .id-card-preview-stage.orientation-portrait .id-card-pair {
            transform: scale(.62);
        }

        .id-card-preview-stage.orientation-landscape .id-card-pair {
            transform: scale(.42);
        }
    }
</style>

<div class="id-card-page">
    <div class="id-card-page-header d-flex align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ $backUrl }}" class="btn btn-icon btn-label-secondary rounded-circle" title="{{ __('student.actions.back') }}">
                <i class="icon-base ti tabler-arrow-left"></i>
            </a>
            <div>
                <h4 class="mb-1 fw-bold text-heading">{{ __('student.id_card.title') }}</h4>
                <p class="mb-0 text-muted small">{{ $student->localized_full_name }} · {{ $student->class_section }}</p>
            </div>
        </div>
        <a href="{{ $printUrl }}" target="_blank" class="id-card-print-button btn btn-primary">
            <i class="icon-base ti tabler-printer me-1"></i>
            {{ __('student.id_card.print') }}
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="fw-semibold text-heading d-block">{{ __('student.id_card.preview') }}</span>
                    <small class="text-muted">
                        {{ $cardSettings['orientation'] === 'landscape' ? __('student.id_card.landscape') : __('student.id_card.portrait') }}
                        · CR80 format
                    </small>
                </div>
                <span class="badge bg-label-success rounded-pill">
                    {{ __('student.statuses.' . ($student->status ?? 'active')) }}
                </span>
            </div>

            <div class="id-card-preview-stage orientation-{{ ($cardSettings['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait' }}">
                @include('tenant.id-cards._card_pair', [
                    'card' => $card,
                    'cardSettings' => $cardSettings,
                    'showBackSide' => (bool) ($cardSettings['show_back_side'] ?? true),
                    'sch' => \App\Models\SchoolSettings::current(),
                    'activeYear' => $activeYear,
                    'previewMode' => false,
                ])
            </div>
        </div>
    </div>
</div>
@endsection
