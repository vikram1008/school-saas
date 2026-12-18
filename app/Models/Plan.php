<?php

namespace App\Models;

use App\Support\ModuleRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Central ERP subscription plan defining a reusable module bundle and reference pricing.
 */
class Plan extends Model
{
    /**
     * Supported Bootstrap/Tabler badge color keys for plan tags.
     *
     * @var list<string>
     */
    public const BADGE_COLORS = [
        'primary',
        'secondary',
        'success',
        'info',
        'warning',
        'danger',
        'dark',
    ];

    public function getConnectionName()
    {
        return config('tenancy.database.central_connection', config('database.default'));
    }

    protected $table = 'plans';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'badge_label',
        'badge_color',
        'monthly_price',
        'annual_price',
        'per_student_rate',
        'included_modules',
        'display_order',
        'is_active',
        'is_popular',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
        'per_student_rate' => 'integer',
        'included_modules' => 'array',
        'display_order' => 'integer',
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
    ];

    /**
     * Tenants currently assigned to this ERP plan.
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'plan_id');
    }

    /**
     * Subscription billing cycles snapshotted under this plan.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    /**
     * Scope active plans ordered for display.
     */
    public function scopeActiveOrdered(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id');
    }

    /**
     * Scope all plans ordered for admin management.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')
            ->orderBy('id');
    }

    /**
     * Normalized list of valid configurable module keys included in this plan.
     *
     * @return list<string>
     */
    public function normalizedIncludedModules(): array
    {
        $included = is_array($this->included_modules) ? $this->included_modules : [];
        $knownKeys = ModuleRegistry::keys();

        return array_values(array_intersect($knownKeys, $included));
    }

    /**
     * Full boolean map of all configurable modules for applying to a Tenant's enabled_modules.
     *
     * @return array<string, bool>
     */
    public function resolvedModulesMap(): array
    {
        $includedSet = array_flip($this->normalizedIncludedModules());
        $map = [];

        foreach (ModuleRegistry::keys() as $key) {
            $map[$key] = isset($includedSet[$key]);
        }

        return $map;
    }

    /**
     * Check whether the given module key is part of this plan's predefined module bundle.
     */
    public function includesModule(string $module): bool
    {
        if (array_key_exists($module, ModuleRegistry::core())) {
            return true;
        }

        return in_array($module, $this->normalizedIncludedModules(), true);
    }

    /**
     * Count of configurable modules included in this plan.
     */
    public function includedModuleCount(): int
    {
        return count($this->normalizedIncludedModules());
    }

    /**
     * Default ERP plan definitions seeded across fresh installations.
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'name' => 'Essential',
                'slug' => 'essential',
                'description' => 'Core school administration with student attendance, notices, and school calendar.',
                'badge_label' => 'Core',
                'badge_color' => 'secondary',
                'monthly_price' => 1999.00,
                'annual_price' => 19990.00,
                'per_student_rate' => 10,
                'included_modules' => [
                    'student_attendance',
                    'notices',
                    'school_calendar',
                    'portal_banners',
                ],
                'display_order' => 1,
                'is_active' => true,
                'is_popular' => false,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Essential tools plus fee management, staff attendance, timetable, and leave workflows.',
                'badge_label' => 'Starter',
                'badge_color' => 'info',
                'monthly_price' => 3499.00,
                'annual_price' => 34990.00,
                'per_student_rate' => 20,
                'included_modules' => [
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'payroll',
                    'timetable',
                    'homework',
                    'notices',
                    'school_calendar',
                    'portal_banners',
                    'leave',
                ],
                'display_order' => 2,
                'is_active' => true,
                'is_popular' => false,
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'Complete academic lifecycle with exams, report cards, promotions, transfer certificates, and ID cards.',
                'badge_label' => 'Growing Schools',
                'badge_color' => 'primary',
                'monthly_price' => 4999.00,
                'annual_price' => 49990.00,
                'per_student_rate' => 30,
                'included_modules' => [
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'payroll',
                    'timetable',
                    'homework',
                    'exams_results',
                    'notices',
                    'school_calendar',
                    'portal_banners',
                    'leave',
                    'student_promotion',
                    'transfer_certificates',
                    'id_cards',
                    'transport',
                ],
                'display_order' => 3,
                'is_active' => true,
                'is_popular' => false,
            ],
            [
                'name' => 'Advanced',
                'slug' => 'advanced',
                'description' => 'Full-featured campus ERP with library management and dedicated student & parent portals.',
                'badge_label' => 'Best Value',
                'badge_color' => 'warning',
                'monthly_price' => 6999.00,
                'annual_price' => 69990.00,
                'per_student_rate' => 40,
                'included_modules' => [
                    'student_attendance',
                    'staff_attendance',
                    'fees',
                    'payroll',
                    'timetable',
                    'homework',
                    'exams_results',
                    'library',
                    'inventory',
                    'notices',
                    'school_calendar',
                    'portal_banners',
                    'leave',
                    'student_promotion',
                    'transfer_certificates',
                    'id_cards',
                    'transport',
                    'parent_portal',
                    'student_portal',
                ],
                'display_order' => 4,
                'is_active' => true,
                'is_popular' => true,
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Complete enterprise suite including audit activity logs, public school website, and all platform modules.',
                'badge_label' => 'All-Inclusive',
                'badge_color' => 'success',
                'monthly_price' => 9999.00,
                'annual_price' => 99990.00,
                'per_student_rate' => 50,
                'included_modules' => ModuleRegistry::keys(),
                'display_order' => 5,
                'is_active' => true,
                'is_popular' => false,
            ],
        ];
    }

    /**
     * Seed default plans idempotently without overwriting customized plans.
     */
    public static function seedDefaults(): void
    {
        foreach (self::defaultDefinitions() as $definition) {
            static::firstOrCreate(
                ['slug' => $definition['slug']],
                $definition
            );
        }
    }
}
