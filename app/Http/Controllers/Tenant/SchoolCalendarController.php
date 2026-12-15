<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\TenantUser;
use App\Services\ActivityLogger;
use App\Services\SchoolCalendarService;
use App\Services\StaffAccessScope;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolCalendarController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected SchoolCalendarService $calendarService
    ) {}

    public function index(): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_calendar', 'can_manage_calendar');

        $canManage = $user->hasPermission('can_manage_calendar');
        $activeYear = AcademicYear::active();

        $classes = $canManage
            ? SchoolClass::query()
                ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->orderBy('order')
                ->get(['id', 'name'])
            : collect();

        $categories = SchoolEvent::categories();
        $audiences = SchoolEvent::audiences();
        $colors = SchoolEvent::colors();
        $monthSummary = $this->calendarService->getMonthSummary(now()->year, now()->month);

        $staffClassIds = $canManage ? null : $this->staffClassIds($user, $activeYear?->id);
        $upcomingEvents = $this->calendarService->upcomingEvents(
            $canManage ? 'manage' : 'staff',
            $staffClassIds,
            6
        );

        return view('tenant.calendar.index', [
            'canManage' => $canManage,
            'activeYear' => $activeYear,
            'classes' => $classes,
            'categories' => $categories,
            'audiences' => $audiences,
            'colors' => $colors,
            'monthSummary' => $monthSummary,
            'upcomingEvents' => $upcomingEvents,
            'eventsUrl' => route('tenant.calendar.events'),
            'printUrl' => route('tenant.calendar.print'),
            'yearViewUrl' => route('tenant.calendar.year'),
            'printYearUrl' => route('tenant.calendar.print-year'),
            'storeUrl' => route('tenant.calendar.store'),
            'updateUrlTemplate' => route('tenant.calendar.update', ['schoolEvent' => '__ID__']),
            'moveUrlTemplate' => route('tenant.calendar.move', ['schoolEvent' => '__ID__']),
            'destroyUrlTemplate' => route('tenant.calendar.destroy', ['schoolEvent' => '__ID__']),
            'portalMode' => $canManage ? 'admin' : 'staff',
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_calendar', 'can_manage_calendar');

        $canManage = $user->hasPermission('can_manage_calendar');
        [$start, $end] = $this->resolveRange($request);
        $categories = $this->resolveCategories($request);

        $activeYear = AcademicYear::active();
        $audience = $canManage ? 'manage' : 'staff';
        $classIds = $canManage ? null : $this->staffClassIds($user, $activeYear?->id);

        if ($canManage && $request->filled('audience') && array_key_exists($request->string('audience')->toString(), SchoolEvent::audiences())) {
            $audience = $request->string('audience')->toString();
        }

        $items = $this->calendarService->getCalendarFeed($start, $end, [
            'audience' => $audience,
            'class_ids' => $classIds,
            'categories' => $categories,
            'include_unpublished' => $canManage,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => $canManage,
        ]);

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_calendar');

        $validated = $this->validateEvent($request);
        $event = $this->persistEvent(new SchoolEvent, $validated, $user, true);

        ActivityLogger::log(
            action: 'school_event_created',
            description: "Calendar event created: {$event->title} ({$event->start_date->toDateString()} to {$event->end_date->toDateString()})",
            subject: $event,
            properties: [
                'school_event_id' => $event->id,
                'title' => $event->title,
                'category' => $event->category,
                'audience_type' => $event->audience_type,
                'start_date' => $event->start_date->toDateString(),
                'end_date' => $event->end_date->toDateString(),
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Calendar event created successfully.',
                'event' => $event->load('targetClasses:id,name')->toFullCalendarEvent(true),
            ], 201);
        }

        return redirect()
            ->route('tenant.calendar.index')
            ->with('success', 'Calendar event created successfully.');
    }

    public function update(Request $request, SchoolEvent $schoolEvent): JsonResponse|RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_calendar');

        $validated = $this->validateEvent($request);
        $event = $this->persistEvent($schoolEvent, $validated, $user, false);

        ActivityLogger::log(
            action: 'school_event_updated',
            description: "Calendar event updated: {$event->title}",
            subject: $event,
            properties: [
                'school_event_id' => $event->id,
                'title' => $event->title,
                'category' => $event->category,
                'audience_type' => $event->audience_type,
                'start_date' => $event->start_date->toDateString(),
                'end_date' => $event->end_date->toDateString(),
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Calendar event updated successfully.',
                'event' => $event->load('targetClasses:id,name')->toFullCalendarEvent(true),
            ]);
        }

        return redirect()
            ->route('tenant.calendar.index')
            ->with('success', 'Calendar event updated successfully.');
    }

    public function move(Request $request, SchoolEvent $schoolEvent): JsonResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_calendar');

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ]);

        $allDay = array_key_exists('all_day', $validated)
            ? (bool) $validated['all_day']
            : (bool) $schoolEvent->all_day;

        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate = Carbon::parse($validated['end_date'] ?? $startDate)->toDateString();

        $schoolEvent->update([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'all_day' => $allDay,
            'start_time' => $allDay ? null : ($validated['start_time'] ?? $schoolEvent->start_time),
            'end_time' => $allDay ? null : ($validated['end_time'] ?? $schoolEvent->end_time),
            'updated_by' => $user->id,
        ]);

        ActivityLogger::log(
            action: 'school_event_rescheduled',
            description: "Calendar event rescheduled: {$schoolEvent->title} ({$startDate} to {$endDate})",
            subject: $schoolEvent,
            properties: [
                'school_event_id' => $schoolEvent->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        );

        return response()->json([
            'message' => 'Calendar event rescheduled.',
            'event' => $schoolEvent->fresh(['targetClasses:id,name'])->toFullCalendarEvent(true),
        ]);
    }

    public function destroy(Request $request, SchoolEvent $schoolEvent): JsonResponse|RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_calendar');

        ActivityLogger::log(
            action: 'school_event_deleted',
            description: "Calendar event deleted: {$schoolEvent->title}",
            subject: $schoolEvent,
            properties: [
                'school_event_id' => $schoolEvent->id,
                'title' => $schoolEvent->title,
            ]
        );

        $schoolEvent->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Calendar event deleted successfully.',
            ]);
        }

        return redirect()
            ->route('tenant.calendar.index')
            ->with('success', 'Calendar event deleted successfully.');
    }

    public function print(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_calendar', 'can_manage_calendar');

        $canManage = $user->hasPermission('can_manage_calendar');
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();

        $wall = $this->calendarService->getWallCalendarData($year, $month, [
            'audience' => $canManage ? 'manage' : 'staff',
            'class_ids' => $canManage ? null : $this->staffClassIds($user, $activeYear?->id),
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
        ]);

        return view('tenant.calendar.print', [
            'wall' => $wall,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.calendar.index'),
            'printRouteName' => 'tenant.calendar.print',
            'printYearRouteName' => 'tenant.calendar.print-year',
            'portalLabel' => $canManage ? __('calendar.print.official_title') : __('calendar.print.staff_title'),
        ]);
    }

    public function year(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_calendar', 'can_manage_calendar');

        $canManage = $user->hasPermission('can_manage_calendar');
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();

        $yearData = $this->calendarService->getYearCalendarData($year, [
            'audience' => $canManage ? 'manage' : 'staff',
            'class_ids' => $canManage ? null : $this->staffClassIds($user, $activeYear?->id),
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
        ]);

        return view('tenant.calendar.year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'calendarUrl' => route('tenant.calendar.index'),
            'yearRouteName' => 'tenant.calendar.year',
            'printRouteName' => 'tenant.calendar.print',
            'printYearUrl' => route('tenant.calendar.print-year', ['year' => $year]),
            'portalBadge' => $canManage ? __('calendar.hero.badge_manage') : __('calendar.hero.badge_view'),
        ]);
    }

    public function printYear(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizeAnyPermission('can_view_calendar', 'can_manage_calendar');

        $canManage = $user->hasPermission('can_manage_calendar');
        $year = max(2020, min(2100, (int) $request->input('year', now()->year)));
        $activeYear = AcademicYear::active();

        $yearData = $this->calendarService->getYearCalendarData($year, [
            'audience' => $canManage ? 'manage' : 'staff',
            'class_ids' => $canManage ? null : $this->staffClassIds($user, $activeYear?->id),
            'include_unpublished' => false,
            'include_exams' => $request->boolean('include_exams', true),
            'include_milestones' => $request->boolean('include_milestones', true),
            'editable' => false,
        ]);

        return view('tenant.calendar.print-year', [
            'yearData' => $yearData,
            'activeYear' => $activeYear,
            'categories' => SchoolEvent::categories(),
            'backUrl' => route('tenant.calendar.year', ['year' => $year]),
            'monthViewUrl' => route('tenant.calendar.index'),
            'printYearRouteName' => 'tenant.calendar.print-year',
            'printMonthRouteName' => 'tenant.calendar.print',
            'portalLabel' => $canManage ? __('calendar.print.official_title') : __('calendar.print.staff_title'),
        ]);
    }

    /**
     * Validate create/update request data.
     *
     * @return array<string, mixed>
     */
    protected function validateEvent(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_hi' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(SchoolEvent::categories()))],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'audience_type' => ['required', Rule::in(array_keys(SchoolEvent::audiences()))],
            'target_class_ids' => ['nullable', 'array', 'required_if:audience_type,classes'],
            'target_class_ids.*' => ['integer', Rule::exists(SchoolClass::class, 'id')],
            'color' => ['nullable', Rule::in(array_keys(SchoolEvent::colors()))],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_holiday' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'academic_year_id' => ['nullable', 'integer', Rule::exists(AcademicYear::class, 'id')],
        ], [
            'target_class_ids.required_if' => 'Please select at least one class when targeting specific classes.',
        ]);

        $allDay = $request->has('all_day') ? $request->boolean('all_day') : true;
        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate = Carbon::parse($validated['end_date'] ?? $startDate)->toDateString();

        if (! $allDay && ! empty($validated['start_time']) && ! empty($validated['end_time']) && $startDate === $endDate) {
            $startNorm = substr($validated['start_time'], 0, 5);
            $endNorm = substr($validated['end_time'], 0, 5);
            if ($endNorm < $startNorm) {
                throw ValidationException::withMessages([
                    'end_time' => 'End time must be after or equal to start time on the same day.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function persistEvent(SchoolEvent $event, array $validated, TenantUser $user, bool $isCreating): SchoolEvent
    {
        $category = $validated['category'];
        $categoryMeta = SchoolEvent::categories()[$category] ?? SchoolEvent::categories()[SchoolEvent::CATEGORY_SCHOOL_EVENT];
        $allDay = array_key_exists('all_day', $validated) ? (bool) $validated['all_day'] : true;
        $startDate = Carbon::parse($validated['start_date'])->toDateString();
        $endDate = Carbon::parse($validated['end_date'] ?? $startDate)->toDateString();
        $isHoliday = array_key_exists('is_holiday', $validated)
            ? (bool) $validated['is_holiday']
            : (bool) $categoryMeta['default_holiday'];

        return DB::transaction(function () use ($event, $validated, $user, $isCreating, $category, $categoryMeta, $allDay, $startDate, $endDate, $isHoliday): SchoolEvent {
            $event->fill([
                'academic_year_id' => $validated['academic_year_id'] ?? ($event->academic_year_id ?? AcademicYear::active()?->id),
                'title' => $validated['title'],
                'title_hi' => $validated['title_hi'] ?? null,
                'category' => $category,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'all_day' => $allDay,
                'start_time' => $allDay ? null : ($validated['start_time'] ?? null),
                'end_time' => $allDay ? null : ($validated['end_time'] ?? null),
                'audience_type' => $validated['audience_type'],
                'color' => $validated['color'] ?? $categoryMeta['color'],
                'location' => $validated['location'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_holiday' => $isHoliday,
                'is_published' => array_key_exists('is_published', $validated) ? (bool) $validated['is_published'] : true,
                'updated_by' => $user->id,
            ]);

            if ($isCreating) {
                $event->created_by = $user->id;
            }

            $event->save();

            $classIds = $validated['audience_type'] === SchoolEvent::AUDIENCE_CLASSES
                ? array_values(array_unique(array_map('intval', $validated['target_class_ids'] ?? [])))
                : [];

            $event->targetClasses()->sync($classIds);

            return $event;
        });
    }

    /**
     * Resolve staff accessible class IDs for read-only staff calendar scoping.
     *
     * @return list<int>|null
     */
    protected function staffClassIds(TenantUser $user, ?int $academicYearId): ?array
    {
        $scope = app(StaffAccessScope::class);
        if ($scope->hasSchoolWideAcademicAccess($user)) {
            return null;
        }

        return $scope->accessibleClasses($user, $academicYearId)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveRange(Request $request): array
    {
        $start = $request->filled('start')
            ? Carbon::parse($request->input('start'))->startOfDay()
            : now()->startOfMonth();

        $end = $request->filled('end')
            ? Carbon::parse($request->input('end'))->startOfDay()
            : $start->copy()->endOfMonth();

        if ($end->lessThan($start)) {
            $end = $start->copy()->endOfMonth();
        }

        return [$start, $end];
    }

    /**
     * @return list<string>|null
     */
    protected function resolveCategories(Request $request): ?array
    {
        if (! $request->exists('categories')) {
            return null;
        }

        $raw = $request->input('categories');
        $list = is_array($raw)
            ? $raw
            : array_filter(explode(',', (string) $raw), static fn (string $v): bool => $v !== '');

        $valid = array_keys(SchoolEvent::categories());

        return array_values(array_intersect(array_map('strval', $list), $valid));
    }
}
