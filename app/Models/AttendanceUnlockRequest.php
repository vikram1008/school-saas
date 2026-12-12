<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceUnlockRequest extends Model
{
    protected $connection = 'tenant';

    protected $table = 'attendance_unlock_requests';

    protected $fillable = [
        'tenant_user_id',
        'date',
        'class_id',
        'section_id',
        'attendance_type',
        'period_id',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_remarks',
        'expires_at',
    ];

    protected $casts = [
        'date' => 'date',
        'reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function setDateAttribute(mixed $value): void
    {
        $this->attributes['date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : substr((string) $value, 0, 10);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'tenant_user_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AttendancePeriod::class, 'period_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'reviewed_by');
    }

    public function scopeActiveApproved(Builder $query): Builder
    {
        return $query
            ->where('status', 'approved')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function isActiveApproved(): bool
    {
        if ($this->status !== 'approved') {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
