<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDateUnlock extends Model
{
    protected $connection = 'tenant';

    protected $table = 'attendance_date_unlocks';

    protected $fillable = [
        'date',
        'class_id',
        'section_id',
        'reason',
        'unlocked_by',
        'expires_at',
        'revoked_at',
    ];

    protected $casts = [
        'date' => 'date',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function setDateAttribute(mixed $value): void
    {
        $this->attributes['date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : substr((string) $value, 0, 10);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function unlockedBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'unlocked_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }
}
