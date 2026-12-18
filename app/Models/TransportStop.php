<?php

namespace App\Models;

use App\Support\LocaleManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportStop extends Model
{
    protected $connection = 'tenant';

    protected $table = 'transport_stops';

    protected $fillable = [
        'transport_route_id',
        'name',
        'name_hi',
        'landmark',
        'sort_order',
        'pickup_time',
        'drop_time',
        'distance_km',
        'monthly_fee',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'distance_km' => 'decimal:2',
        'monthly_fee' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    public function pickupAllocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class, 'pickup_stop_id');
    }

    public function dropAllocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class, 'drop_stop_id');
    }

    public function displayName(): string
    {
        return LocaleManager::localizedValue($this, 'name', (string) $this->name);
    }

    public function effectiveFee(): float
    {
        if ((float) $this->monthly_fee > 0) {
            return (float) $this->monthly_fee;
        }

        return (float) ($this->route?->default_monthly_fee ?? 0);
    }
}
