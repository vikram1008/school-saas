<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportFuelLog extends Model
{
    protected $connection = 'tenant';

    protected $table = 'transport_fuel_logs';

    protected $fillable = [
        'transport_vehicle_id',
        'log_date',
        'fuel_type',
        'quantity_liters',
        'rate_per_liter',
        'total_cost',
        'odometer_km',
        'distance_covered_km',
        'fuel_station',
        'receipt_number',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'log_date' => 'date',
        'quantity_liters' => 'decimal:2',
        'rate_per_liter' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'odometer_km' => 'integer',
        'distance_covered_km' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TransportVehicle::class, 'transport_vehicle_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'recorded_by');
    }

    public function mileageKmPerLiter(): ?float
    {
        if (! $this->distance_covered_km || (float) $this->quantity_liters <= 0) {
            return null;
        }

        return round($this->distance_covered_km / (float) $this->quantity_liters, 2);
    }
}
