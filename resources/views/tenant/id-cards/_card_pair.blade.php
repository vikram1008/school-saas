@php
    $orientation = ($orientation ?? $cardSettings['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
    $showBackSide = $showBackSide ?? (bool) ($cardSettings['show_back_side'] ?? true);
    $previewMode = (bool) ($previewMode ?? false);
    $sch = $sch ?? $schoolSettings ?? \App\Models\SchoolSettings::current();

    $affiliationSummary = collect([
        $sch?->board_affiliation ? $sch->board_affiliation.($sch->affiliation_number ? ' · Aff: '.$sch->affiliation_number : '') : ($sch?->affiliation_number ? 'Aff: '.$sch->affiliation_number : null),
        $sch?->school_code ? 'Code: '.$sch->school_code : null,
    ])->filter()->implode(' · ');

    $defaultValidThru = $card['academic_year'] ?: ($activeYear?->name ?? date('Y'));
    $validThruLabel = trim((string) ($cardSettings['valid_thru'] ?? '')) !== ''
        ? $cardSettings['valid_thru']
        : $defaultValidThru;

    $fieldVisible = static function (string $key) use ($cardSettings, $previewMode): bool {
        return $previewMode || ! empty($cardSettings[$key]);
    };
    $fieldHiddenClass = static function (string $key) use ($cardSettings, $previewMode): string {
        return ($previewMode && empty($cardSettings[$key])) ? 'id-field-hidden' : '';
    };
@endphp

<div class="id-card-cell">
    <span class="id-crop-tl" aria-hidden="true"></span>
    <span class="id-crop-tr" aria-hidden="true"></span>
    <span class="id-crop-bl" aria-hidden="true"></span>
    <span class="id-crop-br" aria-hidden="true"></span>

    <div class="id-card-pair">
        {{-- ═══════════════ FRONT SIDE ═══════════════ --}}
        <div class="id-card-face is-{{ $orientation }}">
            <div class="id-card-watermark" aria-hidden="true"></div>
            <div class="id-card-content">

                @if($orientation === 'portrait')
                    {{-- Portrait Header --}}
                    <div class="id-portrait-header">
                        @if($fieldVisible('show_logo') && $sch?->logo)
                            <div class="id-logo-badge {{ $fieldHiddenClass('show_logo') }}" data-card-field="show_logo">
                                <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.id-logo-badge').style.display='none'">
                            </div>
                        @endif
                        <div class="id-school-meta">
                            <p class="id-school-title">{{ $sch?->school_name ?: config('app.name') }}</p>
                            @if($fieldVisible('show_affiliation') && $affiliationSummary !== '')
                                <p class="id-school-sub {{ $fieldHiddenClass('show_affiliation') }}" data-card-field="show_affiliation">{{ $affiliationSummary }}</p>
                            @endif
                            @if($fieldVisible('show_school_address') && $sch?->full_address)
                                <p class="id-school-sub {{ $fieldHiddenClass('show_school_address') }}" data-card-field="show_school_address">
                                    {{ ($affiliationSummary !== '' && $sch?->city) ? implode(', ', array_filter([$sch->city, $sch->state])) : $sch->full_address }}
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Card Type & Session Ribbon --}}
                    <div class="id-ribbon">
                        <span class="id-ribbon-title" data-card-role="{{ $card['kind'] === 'staff' ? 'title_staff' : 'title_student' }}">{{ $card['card_title'] }}</span>
                        @if($fieldVisible('show_academic_year') && !empty($card['academic_year']))
                            <span class="id-ribbon-year {{ $fieldHiddenClass('show_academic_year') }}" data-card-field="show_academic_year">{{ $card['academic_year'] }}</span>
                        @endif
                    </div>

                    {{-- Photo + Name + Primary Role --}}
                    <div class="id-portrait-hero" style="position: relative;">
                        @if($fieldVisible('show_blood_group') && !empty($card['blood_group']))
                            <span class="id-blood-pill {{ $fieldHiddenClass('show_blood_group') }}" data-card-field="show_blood_group" title="{{ __('student.admin.blood_group') }}">{{ $card['blood_group'] }}</span>
                        @endif

                        @if($fieldVisible('show_photo'))
                            <div class="id-photo-wrap {{ $fieldHiddenClass('show_photo') }}" data-card-field="show_photo">
                                @if(!empty($card['photo_url']))
                                    <img src="{{ $card['photo_url'] }}" alt="{{ $card['name'] }}">
                                @else
                                    <span class="id-photo-initials">{{ $card['initials'] }}</span>
                                @endif
                            </div>
                        @endif

                        <p class="id-holder-name">{{ $card['name'] }}</p>
                        @if($fieldVisible('show_bilingual_name') && !empty($card['name_hi']))
                            <div class="id-holder-name-hi {{ $fieldHiddenClass('show_bilingual_name') }}" data-card-field="show_bilingual_name">{{ $card['name_hi'] }}</div>
                        @endif
                        @if($fieldVisible('show_class_or_designation') && !empty($card['role_value']))
                            <span class="id-holder-role {{ $fieldHiddenClass('show_class_or_designation') }}" data-card-field="show_class_or_designation">{{ $card['role_value'] }}</span>
                        @endif
                    </div>

                    {{-- Metadata Grid --}}
                    <div class="id-details-box">
                        <table class="id-kv-table">
                            @if($fieldVisible('show_id_number') && !empty($card['id_value']))
                                <tr class="{{ $fieldHiddenClass('show_id_number') }}" data-card-field="show_id_number">
                                    <td class="id-kv-key">{{ $card['id_label'] }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val font-mono tabular-nums">{{ $card['id_value'] }}</td>
                                </tr>
                            @endif
                            @if($fieldVisible('show_sr_number') && !empty($card['secondary_id_value']))
                                <tr class="{{ $fieldHiddenClass('show_sr_number') }}" data-card-field="show_sr_number">
                                    <td class="id-kv-key">{{ $card['secondary_id_label'] }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val font-mono tabular-nums">{{ $card['secondary_id_value'] }}</td>
                                </tr>
                            @endif
                            @if($fieldVisible('show_class_or_designation') && !empty($card['department_value']))
                                <tr class="{{ $fieldHiddenClass('show_class_or_designation') }}" data-card-field="show_class_or_designation">
                                    <td class="id-kv-key">{{ $card['department_label'] }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val">{{ $card['department_value'] }}</td>
                                </tr>
                            @endif
                            @if($fieldVisible('show_parent_name') && !empty($card['parent_name']))
                                <tr class="{{ $fieldHiddenClass('show_parent_name') }}" data-card-field="show_parent_name">
                                    <td class="id-kv-key">{{ __('id_cards.print.father_guardian') }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val">{{ $card['parent_name'] }}</td>
                                </tr>
                            @endif
                            @if($fieldVisible('show_dob') && !empty($card['dob']))
                                <tr class="{{ $fieldHiddenClass('show_dob') }}" data-card-field="show_dob">
                                    <td class="id-kv-key">{{ __('id_cards.print.dob') }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val tabular-nums">{{ $card['dob'] }}</td>
                                </tr>
                            @endif
                            @if($fieldVisible('show_emergency_contact') && !empty($card['emergency_contact']))
                                <tr class="{{ $fieldHiddenClass('show_emergency_contact') }}" data-card-field="show_emergency_contact">
                                    <td class="id-kv-key">{{ __('id_cards.print.emergency') }}</td>
                                    <td class="id-kv-sep">:</td>
                                    <td class="id-kv-val tabular-nums">{{ $card['emergency_contact'] }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>

                    {{-- Footer: Barcode & Principal Signature --}}
                    <div class="id-portrait-footer">
                        @if($fieldVisible('show_barcode') && !empty($card['barcode_svg']))
                            <div class="id-barcode-block {{ $fieldHiddenClass('show_barcode') }}" data-card-field="show_barcode">
                                <div class="id-barcode-svg-wrap">{!! $card['barcode_svg'] !!}</div>
                                <div class="id-barcode-text">{{ $card['barcode_value'] }}</div>
                            </div>
                        @else
                            <div style="flex: 1;"></div>
                        @endif

                        @if($fieldVisible('show_principal_signature'))
                            <div class="id-sig-block {{ $fieldHiddenClass('show_principal_signature') }}" data-card-field="show_principal_signature">
                                <div class="id-sig-img-wrap">
                                    @if($sch?->principal_signature_url)
                                        <img src="{{ $sch->principal_signature_url }}" alt="{{ __('id_cards.print.principal') }}">
                                    @endif
                                </div>
                                <div class="id-sig-label">{{ __('id_cards.print.principal') }}</div>
                            </div>
                        @endif
                    </div>

                @else
                    {{-- Landscape Header --}}
                    <div class="id-landscape-header">
                        @if($fieldVisible('show_logo') && $sch?->logo)
                            <div class="id-logo-badge {{ $fieldHiddenClass('show_logo') }}" data-card-field="show_logo">
                                <img src="{{ $sch->logo_url }}" alt="{{ $sch->school_name }}" onerror="this.closest('.id-logo-badge').style.display='none'">
                            </div>
                        @endif
                        <div class="id-school-meta">
                            <p class="id-school-title">{{ $sch?->school_name ?: config('app.name') }}</p>
                            @if($fieldVisible('show_school_address') && $sch?->full_address)
                                <p class="id-school-sub {{ $fieldHiddenClass('show_school_address') }}" data-card-field="show_school_address">{{ $sch->full_address }}</p>
                            @endif
                            @if($fieldVisible('show_affiliation') && $affiliationSummary !== '')
                                <p class="id-school-sub {{ $fieldHiddenClass('show_affiliation') }}" data-card-field="show_affiliation">{{ $affiliationSummary }}</p>
                            @endif
                        </div>
                        <div class="id-landscape-badge">
                            <span class="id-landscape-card-tag" data-card-role="{{ $card['kind'] === 'staff' ? 'title_staff' : 'title_student' }}">
                                {{ $card['kind'] === 'staff' ? __('id_cards.print.staff_tag') : __('id_cards.print.student_tag') }}
                            </span>
                            @if($fieldVisible('show_academic_year') && !empty($card['academic_year']))
                                <span class="id-landscape-session {{ $fieldHiddenClass('show_academic_year') }}" data-card-field="show_academic_year">{{ $card['academic_year'] }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Landscape Body (Admission/Employee ID placed in full-width info column so it never clips) --}}
                    <div class="id-landscape-body">
                        @if($fieldVisible('show_photo'))
                            <div class="id-landscape-photo-col {{ $fieldHiddenClass('show_photo') }}" data-card-field="show_photo">
                                <div class="id-photo-wrap">
                                    @if(!empty($card['photo_url']))
                                        <img src="{{ $card['photo_url'] }}" alt="{{ $card['name'] }}">
                                    @else
                                        <span class="id-photo-initials">{{ $card['initials'] }}</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="id-landscape-info-col">
                            <div class="id-landscape-top-row">
                                <div style="min-width: 0; flex: 1;">
                                    <p class="id-holder-name">{{ $card['name'] }}</p>
                                    @if($fieldVisible('show_bilingual_name') && !empty($card['name_hi']))
                                        <div class="id-holder-name-hi {{ $fieldHiddenClass('show_bilingual_name') }}" data-card-field="show_bilingual_name">{{ $card['name_hi'] }}</div>
                                    @endif
                                    @if($fieldVisible('show_class_or_designation') && !empty($card['role_value']))
                                        <span class="id-holder-role {{ $fieldHiddenClass('show_class_or_designation') }}" data-card-field="show_class_or_designation">{{ $card['role_value'] }}</span>
                                    @endif
                                </div>
                                @if($fieldVisible('show_blood_group') && !empty($card['blood_group']))
                                    <span class="id-landscape-blood {{ $fieldHiddenClass('show_blood_group') }}" data-card-field="show_blood_group">{{ $card['blood_group'] }}</span>
                                @endif
                            </div>

                            <table class="id-kv-table">
                                @if($fieldVisible('show_id_number') && !empty($card['id_value']))
                                    <tr class="{{ $fieldHiddenClass('show_id_number') }}" data-card-field="show_id_number">
                                        <td class="id-kv-key">{{ $card['id_label'] }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val font-mono tabular-nums">{{ $card['id_value'] }}</td>
                                    </tr>
                                @endif
                                @if($fieldVisible('show_sr_number') && !empty($card['secondary_id_value']))
                                    <tr class="{{ $fieldHiddenClass('show_sr_number') }}" data-card-field="show_sr_number">
                                        <td class="id-kv-key">{{ $card['secondary_id_label'] }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val font-mono tabular-nums">{{ $card['secondary_id_value'] }}</td>
                                    </tr>
                                @endif
                                @if($fieldVisible('show_class_or_designation') && !empty($card['department_value']))
                                    <tr class="{{ $fieldHiddenClass('show_class_or_designation') }}" data-card-field="show_class_or_designation">
                                        <td class="id-kv-key">{{ $card['department_label'] }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val">{{ $card['department_value'] }}</td>
                                    </tr>
                                @endif
                                @if($fieldVisible('show_parent_name') && !empty($card['parent_name']))
                                    <tr class="{{ $fieldHiddenClass('show_parent_name') }}" data-card-field="show_parent_name">
                                        <td class="id-kv-key">{{ __('id_cards.print.father_guardian') }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val">{{ $card['parent_name'] }}</td>
                                    </tr>
                                @endif
                                @if($fieldVisible('show_dob') && !empty($card['dob']))
                                    <tr class="{{ $fieldHiddenClass('show_dob') }}" data-card-field="show_dob">
                                        <td class="id-kv-key">{{ __('id_cards.print.dob') }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val tabular-nums">{{ $card['dob'] }}</td>
                                    </tr>
                                @endif
                                @if($fieldVisible('show_emergency_contact') && !empty($card['emergency_contact']))
                                    <tr class="{{ $fieldHiddenClass('show_emergency_contact') }}" data-card-field="show_emergency_contact">
                                        <td class="id-kv-key">{{ __('id_cards.print.emergency') }}</td>
                                        <td class="id-kv-sep">:</td>
                                        <td class="id-kv-val tabular-nums">{{ $card['emergency_contact'] }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    {{-- Landscape Footer --}}
                    <div class="id-landscape-footer">
                        @if($fieldVisible('show_barcode') && !empty($card['barcode_svg']))
                            <div class="id-barcode-block {{ $fieldHiddenClass('show_barcode') }}" data-card-field="show_barcode" style="max-width: 52mm;">
                                <div class="id-barcode-svg-wrap">{!! $card['barcode_svg'] !!}</div>
                                <div class="id-barcode-text">{{ $card['barcode_value'] }}</div>
                            </div>
                        @else
                            <div style="flex: 1;"></div>
                        @endif

                        @if($fieldVisible('show_principal_signature'))
                            <div class="id-sig-block {{ $fieldHiddenClass('show_principal_signature') }}" data-card-field="show_principal_signature" style="width: 20mm;">
                                <div class="id-sig-img-wrap">
                                    @if($sch?->principal_signature_url)
                                        <img src="{{ $sch->principal_signature_url }}" alt="{{ __('id_cards.print.principal') }}">
                                    @endif
                                </div>
                                <div class="id-sig-label">{{ __('id_cards.print.principal') }}</div>
                            </div>
                        @endif
                    </div>
                @endif

            </div>
        </div>

        {{-- ═══════════════ BACK SIDE (OPTIONAL) ═══════════════ --}}
        @if($previewMode || $showBackSide)
            <div class="id-card-face is-{{ $orientation }} {{ ($previewMode && ! $showBackSide) ? 'id-field-hidden' : '' }}" data-card-side="back">
                <div class="id-card-watermark" aria-hidden="true"></div>
                <div class="id-card-content">
                    <div class="id-back-header">
                        <span class="id-back-header-title">{{ __('id_cards.print.card_info_title') }}</span>
                        <span class="id-back-valid">
                            {{ __('id_cards.print.valid_prefix') }}
                            <span data-card-role="valid_thru" data-default-valid="{{ $defaultValidThru }}">{{ $validThruLabel }}</span>
                        </span>
                    </div>

                    <div class="id-back-body">
                        @if($fieldVisible('show_address') && !empty($card['address']))
                            <div class="id-back-panel {{ $fieldHiddenClass('show_address') }}" data-card-field="show_address">
                                <div class="id-back-label">{{ __('id_cards.print.residential_address') }}</div>
                                <div class="id-back-text">{{ $card['address'] }}</div>
                            </div>
                        @endif

                        @if($fieldVisible('show_emergency_contact') && !empty($card['emergency_contact']))
                            <div class="id-back-panel {{ $fieldHiddenClass('show_emergency_contact') }}" data-card-field="show_emergency_contact">
                                <div class="id-back-label">{{ __('id_cards.print.emergency_contact') }}</div>
                                <div class="id-back-text tabular-nums fw-bold">{{ $card['emergency_contact'] }}</div>
                            </div>
                        @endif

                        @if($previewMode || !empty($cardSettings['back_instructions']))
                            <div class="id-back-panel {{ ($previewMode && empty($cardSettings['back_instructions'])) ? 'id-field-hidden' : '' }}" data-card-role="instructions_panel">
                                <div class="id-back-label">{{ __('id_cards.print.instructions') }}</div>
                                <div class="id-back-instructions" data-card-role="instructions">{{ $cardSettings['back_instructions'] ?? '' }}</div>
                            </div>
                        @endif

                        <div class="id-back-school-box">
                            <div class="id-back-school-name">{{ $sch?->school_name ?: config('app.name') }}</div>
                            <div class="id-back-school-contact">
                                @if($sch?->full_address)
                                    <div>{{ $sch->full_address }}</div>
                                @endif
                                @if($sch?->phone || $sch?->email)
                                    <div>
                                        @if($sch?->phone) Ph: {{ $sch->phone }} @endif
                                        @if($sch?->phone && $sch?->email) · @endif
                                        @if($sch?->email) {{ $sch->email }} @endif
                                    </div>
                                @endif
                                @if($sch?->website)
                                    <div>{{ $sch->website }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($fieldVisible('show_barcode') && !empty($card['barcode_svg']))
                        <div class="id-back-footer {{ $fieldHiddenClass('show_barcode') }}" data-card-field="show_barcode">
                            <div class="id-barcode-block">
                                <div class="id-barcode-svg-wrap">{!! $card['barcode_svg'] !!}</div>
                                <div class="id-barcode-text">{{ $card['barcode_value'] }}</div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
