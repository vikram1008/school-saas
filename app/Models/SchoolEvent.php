<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolEvent extends Model
{
    use HasLocalizedAttributes, SoftDeletes;

    public const CATEGORY_HOLIDAY = 'holiday';

    public const CATEGORY_EXAM = 'exam';

    public const CATEGORY_SCHOOL_EVENT = 'school_event';

    public const CATEGORY_MEETING_PTM = 'meeting_ptm';

    public const CATEGORY_VACATION = 'vacation';

    public const CATEGORY_ACTIVITY = 'activity';

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_STAFF = 'staff';

    public const AUDIENCE_STUDENTS = 'students';

    public const AUDIENCE_PARENTS = 'parents';

    public const AUDIENCE_CLASSES = 'classes';

    protected $connection = 'tenant';

    protected $table = 'school_events';

    protected $fillable = [
        'academic_year_id',
        'title',
        'title_hi',
        'category',
        'start_date',
        'end_date',
        'all_day',
        'start_time',
        'end_time',
        'audience_type',
        'color',
        'location',
        'description',
        'is_holiday',
        'is_published',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'all_day' => 'boolean',
        'is_holiday' => 'boolean',
        'is_published' => 'boolean',
    ];

    /**
     * Metadata for all supported calendar event categories.
     *
     * @return array<string, array{label: string, short: string, color: string, hex: string, icon: string, default_holiday: bool}>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_HOLIDAY => [
                'label' => __('calendar.categories.holiday'),
                'short' => __('calendar.categories.holiday'),
                'color' => 'danger',
                'hex' => '#ea5455',
                'icon' => 'tabler-calendar-off',
                'default_holiday' => true,
            ],
            self::CATEGORY_EXAM => [
                'label' => __('calendar.categories.exam'),
                'short' => __('calendar.categories.exam'),
                'color' => 'warning',
                'hex' => '#ff9f43',
                'icon' => 'tabler-clipboard-list',
                'default_holiday' => false,
            ],
            self::CATEGORY_SCHOOL_EVENT => [
                'label' => __('calendar.categories.school_event'),
                'short' => __('calendar.categories.school_event'),
                'color' => 'primary',
                'hex' => '#696cff',
                'icon' => 'tabler-confetti',
                'default_holiday' => false,
            ],
            self::CATEGORY_MEETING_PTM => [
                'label' => __('calendar.categories.meeting_ptm'),
                'short' => __('calendar.categories.meeting_ptm'),
                'color' => 'info',
                'hex' => '#00cfe8',
                'icon' => 'tabler-users-group',
                'default_holiday' => false,
            ],
            self::CATEGORY_VACATION => [
                'label' => __('calendar.categories.vacation'),
                'short' => __('calendar.categories.vacation'),
                'color' => 'secondary',
                'hex' => '#64748b',
                'icon' => 'tabler-beach',
                'default_holiday' => true,
            ],
            self::CATEGORY_ACTIVITY => [
                'label' => __('calendar.categories.activity'),
                'short' => __('calendar.categories.activity'),
                'color' => 'success',
                'hex' => '#28c76f',
                'icon' => 'tabler-trophy',
                'default_holiday' => false,
            ],
        ];
    }

    /**
     * Supported target audiences.
     *
     * @return array<string, string>
     */
    public static function audiences(): array
    {
        return [
            self::AUDIENCE_ALL => __('calendar.audiences.all'),
            self::AUDIENCE_STAFF => __('calendar.audiences.staff'),
            self::AUDIENCE_STUDENTS => __('calendar.audiences.students'),
            self::AUDIENCE_PARENTS => __('calendar.audiences.parents'),
            self::AUDIENCE_CLASSES => __('calendar.audiences.classes'),
        ];
    }

    /**
     * Supported color badge options.
     *
     * @return array<string, array{label: string, hex: string}>
     */
    public static function colors(): array
    {
        return [
            'primary' => ['label' => __('calendar.colors.primary'), 'hex' => '#696cff'],
            'danger' => ['label' => __('calendar.colors.danger'), 'hex' => '#ea5455'],
            'warning' => ['label' => __('calendar.colors.warning'), 'hex' => '#ff9f43'],
            'success' => ['label' => __('calendar.colors.success'), 'hex' => '#28c76f'],
            'info' => ['label' => __('calendar.colors.info'), 'hex' => '#00cfe8'],
            'secondary' => ['label' => __('calendar.colors.secondary'), 'hex' => '#64748b'],
        ];
    }

    // ── Relationships ──────────────────────────────────────────────

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function targetClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'school_event_classes', 'school_event_id', 'class_id')
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'updated_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOverlappingRange(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        $fromDate = $from instanceof CarbonInterface ? $from->toDateString() : (string) $from;
        $toDate = $to instanceof CarbonInterface ? $to->toDateString() : (string) $to;

        return $query->whereDate('start_date', '<=', $toDate)
            ->whereDate('end_date', '>=', $fromDate);
    }

    public function scopeHolidays(Builder $query): Builder
    {
        return $query->where(function (Builder $sub): void {
            $sub->where('is_holiday', true)
                ->orWhereIn('category', [self::CATEGORY_HOLIDAY, self::CATEGORY_VACATION]);
        });
    }

    /**
     * Restrict events to those visible for a given portal/audience and optional class scope.
     *
     * @param  list<int>|null  $classIds  Null means unrestricted class access (e.g. school-wide staff).
     */
    public function scopeVisibleToAudience(Builder $query, string $audience, ?array $classIds = []): Builder
    {
        if ($audience === 'manage' || $audience === 'admin') {
            return $query;
        }

        $baseAudiences = match ($audience) {
            'staff' => [self::AUDIENCE_ALL, self::AUDIENCE_STAFF],
            'student', 'students' => [self::AUDIENCE_ALL, self::AUDIENCE_STUDENTS],
            'parent', 'parents' => [self::AUDIENCE_ALL, self::AUDIENCE_PARENTS],
            default => [self::AUDIENCE_ALL],
        };

        return $query->where(function (Builder $sub) use ($baseAudiences, $classIds): void {
            $sub->whereIn('audience_type', $baseAudiences);

            if ($classIds === null) {
                $sub->orWhere('audience_type', self::AUDIENCE_CLASSES);
            } elseif ($classIds !== []) {
                $sub->orWhere(function (Builder $classQuery) use ($classIds): void {
                    $classQuery->where('audience_type', self::AUDIENCE_CLASSES)
                        ->whereHas('targetClasses', function (Builder $targetQuery) use ($classIds): void {
                            $targetQuery->whereIn('classes.id', $classIds);
                        });
                });
            }
        });
    }

    // ── Helpers ────────────────────────────────────────────────────

    /**
     * @return array{label: string, short: string, color: string, hex: string, icon: string, default_holiday: bool}
     */
    public function categoryMeta(): array
    {
        $categories = static::categories();

        return $categories[$this->category] ?? $categories[self::CATEGORY_SCHOOL_EVENT];
    }

    public function resolvedColor(): string
    {
        $validColors = array_keys(static::colors());
        if ($this->color && in_array($this->color, $validColors, true)) {
            return $this->color;
        }

        return $this->categoryMeta()['color'];
    }

    public function colorHex(): string
    {
        $colors = static::colors();

        return $colors[$this->resolvedColor()]['hex'] ?? '#696cff';
    }

    public function marksHoliday(): bool
    {
        return (bool) ($this->is_holiday || in_array($this->category, [self::CATEGORY_HOLIDAY, self::CATEGORY_VACATION], true));
    }

    public function audienceSummary(): string
    {
        if ($this->audience_type !== self::AUDIENCE_CLASSES) {
            return static::audiences()[$this->audience_type] ?? ucfirst($this->audience_type);
        }

        $names = $this->relationLoaded('targetClasses')
            ? $this->targetClasses->pluck('name')->all()
            : $this->targetClasses()->pluck('name')->all();

        if ($names === []) {
            return 'Specific Classes';
        }

        return 'Classes: '.implode(', ', $names);
    }

    public function coversDate(CarbonInterface|string $date): bool
    {
        $target = $date instanceof CarbonInterface ? $date->toDateString() : (string) $date;

        return $this->start_date->toDateString() <= $target
            && $this->end_date->toDateString() >= $target;
    }

    /**
     * Format this event into a FullCalendar v6 event payload.
     *
     * @return array<string, mixed>
     */
    public function toFullCalendarEvent(bool $editable = false): array
    {
        $color = $this->resolvedColor();
        $categoryMeta = $this->categoryMeta();
        $startDateStr = $this->start_date->toDateString();
        $endDateStr = $this->end_date->toDateString();

        if ($this->all_day) {
            $fcStart = $startDateStr;
            // FullCalendar allDay end date is exclusive
            $fcEnd = $this->end_date->copy()->addDay()->toDateString();
        } else {
            $startTime = $this->normalizeTime($this->start_time) ?? '09:00:00';
            $endTime = $this->normalizeTime($this->end_time) ?? '10:00:00';
            $fcStart = "{$startDateStr}T{$startTime}";
            $fcEnd = "{$endDateStr}T{$endTime}";
        }

        $classIds = $this->relationLoaded('targetClasses')
            ? $this->targetClasses->pluck('id')->map(fn ($id): int => (int) $id)->values()->all()
            : [];

        $classNamesList = $this->relationLoaded('targetClasses')
            ? $this->targetClasses->pluck('name')->values()->all()
            : [];

        return [
            'id' => (string) $this->id,
            'title' => $this->localized('title', $this->title),
            'start' => $fcStart,
            'end' => $fcEnd,
            'allDay' => (bool) $this->all_day,
            'editable' => $editable,
            'startEditable' => $editable,
            'durationEditable' => $editable,
            'classNames' => ['fc-event-school', "bg-label-{$color}", ! $this->is_published ? 'opacity-75' : ''],
            'extendedProps' => [
                'eventId' => $this->id,
                'source' => 'school_event',
                'readonly' => ! $editable,
                'rawTitle' => $this->title,
                'titleHi' => $this->title_hi,
                'category' => $this->category,
                'categoryLabel' => $categoryMeta['label'],
                'categoryIcon' => $categoryMeta['icon'],
                'color' => $color,
                'colorHex' => $this->colorHex(),
                'startDate' => $startDateStr,
                'endDate' => $endDateStr,
                'startTime' => $this->start_time ? substr($this->start_time, 0, 5) : null,
                'endTime' => $this->end_time ? substr($this->end_time, 0, 5) : null,
                'allDay' => (bool) $this->all_day,
                'audienceType' => $this->audience_type,
                'audienceLabel' => $this->audienceSummary(),
                'targetClassIds' => $classIds,
                'targetClassNames' => $classNamesList,
                'location' => $this->location,
                'description' => $this->description,
                'isHoliday' => $this->marksHoliday(),
                'isPublished' => (bool) $this->is_published,
                'academicYearId' => $this->academic_year_id,
            ],
        ];
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? "{$trimmed}:00" : $trimmed;
    }
}
