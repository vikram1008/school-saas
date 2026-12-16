<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSalaryStructureItem extends Model
{
    protected $connection = 'tenant';

    protected $table = 'staff_salary_structure_items';

    protected $fillable = [
        'staff_salary_structure_id',
        'salary_component_id',
        'calculation_type',
        'rate_or_amount',
        'monthly_amount',
    ];

    protected $casts = [
        'rate_or_amount' => 'decimal:2',
        'monthly_amount' => 'decimal:2',
    ];

    public function structure(): BelongsTo
    {
        return $this->belongsTo(StaffSalaryStructure::class, 'staff_salary_structure_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }
}
