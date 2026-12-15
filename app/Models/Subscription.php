<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    public function getConnectionName()
    {
        return config('tenancy.database.central_connection', config('database.default'));
    }

    protected $table = 'subscriptions';

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'plan_name_snapshot',
        'billing_cycle',
        'period_start',
        'period_end',
        'due_date',
        'student_count_snapshot',
        'per_student_rate',
        'amount_due',
        'status',
        'amount_paid',
        'paid_at',
        'payment_reference',
        'days_overdue',
        'notes',
    ];

    protected $casts = [
        'plan_id' => 'integer',
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'amount_due' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    // Relationships
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * Resolve the display name of the plan active during this billing cycle.
     */
    public function resolvedPlanName(): ?string
    {
        return $this->plan_name_snapshot ?: $this->plan?->name;
    }

    // Helpers
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['grace_warning', 'grace_readonly', 'suspended']);
    }

    public function daysUntilDue(): int
    {
        return now()->diffInDays($this->due_date, false);
    }
}
