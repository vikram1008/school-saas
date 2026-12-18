<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportVehicle extends Model
{
    use SoftDeletes;

    public const TYPE_BUS = 'bus';

    public const TYPE_MINI_BUS = 'mini_bus';

    public const TYPE_VAN = 'van';

    public const TYPE_CAB = 'cab';

    public const TYPE_AUTO = 'auto';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_RETIRED = 'retired';

    protected $connection = 'tenant';

    protected $table = 'transport_vehicles';

    protected $fillable = [
        'vehicle_code',
        'registration_number',
        'name',
        'vehicle_type',
        'make_model',
        'seating_capacity',
        'fuel_type',
        'current_odometer',
        'gps_device_id',
        'gps_tracking_url',
        'insurance_provider',
        'insurance_policy_number',
        'insurance_expiry_date',
        'fitness_expiry_date',
        'pollution_expiry_date',
        'permit_expiry_date',
        'road_tax_expiry_date',
        'has_cctv',
        'has_first_aid',
        'has_fire_extinguisher',
        'has_speed_governor',
        'status',
        'notes',
    ];

    protected $casts = [
        'seating_capacity' => 'integer',
        'current_odometer' => 'integer',
        'insurance_expiry_date' => 'date',
        'fitness_expiry_date' => 'date',
        'pollution_expiry_date' => 'date',
        'permit_expiry_date' => 'date',
        'road_tax_expiry_date' => 'date',
        'has_cctv' => 'boolean',
        'has_first_aid' => 'boolean',
        'has_fire_extinguisher' => 'boolean',
        'has_speed_governor' => 'boolean',
    ];

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'vehicle_id');
    }

    public function activeRoutes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'vehicle_id')
            ->where('status', TransportRoute::STATUS_ACTIVE);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(TransportFuelLog::class, 'transport_vehicle_id')
            ->orderByDesc('log_date')
            ->orderByDesc('id');
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(TransportMaintenanceLog::class, 'transport_vehicle_id')
            ->orderByDesc('service_date')
            ->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_BUS => 'School Bus',
            self::TYPE_MINI_BUS => 'Mini Bus',
            self::TYPE_VAN => 'Van / Traveller',
            self::TYPE_CAB => 'Cab / Car',
            self::TYPE_AUTO => 'Auto / E-Rickshaw',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fuelTypeLabels(): array
    {
        return [
            'diesel' => 'Diesel',
            'petrol' => 'Petrol',
            'cng' => 'CNG',
            'electric' => 'Electric',
            'hybrid' => 'Hybrid',
        ];
    }

    /**
     * @return array<string, array{label: string, color: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_ACTIVE => ['label' => 'Active', 'color' => 'success'],
            self::STATUS_MAINTENANCE => ['label' => 'In Maintenance', 'color' => 'warning'],
            self::STATUS_INACTIVE => ['label' => 'Inactive', 'color' => 'secondary'],
            self::STATUS_RETIRED => ['label' => 'Retired', 'color' => 'danger'],
        ];
    }

    /**
     * Evaluate compliance document expiries for this vehicle.
     *
     * @return list<array{document: string, field: string, date: Carbon, state: string, days_remaining: int}>
     */
    public function complianceIssues(int $withinDays = 30): array
    {
        $fields = [
            'insurance_expiry_date' => 'Insurance',
            'fitness_expiry_date' => 'Fitness Certificate',
            'pollution_expiry_date' => 'Pollution (PUC)',
            'permit_expiry_date' => 'Route Permit',
            'road_tax_expiry_date' => 'Road Tax',
        ];

        $today = today();
        $cutoff = $today->copy()->addDays($withinDays);
        $issues = [];

        foreach ($fields as $field => $label) {
            $date = $this->{$field};
            if (! $date instanceof Carbon) {
                continue;
            }

            if ($date->lt($today)) {
                $issues[] = [
                    'document' => $label,
                    'field' => $field,
                    'date' => $date,
                    'state' => 'expired',
                    'days_remaining' => (int) $today->diffInDays($date, false),
                ];
            } elseif ($date->lte($cutoff)) {
                $issues[] = [
                    'document' => $label,
                    'field' => $field,
                    'date' => $date,
                    'state' => 'expiring',
                    'days_remaining' => (int) $today->diffInDays($date, false),
                ];
            }
        }

        return $issues;
    }

    public static function nextVehicleCode(): string
    {
        $count = static::withTrashed()->count() + 1;

        do {
            $code = 'BUS-'.str_pad((string) $count, 2, '0', STR_PAD_LEFT);
            $count++;
        } while (static::withTrashed()->where('vehicle_code', $code)->exists());

        return $code;
    }
}
