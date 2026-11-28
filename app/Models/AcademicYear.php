<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicYear extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'academic_years';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
        'description',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Request-level memoization keyed by tenant ID.
     * Avoids Cache facade calls because stancl/tenancy's CacheTenancyBootstrapper
     * wraps Cache with tags, which throws on non-taggable drivers (database/file).
     *
     * @var array<string, array{has_active: bool, has_any: bool}>
     */
    private static array $setupStatusMemo = [];

    protected static function booted(): void
    {
        $clearMemo = static function (): void {
            static::clearSetupStatusCache();
        };

        static::saved($clearMemo);
        static::deleted($clearMemo);
        static::restored($clearMemo);
    }

    public function classes()
    {
        return $this->hasMany(SchoolClass::class, 'academic_year_id');
    }

    public function students()
    {
        return $this->hasMany(StudentProfile::class, 'academic_year_id');
    }

    // Activate this year and deactivate all others
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
        static::clearSetupStatusCache();
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Return memoized setup status for the current tenant's academic years.
     *
     * @return array{has_active: bool, has_any: bool}
     */
    public static function setupStatus(): array
    {
        $tenantKey = (string) (tenant('id') ?? 'default');

        if (isset(static::$setupStatusMemo[$tenantKey])) {
            return static::$setupStatusMemo[$tenantKey];
        }

        $summary = static::query()
            ->selectRaw('count(*) as total, sum(case when is_active = 1 then 1 else 0 end) as active_count')
            ->first();

        return static::$setupStatusMemo[$tenantKey] = [
            'has_active' => ((int) ($summary->active_count ?? 0)) > 0,
            'has_any' => ((int) ($summary->total ?? 0)) > 0,
        ];
    }

    public static function clearSetupStatusCache(): void
    {
        $tenantKey = (string) (tenant('id') ?? 'default');
        unset(static::$setupStatusMemo[$tenantKey]);
    }
}
