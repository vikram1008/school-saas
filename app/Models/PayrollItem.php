<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    protected $connection = 'tenant';

    protected $table = 'payroll_items';

    protected $fillable = [
        'payroll_run_id',
        'staff_profile_id',
        'staff_salary_structure_id',
        'payslip_number',
        'working_days',
        'present_days',
        'late_days',
        'half_days',
        'paid_leave_days',
        'unpaid_leave_days',
        'absent_days',
        'lop_days',
        'payable_days',
        'structure_gross',
        'lop_deduction',
        'bonus_adjustment',
        'deduction_adjustment',
        'adjustment_reason',
        'gross_earnings',
        'structure_deductions',
        'total_deductions',
        'net_payable',
        'payment_status',
        'payment_date',
        'payment_mode',
        'payment_reference',
        'payment_notes',
        'paid_by',
        'paid_at',
        'staff_snapshot',
    ];

    protected $casts = [
        'working_days' => 'decimal:2',
        'present_days' => 'decimal:2',
        'late_days' => 'decimal:2',
        'half_days' => 'decimal:2',
        'paid_leave_days' => 'decimal:2',
        'unpaid_leave_days' => 'decimal:2',
        'absent_days' => 'decimal:2',
        'lop_days' => 'decimal:2',
        'payable_days' => 'decimal:2',
        'structure_gross' => 'decimal:2',
        'lop_deduction' => 'decimal:2',
        'bonus_adjustment' => 'decimal:2',
        'deduction_adjustment' => 'decimal:2',
        'gross_earnings' => 'decimal:2',
        'structure_deductions' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_payable' => 'decimal:2',
        'payment_date' => 'date',
        'paid_at' => 'datetime',
        'staff_snapshot' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function salaryStructure(): BelongsTo
    {
        return $this->belongsTo(StaffSalaryStructure::class, 'staff_salary_structure_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class, 'payroll_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'paid_by');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    /**
     * @return array<string, string>
     */
    public static function paymentModeLabels(): array
    {
        return [
            'bank_transfer' => __('payroll.payment_modes.bank_transfer'),
            'cash' => __('payroll.payment_modes.cash'),
            'upi' => __('payroll.payment_modes.upi'),
            'cheque' => __('payroll.payment_modes.cheque'),
            'dd' => __('payroll.payment_modes.dd'),
            'online' => __('payroll.payment_modes.online'),
        ];
    }

    /**
     * Thread-safe sequential payslip number generator.
     */
    public static function generatePayslipNumber(int $year, int $month): string
    {
        return static::resolveConnection('tenant')->transaction(function () use ($year, $month): string {
            $prefix = sprintf('PAY-%04d%02d-', $year, $month);
            $last = static::where('payslip_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $next = $last
                ? ((int) substr((string) $last->payslip_number, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
