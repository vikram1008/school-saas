<div class="modal fade" id="birthdaySettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('tenant.banners.birthday-settings') }}">
            @csrf
            @method('PUT')

            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0">
                        <i class="ti tabler-cake text-warning me-1"></i>
                        {{ __('banners.birthday.modal_title') }}
                    </h5>
                    <small class="text-muted">{{ __('banners.birthday.modal_subtitle') }}</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                {{-- Live Birthday Preview --}}
                @php
                    $activeBdayTheme = $themes[$birthdaySettings->birthday_theme] ?? $themes['gold'];
                @endphp
                <div class="border rounded-4 p-3 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="bnr-segmented" role="group">
                            <button type="button" class="bnr-segmented-btn js-bday-preview-portal is-active" data-portal="student">
                                <i class="ti tabler-school me-1"></i>{{ __('banners.portals.student') }}
                            </button>
                            <button type="button" class="bnr-segmented-btn js-bday-preview-portal" data-portal="parent">
                                <i class="ti tabler-heart-handshake me-1"></i>{{ __('banners.portals.parent') }}
                            </button>
                            <button type="button" class="bnr-segmented-btn js-bday-preview-portal" data-portal="staff">
                                <i class="ti tabler-chalkboard me-1"></i>{{ __('banners.portals.staff') }}
                            </button>
                        </div>

                        <div class="bnr-segmented" role="group">
                            <button type="button" class="bnr-segmented-btn js-bday-preview-lang is-active" data-lang="en">{{ __('banners.form.preview_en') }}</button>
                            <button type="button" class="bnr-segmented-btn js-bday-preview-lang" data-lang="hi">{{ __('banners.form.preview_hi') }}</button>
                        </div>
                    </div>

                    <div id="birthdayLivePreview"
                         class="rounded-4 p-3 p-md-4 position-relative overflow-hidden shadow-sm"
                         style="background: {{ $activeBdayTheme['gradient'] }}; color: {{ $activeBdayTheme['text_color'] }}; border: 1px solid {{ $activeBdayTheme['border'] }};">
                        <div class="d-flex align-items-start gap-3 position-relative" style="z-index:1;">
                            <div id="bdayPreviewIconBox"
                                 class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 48px; height: 48px; background: {{ $activeBdayTheme['badge_bg'] }}; border: 1px solid {{ $activeBdayTheme['border'] }}; color: {{ $activeBdayTheme['badge_text'] }};">
                                <i class="ti tabler-cake fs-2"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span id="bdayPreviewBadge1"
                                          class="badge rounded-pill"
                                          style="background: {{ $activeBdayTheme['badge_bg'] }}; color: {{ $activeBdayTheme['badge_text'] }};">
                                        {{ __('banners.birthday.badge') }}
                                    </span>
                                    <span id="bdayPreviewBadge2"
                                          class="badge rounded-pill"
                                          style="background: {{ $activeBdayTheme['badge_bg'] }}; color: {{ $activeBdayTheme['badge_text'] }};">
                                        <i class="ti tabler-sparkles me-1"></i>{{ __('banners.birthday.today_only') }}
                                    </span>
                                    <span id="bdayPreviewDisabledPill" class="badge rounded-pill bg-dark bg-opacity-75 text-white d-none">
                                        Disabled for this portal
                                    </span>
                                </div>
                                <h5 id="bdayPreviewTitle" class="fw-bold mb-1" style="color: {{ $activeBdayTheme['text_color'] }};">Happy Birthday, Aarav!</h5>
                                <p id="bdayPreviewMessage" class="mb-0 small" style="color: {{ $activeBdayTheme['muted_color'] }};"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    {{-- Enable Toggles --}}
                    <div class="col-12">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 h-100">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-bday-toggle" type="checkbox" name="student_birthday_enabled" value="1" id="bdayStudentEnabled" @checked($birthdaySettings->student_birthday_enabled)>
                                        <label class="form-check-label fw-semibold small" for="bdayStudentEnabled">{{ __('banners.birthday.student_toggle') }}</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 h-100">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-bday-toggle" type="checkbox" name="parent_child_birthday_enabled" value="1" id="bdayParentEnabled" @checked($birthdaySettings->parent_child_birthday_enabled)>
                                        <label class="form-check-label fw-semibold small" for="bdayParentEnabled">{{ __('banners.birthday.parent_toggle') }}</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded-3 h-100">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-bday-toggle" type="checkbox" name="staff_birthday_enabled" value="1" id="bdayStaffEnabled" @checked($birthdaySettings->staff_birthday_enabled)>
                                        <label class="form-check-label fw-semibold small" for="bdayStaffEnabled">{{ __('banners.birthday.staff_toggle') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Swatch Grid for Birthday Theme --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold mb-2">{{ __('banners.birthday.theme_label') }}</label>
                        <input type="hidden" name="birthday_theme" id="bdayThemeInput" value="{{ $birthdaySettings->birthday_theme }}">
                        <div class="bnr-swatch-grid" id="bdayThemeGrid">
                            @foreach($themes as $tKey => $tMeta)
                                <button type="button"
                                        class="bnr-swatch-tile {{ $birthdaySettings->birthday_theme === $tKey ? 'is-selected' : '' }}"
                                        data-theme="{{ $tKey }}">
                                    <span class="bnr-swatch-dot" style="background: {{ $tMeta['gradient'] }};">
                                        <i class="ti tabler-check fs-6"></i>
                                    </span>
                                    <span class="bnr-swatch-label">{{ $tMeta['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Dynamic Placeholder Hint Box --}}
                    <div class="col-12">
                        <div class="alert alert-info mb-0 py-2 px-3 d-flex flex-wrap align-items-center gap-3 small">
                            <span class="fw-semibold d-inline-flex align-items-center gap-1">
                                <i class="ti tabler-info-circle fs-5"></i>
                                {{ __('banners.birthday.tokens_hint_title') }}:
                            </span>
                            <span>
                                <code class="fw-bold">:name</code> — {{ __('banners.birthday.tokens_hint_name') }}
                            </span>
                            <span>
                                <code class="fw-bold">:school</code> — {{ __('banners.birthday.tokens_hint_school') }}
                            </span>
                        </div>
                    </div>

                    {{-- Student Custom Templates --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStuTitle">{{ __('banners.birthday.student_custom_title') }}</label>
                        <input type="text" id="bdayStuTitle" name="student_birthday_title" class="form-control" value="{{ $birthdaySettings->student_birthday_title }}" placeholder="{{ __('banners.birthday.student_title') }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStuTitleHi">{{ __('banners.birthday.student_custom_title_hi') }}</label>
                        <input type="text" id="bdayStuTitleHi" name="student_birthday_title_hi" class="form-control" value="{{ $birthdaySettings->student_birthday_title_hi }}" placeholder="जन्मदिन मुबारक, :name!">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStuMsg">{{ __('banners.birthday.student_custom_message') }}</label>
                        <textarea id="bdayStuMsg" name="student_birthday_message" class="form-control" rows="2" placeholder="{{ __('banners.birthday.student_message') }}">{{ $birthdaySettings->student_birthday_message }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStuMsgHi">{{ __('banners.birthday.student_custom_message_hi') }}</label>
                        <textarea id="bdayStuMsgHi" name="student_birthday_message_hi" class="form-control" rows="2" placeholder="हिन्दी शुभकामना संदेश...">{{ $birthdaySettings->student_birthday_message_hi }}</textarea>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    {{-- Staff Custom Templates --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStaffTitle">{{ __('banners.birthday.staff_custom_title') }}</label>
                        <input type="text" id="bdayStaffTitle" name="staff_birthday_title" class="form-control" value="{{ $birthdaySettings->staff_birthday_title }}" placeholder="{{ __('banners.birthday.staff_title') }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStaffTitleHi">{{ __('banners.birthday.staff_custom_title_hi') }}</label>
                        <input type="text" id="bdayStaffTitleHi" name="staff_birthday_title_hi" class="form-control" value="{{ $birthdaySettings->staff_birthday_title_hi }}" placeholder="जन्मदिन की हार्दिक शुभकामनाएँ, :name!">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStaffMsg">{{ __('banners.birthday.staff_custom_message') }}</label>
                        <textarea id="bdayStaffMsg" name="staff_birthday_message" class="form-control" rows="2" placeholder="{{ __('banners.birthday.staff_message') }}">{{ $birthdaySettings->staff_birthday_message }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold" for="bdayStaffMsgHi">{{ __('banners.birthday.staff_custom_message_hi') }}</label>
                        <textarea id="bdayStaffMsgHi" name="staff_birthday_message_hi" class="form-control" rows="2" placeholder="हिन्दी शुभकामना संदेश...">{{ $birthdaySettings->staff_birthday_message_hi }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">{{ __('banners.actions.cancel') }}</button>
                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="ti tabler-check me-1"></i>{{ __('banners.actions.save_settings') }}
                </button>
            </div>
        </form>
    </div>
</div>
