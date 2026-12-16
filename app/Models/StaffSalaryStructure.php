<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffSalaryStructure extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'staff_salary_structures';

    protected $fillable = [
        'staff_profile_id',
        'effective_from',
        'effective_to',
        'gross_salary',
        'total_deductions',
        'net_salary',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'gross_salary' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StaffSalaryStructureItem::class, 'staff_salary_structure_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeEffectiveForPeriod(Builder $query, string $periodStart, string $periodEnd): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $periodEnd)
            ->where(function (Builder $sub) use ($periodStart): void {
                $sub->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $periodStart);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }
}
