<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItemLine extends Model
{
    use HasLocalizedAttributes;

    protected $connection = 'tenant';

    protected $table = 'payroll_item_lines';

    protected $fillable = [
        'payroll_item_id',
        'salary_component_id',
        'name',
        'name_hi',
        'type',
        'amount',
        'is_system_lop',
        'is_adjustment',
        'sort_order',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_system_lop' => 'boolean',
        'is_adjustment' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }
}
