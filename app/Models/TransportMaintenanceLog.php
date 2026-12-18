<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportMaintenanceLog extends Model
{
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_IN_PROGRESS = 'in_progress';

    protected $connection = 'tenant';

    protected $table = 'transport_maintenance_logs';

    protected $fillable = [
        'transport_vehicle_id',
        'service_date',
        'category',
        'title',
        'vendor_name',
        'invoice_number',
        'cost',
        'odometer_km',
        'next_service_date',
        'next_service_odometer',
        'status',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'service_date' => 'date',
        'next_service_date' => 'date',
        'cost' => 'decimal:2',
        'odometer_km' => 'integer',
        'next_service_odometer' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TransportVehicle::class, 'transport_vehicle_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            'routine' => 'Routine Service & Oil',
            'tyre' => 'Tyres & Alignment',
            'engine' => 'Engine & Transmission',
            'brake' => 'Brakes & Suspension',
            'electrical' => 'Electrical & Battery / AC',
            'body' => 'Body, Glass & Paint',
            'compliance' => 'Insurance / Fitness / PUC Renewal',
            'emergency' => 'Breakdown / Emergency Repair',
        ];
    }

    /**
     * @return array<string, array{label: string, color: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_COMPLETED => ['label' => 'Completed', 'color' => 'success'],
            self::STATUS_IN_PROGRESS => ['label' => 'In Progress', 'color' => 'warning'],
            self::STATUS_SCHEDULED => ['label' => 'Scheduled', 'color' => 'info'],
        ];
    }
}
