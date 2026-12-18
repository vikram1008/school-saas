<div class="row g-3">
    <div class="col-sm-8">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name">Stop Name <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}name" name="name" class="form-control" required placeholder="e.g. Raja Park Circle">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}sort_order">Order # <span class="text-danger">*</span></label>
        <input type="number" id="{{ $prefix }}sort_order" name="sort_order" class="form-control" value="{{ $defaultOrder }}" min="1" required>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name_hi">Stop Name (Hindi)</label>
        <input type="text" id="{{ $prefix }}name_hi" name="name_hi" class="form-control">
    </div>
    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}landmark">Landmark</label>
        <input type="text" id="{{ $prefix }}landmark" name="landmark" class="form-control" placeholder="Near HDFC Bank">
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}pickup_time">Pickup Time</label>
        <input type="text" id="{{ $prefix }}pickup_time" name="pickup_time" class="form-control js-time-picker" placeholder="07:20">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}drop_time">Drop Time</label>
        <input type="text" id="{{ $prefix }}drop_time" name="drop_time" class="form-control js-time-picker" placeholder="14:40">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}distance_km">Distance (km)</label>
        <input type="number" step="0.1" min="0" id="{{ $prefix }}distance_km" name="distance_km" class="form-control">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}monthly_fee">Monthly Fare <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" id="{{ $prefix }}monthly_fee" name="monthly_fee" class="form-control" value="{{ $defaultFee }}" required>
    </div>
    <div class="col-sm-6 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="checkbox" class="form-check-input" id="{{ $prefix }}is_active" name="is_active" value="1" checked>
            <label class="form-check-label small fw-semibold" for="{{ $prefix }}is_active">Active Stop</label>
        </div>
    </div>
</div>
