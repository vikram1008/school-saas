<?php

namespace App\Models;

use App\Support\LocaleManager;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportStaff extends Model
{
    use SoftDeletes;

    public const ROLE_DRIVER = 'driver';

    public const ROLE_ATTENDANT = 'attendant';

    public const ROLE_SUPERVISOR = 'supervisor';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ON_LEAVE = 'on_leave';

    public const STATUS_INACTIVE = 'inactive';

    protected $connection = 'tenant';

    protected $table = 'transport_staff';

    protected $fillable = [
        'staff_profile_id',
        'role',
        'employee_code',
        'name',
        'name_hi',
        'phone',
        'emergency_phone',
        'address',
        'license_number',
        'license_type',
        'license_expiry_date',
        'badge_number',
        'police_verified',
        'police_verification_date',
        'joining_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'license_expiry_date' => 'date',
        'police_verification_date' => 'date',
        'joining_date' => 'date',
        'police_verified' => 'boolean',
    ];

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function driverRoutes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'driver_id');
    }

    public function attendantRoutes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'attendant_id');
    }

    public function displayName(): string
    {
        return LocaleManager::localizedValue($this, 'name', (string) $this->name);
    }

    public function isLicenseExpired(): bool
    {
        return $this->license_expiry_date instanceof Carbon
            && $this->license_expiry_date->lt(today());
    }

    public function isLicenseExpiring(int $withinDays = 30): bool
    {
        if (! $this->license_expiry_date instanceof Carbon) {
            return false;
        }

        $today = today();

        return $this->license_expiry_date->gte($today)
            && $this->license_expiry_date->lte($today->copy()->addDays($withinDays));
    }

    /**
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_DRIVER => 'Driver',
            self::ROLE_ATTENDANT => 'Conductor / Attendant',
            self::ROLE_SUPERVISOR => 'Transport Supervisor',
        ];
    }

    /**
     * @return array<string, array{label: string, color: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_ACTIVE => ['label' => 'Active', 'color' => 'success'],
            self::STATUS_ON_LEAVE => ['label' => 'On Leave', 'color' => 'warning'],
            self::STATUS_INACTIVE => ['label' => 'Inactive', 'color' => 'secondary'],
        ];
    }
}
