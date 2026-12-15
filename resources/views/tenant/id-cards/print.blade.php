@php
    $sch = $schoolSettings ?? \App\Models\SchoolSettings::current();
    $cardOrientation = ($cardSettings['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
    $showBackSide = (bool) ($cardSettings['show_back_side'] ?? true);

    if ($cardOrientation === 'portrait' && $showBackSide) {
        $sheetOrientation = 'landscape';
        $gridColumns = 2;
        $cardsPerPage = 4;
    } elseif ($cardOrientation === 'portrait') {
        $sheetOrientation = 'portrait';
        $gridColumns = 3;
        $cardsPerPage = 9;
    } elseif ($showBackSide) {
        $sheetOrientation = 'portrait';
        $gridColumns = 1;
        $cardsPerPage = 4;
    } else {
        $sheetOrientation = 'portrait';
        $gridColumns = 2;
        $cardsPerPage = 8;
    }

    $pages = $cards->chunk($cardsPerPage);
@endphp
@extends('layouts.print', ['orientation' => $sheetOrientation])

@section('title', $pageTitle ?? __('id_cards.menu.title'))

@section('print-styles')
    @include('tenant.id-cards._card_styles')
    <style>
        @page {
            size: A4 {{ $sheetOrientation }};
            margin: 8mm;
        }

        .print-sheet {
            border-radius: 6px;
            border-color: #cbd5e1;
            background: #ffffff;
        }

        .id-print-pages {
            padding: 12px;
        }

        .id-print-page {
            display: grid;
            grid-template-columns: repeat({{ $gridColumns }}, max-content);
            justify-content: center;
            align-content: start;
            gap: 4mm;
            padding: 2mm 0;
        }

        .id-print-page + .id-print-page {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 2px dashed #cbd5e1;
        }

        .id-print-empty {
            padding: 48px 24px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
        }

        @media print {
            .print-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .id-print-pages {
                padding: 0 !important;
            }

            .id-print-page {
                padding: 0 !important;
                gap: 3.5mm;
            }

            .id-print-page + .id-print-page {
                margin-top: 0 !important;
                padding-top: 0 !important;
                border-top: none !important;
                break-before: page;
                page-break-before: always;
            }

            .id-card-face {
                box-shadow: none !important;
            }
        }
    </style>
@endsection

@section('toolbar')
    <button type="button" onclick="window.print()" class="print-btn print-btn-brand">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>{{ __('id_cards.print.print_button', ['count' => $cards->count()]) }}</span>
    </button>

    <div class="print-toolbar-group">
        <span class="doc-pill doc-pill-brand">
            {{ $cardOrientation === 'portrait' ? __('id_cards.hero.portrait') : __('id_cards.hero.landscape') }} ·
            {{ $showBackSide ? __('id_cards.hero.front_back') : __('id_cards.hero.front_only') }} · CR80 (85.6×54mm)
        </span>

        @php
            $toggleOrientation = $cardOrientation === 'portrait' ? 'landscape' : 'portrait';
            $toggleOrientationLabel = $toggleOrientation === 'portrait' ? __('id_cards.hero.portrait') : __('id_cards.hero.landscape');
        @endphp
        <a href="{{ request()->fullUrlWithQuery(['orientation' => $toggleOrientation]) }}" class="print-btn print-btn-outline">
            {{ __('id_cards.print.switch_to', ['orientation' => $toggleOrientationLabel]) }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['show_back_side' => $showBackSide ? '0' : '1']) }}" class="print-btn print-btn-outline">
            {{ $showBackSide ? __('id_cards.print.front_only_btn') : __('id_cards.print.include_back_btn') }}
        </a>
    </div>

    <div class="print-toolbar-end">
        @if(!empty($backUrl))
            <a href="{{ $backUrl }}" class="print-btn print-btn-outline">
                {{ __('id_cards.print.back_to_generator') }}
            </a>
        @endif
        <button type="button" onclick="closePrintView(@js($backUrl ?? route('tenant.id-cards.index')))" class="print-btn print-btn-light">
            {{ __('id_cards.print.close') }}
        </button>
    </div>
@endsection

@section('sheet')
    @if($cards->isEmpty())
        <div class="id-print-empty">
            {{ $cardType === 'staff' ? __('id_cards.print.empty_staff') : __('id_cards.print.empty_students') }}
        </div>
    @else
        <div class="id-print-pages">
            @foreach($pages as $pageCards)
                <div class="id-print-page">
                    @foreach($pageCards as $card)
                        @include('tenant.id-cards._card_pair', [
                            'card' => $card,
                            'cardSettings' => $cardSettings,
                            'showBackSide' => $showBackSide,
                            'sch' => $sch,
                            'activeYear' => $activeYear,
                        ])
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
@endsection
