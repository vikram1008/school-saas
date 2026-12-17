<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PortalBanner extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const CATEGORY_OCCASION = 'occasion';

    public const CATEGORY_ANNOUNCEMENT = 'announcement';

    public const CATEGORY_EMERGENCY = 'emergency';

    public const CATEGORY_PERMANENT = 'permanent';

    public const DISPLAY_THEME = 'theme';

    public const DISPLAY_IMAGE = 'image';

    public const PORTAL_STUDENT = 'student';

    public const PORTAL_PARENT = 'parent';

    public const PORTAL_STAFF = 'staff';

    public const SCOPE_ALL = 'all';

    public const SCOPE_CLASSES = 'classes';

    public const SCOPE_SECTIONS = 'sections';

    public const SCOPE_STUDENTS = 'students';

    public const SCOPE_STAFF_ROLES = 'staff_roles';

    public const SCOPE_STAFF_MEMBERS = 'staff_members';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_DRAFT = 'draft';

    protected $connection = 'tenant';

    protected $table = 'portal_banners';

    protected $fillable = [
        'academic_year_id',
        'category',
        'title',
        'title_hi',
        'message',
        'message_hi',
        'cta_label',
        'cta_label_hi',
        'cta_url',
        'display_mode',
        'theme_preset',
        'icon',
        'image_path',
        'portal_audiences',
        'target_scope',
        'target_staff_roles',
        'is_dismissible',
        'priority',
        'is_published',
        'starts_at',
        'expires_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'portal_audiences' => 'array',
        'target_staff_roles' => 'array',
        'is_dismissible' => 'boolean',
        'priority' => 'integer',
        'is_published' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Metadata for supported ERP banner categories.
     *
     * @return array<string, array{label: string, color: string, icon: string, default_theme: string, description: string}>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_OCCASION => [
                'label' => __('banners.categories.occasion'),
                'color' => 'warning',
                'icon' => 'tabler-confetti',
                'default_theme' => 'saffron',
                'description' => __('banners.category_descriptions.occasion'),
            ],
            self::CATEGORY_ANNOUNCEMENT => [
                'label' => __('banners.categories.announcement'),
                'color' => 'primary',
                'icon' => 'tabler-speakerphone',
                'default_theme' => 'indigo',
                'description' => __('banners.category_descriptions.announcement'),
            ],
            self::CATEGORY_EMERGENCY => [
                'label' => __('banners.categories.emergency'),
                'color' => 'danger',
                'icon' => 'tabler-alert-triangle',
                'default_theme' => 'crimson',
                'description' => __('banners.category_descriptions.emergency'),
            ],
            self::CATEGORY_PERMANENT => [
                'label' => __('banners.categories.permanent'),
                'color' => 'info',
                'icon' => 'tabler-pin',
                'default_theme' => 'sky',
                'description' => __('banners.category_descriptions.permanent'),
            ],
        ];
    }

    /**
     * Supported portal audiences.
     *
     * @return array<string, array{label: string, icon: string, color: string}>
     */
    public static function portals(): array
    {
        return [
            self::PORTAL_STUDENT => [
                'label' => __('banners.portals.student'),
                'icon' => 'tabler-school',
                'color' => 'info',
            ],
            self::PORTAL_PARENT => [
                'label' => __('banners.portals.parent'),
                'icon' => 'tabler-heart-handshake',
                'color' => 'primary',
            ],
            self::PORTAL_STAFF => [
                'label' => __('banners.portals.staff'),
                'icon' => 'tabler-chalkboard',
                'color' => 'success',
            ],
        ];
    }

    /**
     * Supported granular target scopes.
     *
     * @return array<string, string>
     */
    public static function scopes(): array
    {
        return [
            self::SCOPE_ALL => __('banners.scopes.all'),
            self::SCOPE_CLASSES => __('banners.scopes.classes'),
            self::SCOPE_SECTIONS => __('banners.scopes.sections'),
            self::SCOPE_STUDENTS => __('banners.scopes.students'),
            self::SCOPE_STAFF_ROLES => __('banners.scopes.staff_roles'),
            self::SCOPE_STAFF_MEMBERS => __('banners.scopes.staff_members'),
        ];
    }

    /**
     * Visual gradient and soft label-badge theme presets for theme-based banners.
     *
     * @return array<string, array{
     *     label: string,
     *     gradient: string,
     *     is_light: bool,
     *     text_color: string,
     *     muted_color: string,
     *     badge_bg: string,
     *     badge_text: string,
     *     border: string,
     *     cta_class: string
     * }>
     */
    public static function themes(): array
    {
        return [
            'indigo' => [
                'label' => __('banners.themes.indigo'),
                'gradient' => 'linear-gradient(135deg, #4338ca 0%, #6366f1 55%, #8b5cf6 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.88)',
                'badge_bg' => 'rgba(255, 255, 255, 0.2)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.25)',
                'cta_class' => 'btn-light',
            ],
            'saffron' => [
                'label' => __('banners.themes.saffron'),
                'gradient' => 'linear-gradient(135deg, #ea580c 0%, #f59e0b 55%, #fbbf24 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.9)',
                'badge_bg' => 'rgba(255, 255, 255, 0.22)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.28)',
                'cta_class' => 'btn-light',
            ],
            'tricolor' => [
                'label' => __('banners.themes.tricolor'),
                'gradient' => 'linear-gradient(135deg, rgb(255 82 0) 0%, rgb(121 148 99) 50%, rgb(0 130 66) 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.9)',
                'badge_bg' => 'rgba(255, 255, 255, 0.22)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.28)',
                'cta_class' => 'btn-light',
            ],
            'emerald' => [
                'label' => __('banners.themes.emerald'),
                'gradient' => 'linear-gradient(135deg, #047857 0%, #10b981 60%, #34d399 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.88)',
                'badge_bg' => 'rgba(255, 255, 255, 0.2)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.25)',
                'cta_class' => 'btn-light',
            ],
            'crimson' => [
                'label' => __('banners.themes.crimson'),
                'gradient' => 'linear-gradient(135deg, #b91c1c 0%, #dc2626 55%, #ef4444 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.9)',
                'badge_bg' => 'rgba(255, 255, 255, 0.22)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.3)',
                'cta_class' => 'btn-light',
            ],
            'sky' => [
                'label' => __('banners.themes.sky'),
                'gradient' => 'linear-gradient(135deg, #0369a1 0%, #0284c7 55%, #06b6d4 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.88)',
                'badge_bg' => 'rgba(255, 255, 255, 0.2)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.25)',
                'cta_class' => 'btn-light',
            ],
            'gold' => [
                'label' => __('banners.themes.gold'),
                'gradient' => 'linear-gradient(135deg, #92400e 0%, #b45309 55%, #d97706 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.9)',
                'badge_bg' => 'rgba(255, 255, 255, 0.2)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.25)',
                'cta_class' => 'btn-light',
            ],
            'violet' => [
                'label' => __('banners.themes.violet'),
                'gradient' => 'linear-gradient(135deg, #6d28d9 0%, #9333ea 55%, #c026d3 100%)',
                'is_light' => false,
                'text_color' => '#ffffff',
                'muted_color' => 'rgba(255, 255, 255, 0.88)',
                'badge_bg' => 'rgba(255, 255, 255, 0.2)',
                'badge_text' => '#ffffff',
                'border' => 'rgba(255, 255, 255, 0.25)',
                'cta_class' => 'btn-light',
            ],
            'soft_primary' => [
                'label' => __('banners.themes.soft_primary'),
                'gradient' => 'linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%)',
                'is_light' => true,
                'text_color' => '#3730a3',
                'muted_color' => '#4338ca',
                'badge_bg' => 'rgba(79, 70, 229, 0.14)',
                'badge_text' => '#3730a3',
                'border' => 'rgba(79, 70, 229, 0.25)',
                'cta_class' => 'btn-primary',
            ],
            'soft_success' => [
                'label' => __('banners.themes.soft_success'),
                'gradient' => 'linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%)',
                'is_light' => true,
                'text_color' => '#065f46',
                'muted_color' => '#047857',
                'badge_bg' => 'rgba(16, 185, 129, 0.16)',
                'badge_text' => '#065f46',
                'border' => 'rgba(16, 185, 129, 0.28)',
                'cta_class' => 'btn-success',
            ],
            'soft_warning' => [
                'label' => __('banners.themes.soft_warning'),
                'gradient' => 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)',
                'is_light' => true,
                'text_color' => '#92400e',
                'muted_color' => '#b45309',
                'badge_bg' => 'rgba(245, 158, 11, 0.18)',
                'badge_text' => '#92400e',
                'border' => 'rgba(245, 158, 11, 0.3)',
                'cta_class' => 'btn-warning',
            ],
            'soft_danger' => [
                'label' => __('banners.themes.soft_danger'),
                'gradient' => 'linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%)',
                'is_light' => true,
                'text_color' => '#991b1b',
                'muted_color' => '#b91c1c',
                'badge_bg' => 'rgba(239, 68, 68, 0.16)',
                'badge_text' => '#991b1b',
                'border' => 'rgba(239, 68, 68, 0.28)',
                'cta_class' => 'btn-danger',
            ],
            'soft_info' => [
                'label' => __('banners.themes.soft_info'),
                'gradient' => 'linear-gradient(135deg, #ecfeff 0%, #cffafe 100%)',
                'is_light' => true,
                'text_color' => '#155e75',
                'muted_color' => '#0e7490',
                'badge_bg' => 'rgba(6, 182, 212, 0.16)',
                'badge_text' => '#155e75',
                'border' => 'rgba(6, 182, 212, 0.28)',
                'cta_class' => 'btn-info',
            ],
        ];
    }

    /**
     * Preset Tabler icon choices for quick banner styling.
     *
     * @return array<string, string>
     */
    public static function iconChoices(): array
    {
        return [
            'tabler-confetti' => __('banners.icons.confetti'),
            'tabler-flag' => __('banners.icons.flag'),
            'tabler-sparkles' => __('banners.icons.sparkles'),
            'tabler-speakerphone' => __('banners.icons.speakerphone'),
            'tabler-alert-triangle' => __('banners.icons.alert'),
            'tabler-clipboard-check' => __('banners.icons.exam'),
            'tabler-award' => __('banners.icons.award'),
            'tabler-school' => __('banners.icons.school'),
            'tabler-pin' => __('banners.icons.pin'),
            'tabler-cake' => __('banners.icons.cake'),
        ];
    }

    // ── Relationships ──────────────────────────────────────────────

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PortalBannerTarget::class, 'portal_banner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'updated_by');
    }

    // ── Query Scopes ───────────────────────────────────────────────

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeCurrentlyActive(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $timestamp = ($now ? Carbon::instance($now) : now())->copy()->timezone(config('app.timezone', 'UTC'));

        return $query->where('is_published', true)
            ->where(function (Builder $sub) use ($timestamp): void {
                $sub->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $timestamp);
            })
            ->where(function (Builder $sub) use ($timestamp): void {
                $sub->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $timestamp);
            });
    }

    // ── Helpers ────────────────────────────────────────────────────

    public function lifecycleStatus(?CarbonInterface $now = null): string
    {
        if (! $this->is_published) {
            return self::STATUS_DRAFT;
        }

        $nowApp = ($now ? Carbon::instance($now) : now())->copy()->timezone(config('app.timezone', 'UTC'));

        if ($this->starts_at !== null && $this->starts_at->gt($nowApp)) {
            return self::STATUS_SCHEDULED;
        }

        if ($this->expires_at !== null && $this->expires_at->lte($nowApp)) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_ACTIVE;
    }

    /**
     * @return array{label: string, color: string, icon: string, default_theme: string, description: string}
     */
    public function categoryMeta(): array
    {
        $categories = static::categories();

        return $categories[$this->category] ?? $categories[self::CATEGORY_OCCASION];
    }

    /**
     * @return array{
     *     label: string,
     *     gradient: string,
     *     is_light: bool,
     *     text_color: string,
     *     muted_color: string,
     *     badge_bg: string,
     *     badge_text: string,
     *     border: string,
     *     cta_class: string
     * }
     */
    public function themeMeta(): array
    {
        $themes = static::themes();

        return $themes[$this->theme_preset] ?? $themes['indigo'];
    }

    public function resolvedIcon(): string
    {
        return $this->icon ?: $this->categoryMeta()['icon'];
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (Storage::disk('public')->exists($this->image_path)) {
            return asset('storage/'.ltrim($this->image_path, '/'));
        }

        return Storage::disk('public')->url($this->image_path);
    }

    public function supportsPortal(string $portal): bool
    {
        $audiences = $this->portal_audiences ?? [];

        return in_array($portal, $audiences, true);
    }

    /**
     * @return list<int>
     */
    public function targetIdsFor(string $targetType): array
    {
        $targets = $this->relationLoaded('targets')
            ? $this->targets
            : $this->targets()->get();

        return $targets
            ->where('target_type', $targetType)
            ->pluck('target_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function matchesStudent(StudentProfile $student): bool
    {
        if (! $this->supportsPortal(self::PORTAL_STUDENT)) {
            return false;
        }

        return $this->matchesStudentEntity($student);
    }

    public function matchesParent(ParentProfile $parent): bool
    {
        if (! $this->supportsPortal(self::PORTAL_PARENT)) {
            return false;
        }

        if ($this->target_scope === self::SCOPE_ALL) {
            return true;
        }

        $children = $parent->relationLoaded('students')
            ? $parent->students
            : $parent->students()->get();

        foreach ($children as $child) {
            if ($this->matchesStudentEntity($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<int>  $assignedClassIds
     * @param  list<int>  $assignedSectionIds
     */
    public function matchesStaff(
        TenantUser $user,
        ?StaffProfile $staffProfile = null,
        array $assignedClassIds = [],
        array $assignedSectionIds = [],
    ): bool {
        if (! $this->supportsPortal(self::PORTAL_STAFF)) {
            return false;
        }

        return match ($this->target_scope) {
            self::SCOPE_ALL => true,
            self::SCOPE_STAFF_ROLES => in_array($user->role, $this->target_staff_roles ?? [], true),
            self::SCOPE_STAFF_MEMBERS => $staffProfile !== null
                && in_array((int) $staffProfile->id, $this->targetIdsFor(PortalBannerTarget::TYPE_STAFF), true),
            self::SCOPE_CLASSES => array_intersect($assignedClassIds, $this->targetIdsFor(PortalBannerTarget::TYPE_CLASS)) !== [],
            self::SCOPE_SECTIONS => array_intersect($assignedSectionIds, $this->targetIdsFor(PortalBannerTarget::TYPE_SECTION)) !== [],
            default => false,
        };
    }

    protected function matchesStudentEntity(StudentProfile $student): bool
    {
        return match ($this->target_scope) {
            self::SCOPE_ALL => true,
            self::SCOPE_CLASSES => $student->class_id !== null
                && in_array((int) $student->class_id, $this->targetIdsFor(PortalBannerTarget::TYPE_CLASS), true),
            self::SCOPE_SECTIONS => $student->section_id !== null
                && in_array((int) $student->section_id, $this->targetIdsFor(PortalBannerTarget::TYPE_SECTION), true),
            self::SCOPE_STUDENTS => in_array((int) $student->id, $this->targetIdsFor(PortalBannerTarget::TYPE_STUDENT), true),
            default => false,
        };
    }
}
