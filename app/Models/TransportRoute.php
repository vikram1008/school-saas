<?php

namespace App\Models;

use App\Support\LocaleManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportRoute extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_SUSPENDED = 'suspended';

    protected $connection = 'tenant';

    protected $table = 'transport_routes';

    protected $fillable = [
        'route_code',
        'name',
        'name_hi',
        'vehicle_id',
        'driver_id',
        'attendant_id',
        'start_point',
        'end_point',
        'morning_start_time',
        'afternoon_departure_time',
        'distance_km',
        'default_monthly_fee',
        'status',
        'description',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'default_monthly_fee' => 'decimal:2',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TransportVehicle::class, 'vehicle_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportStaff::class, 'driver_id');
    }

    public function attendant(): BelongsTo
    {
        return $this->belongsTo(TransportStaff::class, 'attendant_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TransportStop::class, 'transport_route_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeStops(): HasMany
    {
        return $this->hasMany(TransportStop::class, 'transport_route_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class, 'transport_route_id');
    }

    public function activeAllocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class, 'transport_route_id')
            ->where('status', TransportAllocation::STATUS_ACTIVE);
    }

    public function displayName(): string
    {
        return LocaleManager::localizedValue($this, 'name', (string) $this->name);
    }

    public function occupiedSeatsCount(?int $academicYearId = null): int
    {
        $query = $this->activeAllocations();

        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        return $query->count();
    }

    public function remainingSeats(?int $academicYearId = null): ?int
    {
        if (! $this->vehicle || $this->vehicle->seating_capacity <= 0) {
            return null;
        }

        return max(0, $this->vehicle->seating_capacity - $this->occupiedSeatsCount($academicYearId));
    }

    public function occupancyPercentage(?int $academicYearId = null): float
    {
        $capacity = $this->vehicle?->seating_capacity ?? 0;
        if ($capacity <= 0) {
            return 0.0;
        }

        return round(min(100.0, ($this->occupiedSeatsCount($academicYearId) / $capacity) * 100), 1);
    }

    /**
     * @return array<string, array{label: string, color: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_ACTIVE => ['label' => 'Active', 'color' => 'success'],
            self::STATUS_INACTIVE => ['label' => 'Inactive', 'color' => 'secondary'],
            self::STATUS_SUSPENDED => ['label' => 'Suspended', 'color' => 'warning'],
        ];
    }

    public static function nextRouteCode(): string
    {
        $count = static::withTrashed()->count() + 1;

        do {
            $code = 'RT-'.str_pad((string) $count, 2, '0', STR_PAD_LEFT);
            $count++;
        } while (static::withTrashed()->where('route_code', $code)->exists());

        return $code;
    }
}
