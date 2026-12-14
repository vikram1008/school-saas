<?php

namespace App\Models;

use App\Support\ModuleRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class TenantUser extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Non-admin staff roles that have configurable permissions.
     *
     * @var list<string>
     */
    public const STAFF_ROLES = ['teacher', 'accountant', 'librarian', 'receptionist'];

    public const PORTAL_STAFF = 'staff';

    public const PORTAL_PARENT = 'parent';

    public const PORTAL_STUDENT = 'student';

    // Points to tenant DB connection
    protected $connection = 'tenant';

    protected $table = 'users';

    protected $fillable = [
        'name',
        'login_id',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ── Relationships ──────────────────────────────────────────────

    public function staffPermission(): HasOne
    {
        return $this->hasOne(StaffPermission::class, 'user_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'user_id');
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class, 'user_id');
    }

    public function linkedParentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class, 'linked_staff_user_id');
    }

    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class, 'user_id');
    }

    // ── Role helpers ───────────────────────────────────────────────

    public function isSchoolAdmin(): bool
    {
        return $this->role === 'school_admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function isAccountant(): bool
    {
        return $this->role === 'accountant';
    }

    public function isLibrarian(): bool
    {
        return $this->role === 'librarian';
    }

    public function isReceptionist(): bool
    {
        return $this->role === 'receptionist';
    }

    /**
     * Returns true for any non-admin, non-student, non-parent staff member.
     */
    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    /**
     * Returns true for school admins and all configurable staff roles.
     */
    public function isStaffOrAdmin(): bool
    {
        return $this->isSchoolAdmin() || $this->isStaff();
    }

    /**
     * Return the login portal key that owns this user's role.
     */
    public function portalKey(): string
    {
        if ($this->isParent()) {
            return self::PORTAL_PARENT;
        }

        if ($this->isStudent()) {
            return self::PORTAL_STUDENT;
        }

        return self::PORTAL_STAFF;
    }

    /**
     * Return the primary login identifier shown to users and admins.
     */
    public function displayLoginId(): string
    {
        return (string) ($this->login_id ?: $this->email ?: '—');
    }

    /**
     * Resolve an active linked ParentProfile + parent TenantUser when this staff/admin
     * user is also a parent in the school and the parent portal module is enabled.
     */
    public function resolveSwitchableParentProfile(): ?ParentProfile
    {
        if (! $this->is_active || ! $this->isStaffOrAdmin()) {
            return null;
        }

        $currentTenant = function_exists('tenant') ? tenant() : null;
        if ($currentTenant && ! $currentTenant->hasModule('parent_portal')) {
            return null;
        }

        return ParentProfile::with('user')
            ->where('linked_staff_user_id', $this->id)
            ->where('is_active', true)
            ->whereHas('user', static function ($query): void {
                $query->where('role', 'parent')
                    ->where('is_active', true);
            })
            ->first();
    }

    /**
     * Resolve the stored photo path from the profile matching the user's role.
     */
    public function profilePhotoPath(): ?string
    {
        if ($this->isStudent()) {
            return $this->studentProfile?->photo ?: null;
        }

        if ($this->isParent()) {
            return $this->parentProfile?->photo ?: null;
        }

        if ($this->isStaffOrAdmin()) {
            return $this->staffProfile?->photo ?: null;
        }

        return null;
    }

    /**
     * Resolve the public URL for the user's profile photo, if available.
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        $photo = $this->profilePhotoPath();

        if (! $photo) {
            return null;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://') || str_starts_with($photo, '/')) {
            return $photo;
        }

        return Storage::url($photo);
    }

    public function getDashboardRoute(): string
    {
        return match ($this->role) {
            'school_admin' => 'tenant.dashboard',
            'teacher' => 'tenant.staff.dashboard',
            'accountant' => 'tenant.staff.dashboard',
            'librarian' => 'tenant.staff.dashboard',
            'receptionist' => 'tenant.staff.dashboard',
            'student' => 'tenant.student.dashboard',
            'parent' => 'tenant.parent-portal.dashboard',
            default => 'tenant.dashboard',
        };
    }

    /**
     * Resolve the staff permission record, creating defaults if missing.
     * Uses the DB directly to avoid Eloquent's relation cache returning a stale null.
     */
    public function resolvedPermissions(): StaffPermission
    {
        // If already loaded and not null, return from cache
        if ($this->relationLoaded('staffPermission') && $this->staffPermission !== null) {
            return $this->staffPermission;
        }

        // Load fresh from DB (or create with role defaults if missing)
        $permission = StaffPermission::firstOrCreate(
            ['user_id' => $this->id],
            StaffPermission::defaultsForRole($this->role)
        );

        // Cache it in the relation so further calls in the same request are cheap
        $this->setRelation('staffPermission', $permission);

        return $permission;
    }

    /**
     * Check a named staff permission key (e.g. 'can_enter_marks').
     * Respects school-level module permissions controlled by the Super Admin.
     * School admins always return true (when the underlying module is enabled).
     */
    public function hasPermission(string $ability): bool
    {
        $currentTenant = function_exists('tenant') ? tenant() : null;

        if (! ModuleRegistry::staffAbilityAllowedFor($currentTenant, $ability)) {
            return false;
        }

        if ($this->isSchoolAdmin()) {
            return true;
        }

        if ($this->isStaff()) {
            $perms = $this->resolvedPermissions();

            return (bool) ($perms->$ability ?? false);
        }

        return false;
    }

    /**
     * Check whether the user has at least one of the specified permissions.
     */
    public function hasAnyPermission(string ...$abilities): bool
    {
        foreach ($abilities as $ability) {
            if ($this->hasPermission($ability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Abort with 403 if the user does not have the given permission.
     * School admins are always allowed through.
     */
    public function authorizePermission(string $ability): void
    {
        if (! $this->hasPermission($ability)) {
            abort(403, "You don't have permission to perform this action. Contact your school admin.");
        }
    }

    /**
     * Abort with 403 if the user does not have at least one of the given permissions.
     */
    public function authorizeAnyPermission(string ...$abilities): void
    {
        if (! $this->hasAnyPermission(...$abilities)) {
            abort(403, "You don't have permission to perform this action. Contact your school admin.");
        }
    }
}
