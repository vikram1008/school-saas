<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\ModuleRegistry;
use Illuminate\Support\Facades\Storage;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * The central Tenant model is the single source of truth for every school's
 * identity, branding, and billing information.
 *
 * Fields are split into two categories:
 *   - SCHOOL IDENTITY  — editable by the school admin via SchoolSettingsController
 *   - BILLING / STATUS — editable by super admin only via SchoolController
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, HasLocalizedAttributes;

    // ── School Identity fields (school admin can edit) ─────────────────────
    public const SCHOOL_EDITABLE_FIELDS = [
        'school_name', 'school_name_hi',
        'logo', 'favicon',
        'email', 'phone', 'phone_alt', 'website',
        'address_line1', 'address_line1_hi',
        'address_line2', 'address_line2_hi',
        'city', 'city_hi',
        'state', 'state_hi',
        'pincode', 'country',
        'board_affiliation', 'school_code',
        'affiliation_number', 'udise_code', 'established_year',
        'primary_color', 'tagline', 'tagline_hi',
        'receipt_footer_note', 'receipt_footer_note_hi',
        'principal_name', 'principal_name_hi',
        'principal_signature',
        'timezone', 'date_format', 'currency_symbol', 'currency_code',
        'attendance_lock_days',
    ];

    // ── Billing / Status / Module Access fields (super admin only) ──────────
    public const BILLING_ONLY_FIELDS = [
        'per_student_rate', 'billing_cycle',
        'subscription_status', 'provisioned_at', 'is_active',
        'enabled_modules',
    ];

    protected $fillable = [
        'id',
        // Identity
        'school_name', 'school_name_hi',
        'logo', 'favicon',
        'email', 'phone', 'phone_alt', 'website',
        'address',        // legacy single-line field (superadmin basic view)
        'address_hi',     // legacy
        'address_line1', 'address_line1_hi',
        'address_line2', 'address_line2_hi',
        'city', 'city_hi',
        'state', 'state_hi',
        'pincode', 'country',
        'board_affiliation', 'school_code',
        'affiliation_number', 'udise_code', 'established_year',
        'primary_color', 'tagline', 'tagline_hi',
        'receipt_footer_note', 'receipt_footer_note_hi',
        'principal_name', 'principal_name_hi',
        'principal_signature',
        'timezone', 'date_format', 'currency_symbol', 'currency_code',
        'attendance_lock_days',
        // Billing / Status / Modules
        'per_student_rate', 'billing_cycle',
        'subscription_status', 'provisioned_at',
        'is_active',
        'enabled_modules',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'per_student_rate' => 'integer',
        'established_year' => 'integer',
        'provisioned_at' => 'date',
        'enabled_modules' => 'array',
        'data' => 'array',
    ];

    /**
     * Declare these as real DB columns (not JSON data fields) for Stancl Tenancy.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            // Identity
            'school_name', 'school_name_hi',
            'logo', 'favicon',
            'email', 'phone', 'phone_alt', 'website',
            'address', 'address_hi',
            'address_line1', 'address_line1_hi',
            'address_line2', 'address_line2_hi',
            'city', 'city_hi',
            'state', 'state_hi',
            'pincode', 'country',
            'board_affiliation', 'school_code',
            'affiliation_number', 'udise_code', 'established_year',
            'primary_color', 'tagline', 'tagline_hi',
            'receipt_footer_note', 'receipt_footer_note_hi',
            'principal_name', 'principal_name_hi',
            'principal_signature',
            // Billing & Modules
            'per_student_rate', 'billing_cycle',
            'subscription_status', 'provisioned_at',
            'is_active',
            'enabled_modules',
            // SuperAdmin provisioning helpers (written once, never stored)
            'admin_name', 'admin_email', 'admin_password',
        ];
    }

    // ── Accessors (previously lived on SchoolSettings) ─────────────────────

    public function hasLogo(): bool
    {
        return (bool) ($this->logo && Storage::disk('public')->exists($this->logo));
    }

    public function getLogoUrlAttribute(): string
    {
        if ($this->hasLogo()) {
            return asset('storage/'.ltrim($this->logo, '/'));
        }

        return asset('assets/img/school-logo-placeholder.png');
    }

    public function getFaviconUrlAttribute(): string
    {
        if ($this->favicon && Storage::disk('public')->exists($this->favicon)) {
            return Storage::url($this->favicon);
        }

        return asset('assets/img/favicon.png');
    }

    public function getPrincipalSignatureUrlAttribute(): ?string
    {
        if ($this->principal_signature && Storage::disk('public')->exists($this->principal_signature)) {
            return Storage::url($this->principal_signature);
        }

        return null;
    }

    public function getTimezoneAttribute(?string $value): string
    {
        return $value ?: config('app.timezone', 'Asia/Kolkata');
    }

    public function getDateFormatAttribute(?string $value): string
    {
        return $value ?: 'd/m/Y';
    }

    public function getCurrencySymbolAttribute(?string $value): string
    {
        return $value ?: '₹';
    }

    public function getCurrencyCodeAttribute(?string $value): string
    {
        return $value ?: 'INR';
    }

    /**
     * Number of past days staff can submit/edit attendance (-1 = unlimited, 0 = today only, default 2).
     */
    public function getAttendanceLockDaysAttribute(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 2;
        }

        return (int) $value;
    }

    /**
     * Full structured address (uses address_line1/2 if set, falls back to legacy `address`).
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_line1 ?: $this->address,
            $this->address_line2,
            $this->city,
            $this->state,
            $this->pincode,
        ]);

        return implode(', ', $parts);
    }

    public function getFullAddressHiAttribute(): string
    {
        $parts = array_filter([
            $this->address_line1_hi ?? ($this->address_line1 ?: $this->address_hi ?? $this->address),
            $this->address_line2_hi ?? $this->address_line2,
            $this->city_hi ?? $this->city,
            $this->state_hi ?? $this->state,
            $this->pincode,
        ]);

        return implode(', ', $parts);
    }

    // ── Billing helpers ────────────────────────────────────────────────────

    /** Calculate monthly bill for this school with a given student count. */
    public function calculateMonthlyBill(int $activeStudentCount): int
    {
        return $activeStudentCount * $this->per_student_rate;
    }

    public function getPrimaryDomainAttribute(): ?string
    {
        return $this->domains->first()?->domain;
    }

    // ── Status helpers ─────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->subscription_status === 'active';
    }

    public function isReadOnly(): bool
    {
        return $this->subscription_status === 'grace_readonly';
    }

    public function isSuspended(): bool
    {
        return $this->subscription_status === 'suspended';
    }

    public function isInGrace(): bool
    {
        return in_array($this->subscription_status, ['grace_warning', 'grace_readonly']);
    }

    // ── Module Access helpers ──────────────────────────────────────────────

    /**
     * Determine whether the given module is enabled for this school.
     */
    public function hasModule(string $module): bool
    {
        return ModuleRegistry::isEnabledFor($this, $module);
    }

    /**
     * Determine whether any of the given modules are enabled for this school.
     */
    public function hasAnyModule(string ...$modules): bool
    {
        return ModuleRegistry::anyEnabledFor($this, ...$modules);
    }

    /**
     * Full map of all configurable modules and their resolved boolean status.
     *
     * @return array<string, bool>
     */
    public function resolvedModules(): array
    {
        return ModuleRegistry::resolve($this->enabled_modules);
    }

    /**
     * List of currently enabled configurable module keys.
     *
     * @return list<string>
     */
    public function enabledModuleKeys(): array
    {
        return array_keys(array_filter($this->resolvedModules()));
    }

    /**
     * List of currently disabled configurable module keys.
     *
     * @return list<string>
     */
    public function disabledModuleKeys(): array
    {
        return array_keys(array_filter($this->resolvedModules(), static fn (bool $enabled): bool => ! $enabled));
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }

    /**
     * All unpaid subscriptions ordered from oldest cycle to newest.
     */
    public function unpaidSubscriptions()
    {
        return $this->hasMany(Subscription::class, 'tenant_id')
            ->whereNotIn('status', ['paid', 'waived'])
            ->orderBy('period_start')
            ->orderBy('id');
    }

    /**
     * The oldest subscription not yet paid/waived.
     * Drives overdue enforcement in CheckSubscriptionStatus and billing banners.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class, 'tenant_id')
            ->whereNotIn('status', ['paid', 'waived'])
            ->orderBy('period_start')
            ->orderBy('id');
    }

    /**
     * The most recent subscription regardless of status.
     * Use this on the dashboard to display the current billing cycle.
     */
    public function latestSubscription()
    {
        return $this->hasOne(Subscription::class, 'tenant_id')
            ->orderByDesc('period_start')
            ->orderByDesc('id');
    }
}
