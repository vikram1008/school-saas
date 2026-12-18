<div class="row g-3">
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}route_code">Route Code <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}route_code" name="route_code" class="form-control" value="{{ $routeCodeDefault }}" required placeholder="RT-01">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name">Route Name <span class="text-danger">*</span></label>
        <input type="text" id="{{ $prefix }}name" name="name" class="form-control" required placeholder="South City Express">
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}name_hi">Route Name (Hindi)</label>
        <input type="text" id="{{ $prefix }}name_hi" name="name_hi" class="form-control">
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}vehicle_id">Assigned Vehicle</label>
        <select id="{{ $prefix }}vehicle_id" name="vehicle_id" class="form-select">
            <option value="">Unassigned</option>
            @foreach($vehicles as $v)
                <option value="{{ $v->id }}">{{ $v->vehicle_code }} — {{ $v->registration_number }} ({{ $v->seating_capacity }} seats)</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}driver_id">Primary Driver</label>
        <select id="{{ $prefix }}driver_id" name="driver_id" class="form-select">
            <option value="">Unassigned</option>
            @foreach($drivers as $d)
                <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->phone }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}attendant_id">Conductor / Attendant</label>
        <select id="{{ $prefix }}attendant_id" name="attendant_id" class="form-select">
            <option value="">Unassigned</option>
            @foreach($attendants as $a)
                <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->phone }})</option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}start_point">Origin / Start Point</label>
        <input type="text" id="{{ $prefix }}start_point" name="start_point" class="form-control" placeholder="Mansarovar Sector 5">
    </div>
    <div class="col-sm-6">
        <label class="form-label small fw-semibold" for="{{ $prefix }}end_point">Destination / Campus</label>
        <input type="text" id="{{ $prefix }}end_point" name="end_point" class="form-control" value="School Campus">
    </div>

    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}morning_start_time">Morning Start</label>
        <input type="text" id="{{ $prefix }}morning_start_time" name="morning_start_time" class="form-control js-time-picker" placeholder="07:00">
    </div>
    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}afternoon_departure_time">Afternoon Dep.</label>
        <input type="text" id="{{ $prefix }}afternoon_departure_time" name="afternoon_departure_time" class="form-control js-time-picker" placeholder="14:15">
    </div>
    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}distance_km">Distance (km)</label>
        <input type="number" step="0.1" min="0" id="{{ $prefix }}distance_km" name="distance_km" class="form-control" placeholder="18.5">
    </div>
    <div class="col-sm-3">
        <label class="form-label small fw-semibold" for="{{ $prefix }}default_monthly_fee">Default Monthly Fare <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" id="{{ $prefix }}default_monthly_fee" name="default_monthly_fee" class="form-control" value="1200" required>
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold" for="{{ $prefix }}status">Status <span class="text-danger">*</span></label>
        <select id="{{ $prefix }}status" name="status" class="form-select" required>
            @foreach($statusMeta as $key => $meta)
                <option value="{{ $key }}">{{ $meta['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-8">
        <label class="form-label small fw-semibold" for="{{ $prefix }}description">Notes / Route Description</label>
        <input type="text" id="{{ $prefix }}description" name="description" class="form-control">
    </div>
</div>
