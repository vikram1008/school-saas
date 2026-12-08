<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeCollectionItem extends Model
{
    protected $connection = 'tenant';

    protected $table = 'fee_collection_items';

    protected $fillable = [
        'fee_collection_id',
        'fee_demand_id',
        'fee_head_id',
        'item_name',
        'item_name_hi',
        'period_label',
        'amount_paid',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(FeeCollection::class, 'fee_collection_id');
    }

    public function demand(): BelongsTo
    {
        return $this->belongsTo(FeeDemand::class, 'fee_demand_id');
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class, 'fee_head_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->item_name
            ?: $this->demand?->feeHead?->name
            ?: $this->feeHead?->name
            ?: 'Fee Payment';
    }

    public function getDisplayNameHiAttribute(): ?string
    {
        return $this->item_name_hi
            ?: $this->demand?->feeHead?->name_hi
            ?: $this->feeHead?->name_hi;
    }

    public function getDisplayPeriodAttribute(): ?string
    {
        return $this->period_label ?: $this->demand?->period_label;
    }

    /**
     * Sum of direct (non-demand) fee items collected for a student, optionally scoped to an academic year.
     */
    public static function directPaidForStudent(int $studentProfileId, ?AcademicYear $academicYear = null): float
    {
        return (float) static::whereNull('fee_demand_id')
            ->whereHas('collection', function ($q) use ($studentProfileId, $academicYear): void {
                $q->where('student_profile_id', $studentProfileId);
                if ($academicYear?->start_date && $academicYear?->end_date) {
                    $q->whereBetween('collection_date', [
                        $academicYear->start_date->toDateString(),
                        $academicYear->end_date->toDateString(),
                    ]);
                }
            })
            ->sum('amount_paid');
    }
}
