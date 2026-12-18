<div class="row g-3">
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}vehicle_code">Vehicle Code <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}vehicle_code" name="vehicle_code" class="form-control" value="{{ $vehicleCodeDefault }}" required placeholder="e.g. BUS-01">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}registration_number">Registration No. <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}registration_number" name="registration_number" class="form-control" required placeholder="e.g. RJ14-PB-4521">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}status">Status <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}status" name="status" class="form-select" required>
            @foreach($statusMeta as $key => $meta)
                <option value="{{ $key }}">{{ $meta['label'] }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}vehicle_type">Vehicle Type <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}vehicle_type" name="vehicle_type" class="form-select" required>
            @foreach($vehicleTypes as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}fuel_type">Fuel Type <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}fuel_type" name="fuel_type" class="form-select" required>
            @foreach($fuelTypes as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}seating_capacity">Seating Capacity <span class="text-danger">*</span></label>
        <input type="number" id="{{ $prefix }}seating_capacity" name="seating_capacity" class="form-control" value="40" min="1" max="120" required>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name">Display Name / Label</label>
        <input type="text" id="{{ $prefix }}name" name="name" class="form-control" placeholder="e.g. Yellow Starliner 42S">
    </div>
    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}make_model">Make / Model</label>
        <input type="text" id="{{ $prefix }}make_model" name="make_model" class="form-control" placeholder="Tata Starbus">
    </div>
    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}current_odometer">Odometer (km)</label>
        <input type="number" id="{{ $prefix }}current_odometer" name="current_odometer" class="form-control" value="0" min="0">
    </div>

    <div class="col-12"><hr class="my-1"><h6 class="small text-uppercase fw-bold text-muted mb-0">Compliance &amp; Expiry Dates</h6></div>

    <div class="col-sm-6 col-md-4">
        <x-date-picker name="insurance_expiry_date" id="{{ $prefix }}insurance_expiry_date" label="Insurance Expiry" placeholder="Select date" />
    </div>
    <div class="col-sm-6 col-md-4">
        <x-date-picker name="fitness_expiry_date" id="{{ $prefix }}fitness_expiry_date" label="Fitness Cert. Expiry" placeholder="Select date" />
    </div>
    <div class="col-sm-6 col-md-4">
        <x-date-picker name="pollution_expiry_date" id="{{ $prefix }}pollution_expiry_date" label="PUC / Pollution Expiry" placeholder="Select date" />
    </div>
    <div class="col-sm-6 col-md-4">
        <x-date-picker name="permit_expiry_date" id="{{ $prefix }}permit_expiry_date" label="Permit Expiry" placeholder="Select date" />
    </div>
    <div class="col-sm-6 col-md-4">
        <x-date-picker name="road_tax_expiry_date" id="{{ $prefix }}road_tax_expiry_date" label="Road Tax Expiry" placeholder="Select date" />
    </div>
    <div class="col-sm-6 col-md-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}gps_device_id">GPS Device ID</label>
        <input type="text" id="{{ $prefix }}gps_device_id" name="gps_device_id" class="form-control" placeholder="IMEI / Device ID">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}insurance_provider">Insurance Provider</label>
        <input type="text" id="{{ $prefix }}insurance_provider" name="insurance_provider" class="form-control">
    </div>
    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}insurance_policy_number">Policy Number</label>
        <input type="text" id="{{ $prefix }}insurance_policy_number" name="insurance_policy_number" class="form-control">
    </div>

    <div class="col-12">
        <div class="d-flex flex-wrap gap-3 pt-1">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="{{ $prefix }}has_cctv" name="has_cctv" value="1">
                <label class="form-check-label small" for="{{ $prefix }}has_cctv">CCTV Installed</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="{{ $prefix }}has_first_aid" name="has_first_aid" value="1" checked>
                <label class="form-check-label small" for="{{ $prefix }}has_first_aid">First Aid Kit</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="{{ $prefix }}has_fire_extinguisher" name="has_fire_extinguisher" value="1" checked>
                <label class="form-check-label small" for="{{ $prefix }}has_fire_extinguisher">Fire Extinguisher</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="{{ $prefix }}has_speed_governor" name="has_speed_governor" value="1">
                <label class="form-check-label small" for="{{ $prefix }}has_speed_governor">Speed Governor</label>
            </div>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label small fw-semibold" for="{{ $prefix }}notes">Notes</label>
        <textarea id="{{ $prefix }}notes" name="notes" rows="2" class="form-control"></textarea>
    </div>
</div>
