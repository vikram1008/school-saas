<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalaryComponent extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const TYPE_EARNING = 'earning';

    public const TYPE_DEDUCTION = 'deduction';

    public const CALC_FIXED = 'fixed';

    public const CALC_PERCENT_BASIC = 'percentage_of_basic';

    public const CALC_PERCENT_GROSS = 'percentage_of_gross';

    protected $connection = 'tenant';

    protected $table = 'salary_components';

    protected $fillable = [
        'name',
        'name_hi',
        'code',
        'type',
        'calculation_type',
        'default_value',
        'is_taxable',
        'is_statutory',
        'is_system',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_value' => 'decimal:2',
        'is_taxable' => 'boolean',
        'is_statutory' => 'boolean',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function structureItems(): HasMany
    {
        return $this->hasMany(StaffSalaryStructureItem::class, 'salary_component_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isBasic(): bool
    {
        return strtoupper((string) $this->code) === 'BASIC';
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_EARNING => __('payroll.types.earning'),
            self::TYPE_DEDUCTION => __('payroll.types.deduction'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function calculationTypeLabels(): array
    {
        return [
            self::CALC_FIXED => __('payroll.calc_types.fixed'),
            self::CALC_PERCENT_BASIC => __('payroll.calc_types.percentage_of_basic'),
            self::CALC_PERCENT_GROSS => __('payroll.calc_types.percentage_of_gross'),
        ];
    }
}
