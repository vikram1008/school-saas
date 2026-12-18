<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportAllocation extends Model
{
    use SoftDeletes;

    public const PASSENGER_STUDENT = 'student';

    public const PASSENGER_STAFF = 'staff';

    public const TRIP_BOTH = 'both';

    public const TRIP_PICKUP_ONLY = 'pickup_only';

    public const TRIP_DROP_ONLY = 'drop_only';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_CANCELLED = 'cancelled';

    protected $connection = 'tenant';

    protected $table = 'transport_allocations';

    protected $fillable = [
        'academic_year_id',
        'passenger_type',
        'student_profile_id',
        'staff_profile_id',
        'transport_route_id',
        'pickup_stop_id',
        'drop_stop_id',
        'trip_type',
        'seat_number',
        'pass_number',
        'effective_from',
        'effective_to',
        'monthly_fee',
        'sync_fee_head',
        'status',
        'notes',
        'assigned_by',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'monthly_fee' => 'decimal:2',
        'sync_fee_head' => 'boolean',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    public function pickupStop(): BelongsTo
    {
        return $this->belongsTo(TransportStop::class, 'pickup_stop_id');
    }

    public function dropStop(): BelongsTo
    {
        return $this->belongsTo(TransportStop::class, 'drop_stop_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'assigned_by');
    }

    public function passengerName(): string
    {
        if ($this->passenger_type === self::PASSENGER_STAFF) {
            return $this->staff?->full_name ?? 'Staff Member';
        }

        return $this->student?->full_name ?? 'Student';
    }

    public function passengerCode(): string
    {
        if ($this->passenger_type === self::PASSENGER_STAFF) {
            return (string) ($this->staff?->employee_code ?? '—');
        }

        return (string) ($this->student?->admission_number ?? '—');
    }

    public function passengerContext(): string
    {
        if ($this->passenger_type === self::PASSENGER_STAFF) {
            return $this->staff?->designation ?: 'Staff';
        }

        return $this->student?->class_section ?: '—';
    }

    /**
     * @return array<string, string>
     */
    public static function tripTypeLabels(): array
    {
        return [
            self::TRIP_BOTH => 'Both Ways (Pickup & Drop)',
            self::TRIP_PICKUP_ONLY => 'Morning Pickup Only',
            self::TRIP_DROP_ONLY => 'Afternoon Drop Only',
        ];
    }

    /**
     * @return array<string, array{label: string, color: string}>
     */
    public static function statusMeta(): array
    {
        return [
            self::STATUS_ACTIVE => ['label' => 'Active', 'color' => 'success'],
            self::STATUS_SUSPENDED => ['label' => 'Suspended', 'color' => 'warning'],
            self::STATUS_CANCELLED => ['label' => 'Cancelled', 'color' => 'secondary'],
        ];
    }

    public static function nextPassNumber(): string
    {
        $year = now()->format('y');
        $seq = static::withTrashed()->count() + 1;

        do {
            $pass = 'TRP-'.$year.'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::withTrashed()->where('pass_number', $pass)->exists());

        return $pass;
    }
}
