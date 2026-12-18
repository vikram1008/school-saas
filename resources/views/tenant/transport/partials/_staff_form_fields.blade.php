<div class="row g-3">
    <div class="col-12">
        <label class="form-label small fw-semibold" for="{{ $prefix }}staff_profile_id">Link Existing School Staff (Optional)</label>
        <select id="{{ $prefix }}staff_profile_id" name="staff_profile_id" class="form-select js-staff-profile-link" data-prefix="{{ $prefix }}">
            <option value="">Standalone / External Transport Crew</option>
            @foreach($schoolStaff as $st)
                <option value="{{ $st->id }}"
                        data-name="{{ $st->full_name }}"
                        data-name-hi="{{ $st->full_name_hi }}"
                        data-phone="{{ $st->phone }}"
                        data-code="{{ $st->employee_code }}"
                        data-license="{{ $st->id_proof_type === 'driving_license' ? $st->id_proof_number : '' }}">
                    {{ $st->full_name }} ({{ $st->employee_code }} · {{ $st->designation ?? 'Staff' }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}role">Role <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}role" name="role" class="form-select" required>
            @foreach($roleLabels as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}employee_code">Employee / Badge Code</label>
        <input type="text" id="{{ $prefix }}employee_code" name="employee_code" class="form-control" placeholder="DRV-01">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}status">Status <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}status" name="status" class="form-select" required>
            @foreach($statusMeta as $key => $meta)
                <option value="{{ $key }}">{{ $meta['label'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name">Full Name <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}name" name="name" class="form-control" required>
    </div>
    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name_hi">Name (Hindi)</label>
        <input type="text" id="{{ $prefix }}name_hi" name="name_hi" class="form-control">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}phone">Mobile Number <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}phone" name="phone" class="form-control" required>
    </div>
    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}emergency_phone">Emergency Contact</label>
        <input type="text" id="{{ $prefix }}emergency_phone" name="emergency_phone" class="form-control">
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}license_number">Driving License No.</label>
        <input type="text" id="{{ $prefix }}license_number" name="license_number" class="form-control">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}license_type">License Class</label>
        <input type="text" id="{{ $prefix }}license_type" name="license_type" class="form-control" placeholder="HMV / PSV / LMV-TR">
    </div>
    <div class="col-sm-4">
        <x-date-picker name="license_expiry_date" id="{{ $prefix }}license_expiry_date" label="License Expiry" placeholder="Select date" />
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}badge_number">RTO Badge No.</label>
        <input type="text" id="{{ $prefix }}badge_number" name="badge_number" class="form-control">
    </div>
    <div class="col-sm-4">
        <x-date-picker name="joining_date" id="{{ $prefix }}joining_date" label="Joining Date" placeholder="Select date" />
    </div>
    <div class="col-sm-4">
        <x-date-picker name="police_verification_date" id="{{ $prefix }}police_verification_date" label="Police Verification Date" placeholder="Select date" />
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="{{ $prefix }}police_verified" name="police_verified" value="1">
            <label class="form-check-label small fw-semibold" for="{{ $prefix }}police_verified">Police Verification Completed</label>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label small fw-semibold" for="{{ $prefix }}address">Address / Notes</label>
        <input type="text" id="{{ $prefix }}address" name="address" class="form-control">
    </div>
</div>
