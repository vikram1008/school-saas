@extends('layouts.tenant')

@section('title', 'School Settings')

@section('vendor-style')
    @vite(['resources/assets/vendor/libs/flatpickr/flatpickr.scss'])
@endsection

@section('page-style')
<style>
.school-settings-tabs {
    display: flex;
    flex-wrap: wrap !important;
    width: 100%;
    max-width: 100%;
}
.school-settings-tabs .nav-item {
    max-width: 100%;
}
.school-settings-tabs .nav-link {
    margin-inline-end: 0 !important;
    padding: 0.75rem 1rem;
    justify-content: center;
}
@media (max-width: 767.98px) {
    .school-settings-tabs .nav-item {
        flex: 1 1 auto;
    }
    .school-settings-tabs .nav-link {
        padding: 0.65rem 0.85rem;
        font-size: 0.875rem;
    }
}
@media (min-width: 1200px) {
    .school-settings-tabs .nav-link {
        padding: 1rem 1.35rem;
    }
}
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Hero Banner --}}
    <div class="card mb-4" style="background: linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #7c3aed 100%); border: none; border-radius: 1rem; overflow: hidden; position: relative;">
        <span style="position: absolute; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); top: -50px; right: -40px; pointer-events: none;"></span>
        <span style="position: absolute; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -30px; left: 30px; pointer-events: none;"></span>
        <div class="card-body py-4 px-4" style="position: relative; z-index: 1;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <span style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.3); color:#fff; font-size:.72rem; font-weight:600; letter-spacing:.05em; text-transform:uppercase; padding:.25rem .85rem; border-radius:50rem; margin-bottom:.75rem;">
                        <i class="ti tabler-settings" style="font-size:.85rem;"></i>
                        System Configuration
                    </span>
                    <h4 class="mb-1" style="color:#fff; font-weight:700;">School Settings / विद्यालय सेटिंग</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.85);">Manage your school's profile, official logo, bilingual headers, contact details, and document templates.</p>
                </div>
                <div class="d-flex gap-2 align-items-center bg-white p-2 rounded-3 shadow-sm flex-shrink-0">
                    <img id="logoLivePreview"
                         src="{{ $settings->logo_url }}"
                         alt="School Logo"
                         style="height:48px; width:auto; max-width:140px; object-fit:contain;">
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible mb-4">
            <i class="icon-base ti tabler-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible mb-4">
            <i class="icon-base ti tabler-alert-circle me-1"></i>
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('tenant.settings.school.update') }}"
          method="POST"
          enctype="multipart/form-data"
          novalidate>
        @csrf @method('PUT')

        <div class="row g-4">

            {{-- LEFT: Logo & Branding --}}
            <div class="col-lg-4">

                {{-- Logo Card --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="icon-base ti tabler-photo me-1 text-primary"></i>
                            Logo & Favicon
                        </h5>
                    </div>
                    <div class="card-body">

                        {{-- Logo --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">School Logo</label>
                            <div class="border rounded p-3 text-center mb-2"
                                 style="background:#fafafa; min-height:100px; display:flex; align-items:center; justify-content:center;">
                                <img id="logoPreview"
                                     src="{{ $settings->logo_url }}"
                                     alt="Logo"
                                     style="max-height:90px; max-width:100%; object-fit:contain;">
                            </div>
                            <input type="file"
                                   name="logo"
                                   id="logoInput"
                                   class="form-control form-control-sm @error('logo') is-invalid @enderror"
                                   accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                   onchange="previewImage(this,'logoPreview','logoLivePreview')">
                            <div class="form-text">PNG, JPG, SVG, WebP. Max 2MB. Transparent PNG recommended.</div>
                            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if($settings->logo)
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                                    <label class="form-check-label small text-danger" for="removeLogo">
                                        Remove current logo
                                    </label>
                                </div>
                            @endif
                        </div>

                        <hr>

                        {{-- Favicon --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Favicon</label>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <img id="faviconPreview"
                                     src="{{ $settings->favicon_url }}"
                                     style="width:32px; height:32px; object-fit:contain; border:1px solid #eee; border-radius:4px; background:#fafafa;">
                                <span class="text-muted small">Shown in browser tab</span>
                            </div>
                            <input type="file"
                                   name="favicon"
                                   class="form-control form-control-sm"
                                   accept="image/png,image/jpeg,image/x-icon"
                                   onchange="previewImage(this,'faviconPreview',null)">
                            <div class="form-text">32×32 or 64×64 PNG. Max 512KB.</div>
                            @if($settings->favicon)
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_favicon" value="1">
                                    <label class="form-check-label small text-danger">Remove current favicon</label>
                                </div>
                            @endif
                        </div>

                        <hr>

                        {{-- Primary Color --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Brand Color</label>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <input type="color"
                                       name="primary_color"
                                       class="form-control form-control-color"
                                       value="{{ old('primary_color', $settings->primary_color) }}"
                                       style="width:48px; height:38px; padding:2px;">
                                <input type="text"
                                       id="colorHex"
                                       class="form-control form-control-sm font-monospace"
                                       value="{{ old('primary_color', $settings->primary_color) }}"
                                       pattern="#[0-9A-Fa-f]{6}"
                                       placeholder="#696cff"
                                       style="max-width:100px;"
                                       readonly>
                                <span class="text-muted small">Used in receipts & reports</span>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Principal Signature --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="icon-base ti tabler-signature me-1 text-success"></i>
                            Principal Signature
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($settings->principal_signature_url)
                            <div class="border rounded p-2 text-center mb-2"
                                 style="background:#fafafa; min-height:60px;">
                                <img src="{{ $settings->principal_signature_url }}"
                                     alt="Signature"
                                     style="max-height:60px; max-width:100%; object-fit:contain;">
                            </div>
                        @endif
                        <input type="file" name="principal_signature"
                               class="form-control form-control-sm"
                               accept="image/png,image/jpeg">
                        <div class="form-text">PNG with transparent background recommended. Max 1MB.</div>
                        @if($settings->principal_signature)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_signature" value="1">
                                <label class="form-check-label small text-danger">Remove signature</label>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            {{-- RIGHT: Info tabs --}}
            <div class="col-lg-8">

                {{-- Nav tabs --}}
                <div class="card">
                    <div class="card-header border-bottom p-0">
                        <ul class="nav nav-tabs border-0 flex-wrap school-settings-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#tab-identity">
                                    <i class="icon-base ti tabler-school me-1"></i> Identity
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-contact">
                                    <i class="icon-base ti tabler-phone me-1"></i> Contact
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-address">
                                    <i class="icon-base ti tabler-map-pin me-1"></i> Address
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-academic">
                                    <i class="icon-base ti tabler-certificate me-1"></i> Academic
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-documents">
                                    <i class="icon-base ti tabler-file-text me-1"></i> Documents
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-preferences">
                                    <i class="icon-base ti tabler-adjustments-horizontal me-1"></i> Preferences
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#tab-plan">
                                    <i class="icon-base ti tabler-packages me-1"></i> Plan &amp; Modules
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body tab-content pt-4">

                        {{-- TAB: Identity --}}
                        <div class="tab-pane fade show active" id="tab-identity">
                            <div class="row g-3">
                                <div class="col-sm-7">
                                    <label class="form-label fw-semibold">
                                        School Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="school_name"
                                           class="form-control @error('school_name') is-invalid @enderror"
                                           value="{{ old('school_name', $settings->school_name) }}"
                                           placeholder="Full school name"
                                           data-hindi-target="[name='school_name_hi']"
                                           required>
                                    <div class="invalid-feedback">School name is required.</div>
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label fw-semibold">
                                        विद्यालय का नाम <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="school_name_hi" class="form-control"
                                           value="{{ old('school_name_hi', $settings->school_name_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-7">
                                    <label class="form-label fw-semibold">Tagline / Motto</label>
                                    <input type="text" name="tagline" class="form-control"
                                           value="{{ old('tagline', $settings->tagline) }}"
                                           placeholder="e.g. Knowledge is Power"
                                           data-hindi-target="[name='tagline_hi']">
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label fw-semibold">
                                        आदर्श वाक्य <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="tagline_hi" class="form-control"
                                           value="{{ old('tagline_hi', $settings->tagline_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Principal Name</label>
                                    <input type="text" name="principal_name" class="form-control"
                                           value="{{ old('principal_name', $settings->principal_name) }}"
                                           placeholder="Full name"
                                           data-hindi-target="[name='principal_name_hi']">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        प्राचार्य का नाम <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="principal_name_hi" class="form-control"
                                           value="{{ old('principal_name_hi', $settings->principal_name_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Contact --}}
                        <div class="tab-pane fade" id="tab-contact">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="icon-base ti tabler-mail"></i>
                                        </span>
                                        <input type="email" name="email" class="form-control"
                                               value="{{ old('email', $settings->email) }}"
                                               placeholder="school@example.com">
                                    </div>
                                    @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Website</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="icon-base ti tabler-world"></i>
                                        </span>
                                        <input type="url" name="website" class="form-control"
                                               value="{{ old('website', $settings->website) }}"
                                               placeholder="https://myschool.edu">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Primary Phone</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="icon-base ti tabler-phone"></i>
                                        </span>
                                        <input type="text" name="phone" class="form-control"
                                               value="{{ old('phone', $settings->phone) }}"
                                               placeholder="Primary number">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Alternate Phone</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="icon-base ti tabler-phone-plus"></i>
                                        </span>
                                        <input type="text" name="phone_alt" class="form-control"
                                               value="{{ old('phone_alt', $settings->phone_alt) }}"
                                               placeholder="Secondary number">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Address --}}
                        <div class="tab-pane fade" id="tab-address">
                            <div class="row g-3">
                                <div class="col-sm-7">
                                    <label class="form-label fw-semibold">Address Line 1</label>
                                    <input type="text" name="address_line1" class="form-control"
                                           value="{{ old('address_line1', $settings->address_line1) }}"
                                           placeholder="Building / Street"
                                           data-hindi-target="[name='address_line1_hi']">
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label fw-semibold">
                                        पता पंक्ति 1 <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="address_line1_hi" class="form-control"
                                           value="{{ old('address_line1_hi', $settings->address_line1_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-7">
                                    <label class="form-label fw-semibold">Address Line 2</label>
                                    <input type="text" name="address_line2" class="form-control"
                                           value="{{ old('address_line2', $settings->address_line2) }}"
                                           placeholder="Area / Landmark"
                                           data-hindi-target="[name='address_line2_hi']">
                                </div>
                                <div class="col-sm-5">
                                    <label class="form-label fw-semibold">
                                        पता पंक्ति 2 <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="address_line2_hi" class="form-control"
                                           value="{{ old('address_line2_hi', $settings->address_line2_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">City</label>
                                    <input type="text" name="city" class="form-control"
                                           value="{{ old('city', $settings->city) }}"
                                           data-hindi-target="[name='city_hi']">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">
                                        शहर <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="city_hi" class="form-control"
                                           value="{{ old('city_hi', $settings->city_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">PIN Code</label>
                                    <input type="text" name="pincode" class="form-control"
                                           value="{{ old('pincode', $settings->pincode) }}"
                                           placeholder="6-digit" maxlength="6">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">State</label>
                                    <input type="text" name="state" class="form-control"
                                           value="{{ old('state', $settings->state) }}"
                                           data-hindi-target="[name='state_hi']">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">
                                        राज्य <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <input type="text" name="state_hi" class="form-control"
                                           value="{{ old('state_hi', $settings->state_hi) }}"
                                           placeholder="हिंदी में">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">Country</label>
                                    <input type="text" name="country" class="form-control"
                                           value="{{ old('country', $settings->country ?? 'India') }}">
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Academic --}}
                        <div class="tab-pane fade" id="tab-academic">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Board / Affiliation</label>
                                    <input type="text" name="board_affiliation" class="form-control"
                                           value="{{ old('board_affiliation', $settings->board_affiliation) }}"
                                           placeholder="e.g. CBSE, RBSE, ICSE">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">School Code</label>
                                    <input type="text" name="school_code" class="form-control"
                                           value="{{ old('school_code', $settings->school_code) }}"
                                           placeholder="Board-assigned school code">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Affiliation Number</label>
                                    <input type="text" name="affiliation_number" class="form-control"
                                           value="{{ old('affiliation_number', $settings->affiliation_number) }}"
                                           placeholder="Affiliation certificate number">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">UDISE Code</label>
                                    <input type="text" name="udise_code" class="form-control"
                                           value="{{ old('udise_code', $settings->udise_code) }}"
                                           placeholder="11-digit UDISE+ code">
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Documents --}}
                        <div class="tab-pane fade" id="tab-documents">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-semibold">
                                        Fee Receipt Footer Note
                                    </label>
                                    <textarea name="receipt_footer_note"
                                              class="form-control" rows="3"
                                              placeholder="e.g. This is a computer generated receipt. No signature required."
                                              data-hindi-target="[name='receipt_footer_note_hi']">{{ old('receipt_footer_note', $settings->receipt_footer_note) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">
                                        रसीद पाद टिप्पणी <span class="badge bg-label-warning">हिं</span>
                                    </label>
                                    <textarea name="receipt_footer_note_hi"
                                              class="form-control" rows="3"
                                              placeholder="हिंदी में">{{ old('receipt_footer_note_hi', $settings->receipt_footer_note_hi) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <div class="alert alert-info small mb-0">
                                        <i class="icon-base ti tabler-info-circle me-1"></i>
                                        This note appears at the bottom of every fee receipt, result card, and official printout.
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Preferences / प्राथमिकताएं --}}
                        <div class="tab-pane fade" id="tab-preferences">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        Timezone / समय क्षेत्र
                                    </label>
                                    <select name="timezone" class="form-select @error('timezone') is-invalid @enderror">
                                        @php
                                            $currentTimezone = old('timezone', $settings->timezone ?? 'Asia/Kolkata');
                                            $timezones = [
                                                'Asia/Kolkata' => 'Asia/Kolkata (IST - Indian Standard Time)',
                                                'UTC' => 'UTC (Coordinated Universal Time)',
                                                'Asia/Dubai' => 'Asia/Dubai (GST - Gulf Standard Time)',
                                                'Asia/Kathmandu' => 'Asia/Kathmandu (NPT - Nepal Time)',
                                                'Asia/Dhaka' => 'Asia/Dhaka (BST - Bangladesh Standard Time)',
                                                'Asia/Singapore' => 'Asia/Singapore (SGT - Singapore Time)',
                                                'Asia/Bangkok' => 'Asia/Bangkok (ICT - Indochina Time)',
                                                'Europe/London' => 'Europe/London (GMT/BST)',
                                                'America/New_York' => 'America/New_York (EST/EDT)',
                                                'America/Chicago' => 'America/Chicago (CST/CDT)',
                                                'America/Los_Angeles' => 'America/Los_Angeles (PST/PDT)',
                                                'Australia/Sydney' => 'Australia/Sydney (AEST/AEDT)',
                                            ];
                                        @endphp
                                        @foreach($timezones as $tzValue => $tzLabel)
                                            <option value="{{ $tzValue }}" {{ $currentTimezone === $tzValue ? 'selected' : '' }}>
                                                {{ $tzLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Used for attendance records, activity timestamps, and fee receipts.</div>
                                    @error('timezone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        Date Format / दिनांक प्रारूप
                                    </label>
                                    <select name="date_format" class="form-select @error('date_format') is-invalid @enderror">
                                        @php
                                            $currentFormat = old('date_format', $settings->date_format ?? 'd/m/Y');
                                            $formats = [
                                                'd/m/Y' => 'DD/MM/YYYY (e.g. ' . date('d/m/Y') . ' - Indian Standard)',
                                                'd-m-Y' => 'DD-MM-YYYY (e.g. ' . date('d-m-Y') . ')',
                                                'd M Y' => 'DD Mon YYYY (e.g. ' . date('d M Y') . ')',
                                                'M d, Y' => 'Mon DD, YYYY (e.g. ' . date('M d, Y') . ')',
                                                'Y-m-d' => 'YYYY-MM-DD (e.g. ' . date('Y-m-d') . ' - ISO)',
                                            ];
                                        @endphp
                                        @foreach($formats as $fmtValue => $fmtLabel)
                                            <option value="{{ $fmtValue }}" {{ $currentFormat === $fmtValue ? 'selected' : '' }}>
                                                {{ $fmtLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Display format for dates on printable reports, marks, and cards.</div>
                                    @error('date_format')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        Currency Symbol / मुद्रा प्रतीक
                                    </label>
                                    <input type="text" name="currency_symbol"
                                           class="form-control @error('currency_symbol') is-invalid @enderror"
                                           value="{{ old('currency_symbol', $settings->currency_symbol ?? '₹') }}"
                                           placeholder="e.g. ₹, $, AED, £"
                                           maxlength="10">
                                    <div class="form-text">Displayed on fee receipts, dues, vouchers, and statements.</div>
                                    @error('currency_symbol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        Currency Code / मुद्रा कोड
                                    </label>
                                    <input type="text" name="currency_code"
                                           class="form-control text-uppercase @error('currency_code') is-invalid @enderror"
                                           value="{{ old('currency_code', $settings->currency_code ?? 'INR') }}"
                                           placeholder="e.g. INR, USD, AED, GBP"
                                           maxlength="10">
                                    <div class="form-text">Three-letter ISO currency code (e.g., INR, USD).</div>
                                    @error('currency_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">
                                        Attendance Edit Lock Window / उपस्थिति लॉक अवधि
                                    </label>
                                    <select name="attendance_lock_days" class="form-select @error('attendance_lock_days') is-invalid @enderror">
                                        @php
                                            $lockDays = (int) old('attendance_lock_days', $settings->attendance_lock_days ?? 2);
                                            $lockOptions = [
                                                0 => 'Same Day Only (0 days)',
                                                1 => 'Up to 1 Day Back',
                                                2 => 'Up to 2 Days Back (Recommended)',
                                                7 => 'Up to 7 Days Back',
                                                30 => 'Up to 30 Days Back',
                                                -1 => 'No Past-Date Lock (Unlimited)',
                                            ];
                                        @endphp
                                        @if(! array_key_exists($lockDays, $lockOptions))
                                            <option value="{{ $lockDays }}" selected>Custom ({{ $lockDays }} days)</option>
                                        @endif
                                        @foreach($lockOptions as $val => $label)
                                            <option value="{{ $val }}" {{ $lockDays === $val ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Prevents non-admin staff from backdating or altering historical attendance records. School Admins can always override.</div>
                                    @error('attendance_lock_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        {{-- TAB: Plan & Modules (Read-Only) --}}
                        <div class="tab-pane fade" id="tab-plan">
                            @php
                                $currentPlan = $settings->plan;
                                $planModules = $currentPlan ? $currentPlan->normalizedIncludedModules() : [];
                                $enabledCount = count(array_filter($resolvedModules));
                                $totalModules = count($resolvedModules);
                                $upgradePlans = $availablePlans->filter(function ($p) use ($currentPlan): bool {
                                    return ! $currentPlan || $p->display_order > $currentPlan->display_order;
                                });
                            @endphp

                            <div class="p-3 rounded-3 mb-4"
                                 style="background:var(--app-surface-subtle); border:1px solid var(--app-border-subtle);">
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                            <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:.05em;">Current ERP Plan</span>
                                            @if($currentPlan)
                                                <span class="badge bg-label-{{ $currentPlan->badge_color ?: 'primary' }} rounded-pill">
                                                    {{ $currentPlan->name }}
                                                </span>
                                                @if($currentPlan->badge_label)
                                                    <span class="badge bg-label-secondary rounded-pill">{{ $currentPlan->badge_label }}</span>
                                                @endif
                                            @else
                                                <span class="badge bg-label-secondary rounded-pill">Custom Plan</span>
                                            @endif
                                        </div>
                                        <p class="small text-muted mb-0">
                                            {{ $currentPlan?->description ?: 'Custom module configuration managed by the platform administrator.' }}
                                        </p>
                                    </div>
                                    <div class="text-sm-end flex-shrink-0">
                                        <div class="fw-bold text-primary">₹{{ number_format((int) ($settings->per_student_rate ?? 0)) }}<small class="text-muted fw-normal">/student/mo</small></div>
                                        <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $settings->billing_cycle ?? 'monthly')) }} · {{ $enabledCount }}/{{ $totalModules }} modules</div>
                                    </div>
                                </div>
                            </div>

                            <h6 class="fw-bold mb-2">Module Access Summary</h6>
                            <div class="row g-2 mb-4">
                                @foreach(\App\Support\ModuleRegistry::all() as $modKey => $modMeta)
                                    @php
                                        $isEnabled = $resolvedModules[$modKey] ?? false;
                                        $isAddon = in_array($modKey, $addonModules ?? [], true);
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded-3"
                                             style="border:1px solid var(--app-border-subtle); background:{{ $isEnabled ? 'var(--app-surface-bg)' : 'var(--app-surface-subtle)' }}; opacity:{{ $isEnabled ? '1' : '0.78' }};">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <i class="ti {{ $modMeta['icon'] }} text-{{ $isEnabled ? ($modMeta['color'] ?? 'primary') : 'secondary' }}"></i>
                                                <span class="small fw-semibold text-truncate">{{ $modMeta['label'] }}</span>
                                            </div>
                                            <div class="flex-shrink-0 ms-2">
                                                @if($isAddon)
                                                    <span class="badge bg-label-warning" style="font-size:.65rem;">Add-on</span>
                                                @elseif($isEnabled)
                                                    <span class="badge bg-label-success" style="font-size:.65rem;">Active</span>
                                                @else
                                                    <span class="badge bg-label-secondary" style="font-size:.65rem;">Upgrade</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if($upgradePlans->isNotEmpty())
                                <div class="p-3 rounded-3" style="background:rgba(105,108,255,.06); border:1px dashed rgba(105,108,255,.35);">
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-primary">
                                                <i class="ti tabler-sparkles me-1"></i>Available Upgrade Tiers
                                            </h6>
                                            <p class="small text-muted mb-0">Unlock additional modules or request individual add-ons by contacting support.</p>
                                        </div>
                                        <a href="mailto:{{ $supportEmail }}?subject={{ rawurlencode('Plan Upgrade Request - ' . $settings->school_name) }}"
                                           class="btn btn-sm btn-primary rounded-pill flex-shrink-0">
                                            Contact Support
                                        </a>
                                    </div>
                                    <div class="row g-2">
                                        @foreach($upgradePlans as $upPlan)
                                            <div class="col-md-6">
                                                <div class="p-2 rounded-3 bg-body border h-100">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <span class="fw-bold small">{{ $upPlan->name }}</span>
                                                        <span class="badge bg-label-{{ $upPlan->badge_color ?: 'primary' }}" style="font-size:.65rem;">
                                                            {{ $upPlan->includedModuleCount() }} modules
                                                        </span>
                                                    </div>
                                                    <div class="text-muted" style="font-size:.73rem;">{{ $upPlan->description }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                    </div>

                    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="text-muted small">
                            Last updated: {{ $settings->updated_at?->diffForHumans() ?? 'Never' }}
                        </span>
                        <button type="submit" class="btn btn-primary">
                            <i class="icon-base ti tabler-device-floppy me-1"></i>
                            Save Settings
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
// Live image preview for logo / favicon
window.previewImage = function(input, previewId, livePreviewId) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById(previewId);
        if (preview) preview.src = e.target.result;
        if (livePreviewId) {
            const live = document.getElementById(livePreviewId);
            if (live) live.src = e.target.result;
        }
    };
    reader.readAsDataURL(input.files[0]);
};

// Sync color picker with hex input
document.querySelector('[name="primary_color"]')?.addEventListener('input', function() {
    document.getElementById('colorHex').value = this.value;
});

// Open tab directly when navigated via URL hash (e.g. #tab-plan)
if (window.location.hash) {
    const targetTab = document.querySelector(`.school-settings-tabs a[href="${window.location.hash}"]`);
    if (targetTab && window.bootstrap?.Tab) {
        new window.bootstrap.Tab(targetTab).show();
    }
}
</script>
@endpush

@endsection