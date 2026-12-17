<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\TenantAuthorization;
use App\Http\Requests\Tenant\SavePortalBannerRequest;
use App\Http\Requests\Tenant\UpdateBirthdaySettingsRequest;
use App\Models\AcademicYear;
use App\Models\PortalBanner;
use App\Models\PortalBannerSetting;
use App\Models\PortalBannerTarget;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Services\ActivityLogger;
use App\Services\PortalBannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PortalBannerController extends Controller
{
    use TenantAuthorization;

    public function __construct(
        protected PortalBannerService $bannerService
    ) {}

    public function index(Request $request): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_banners');

        $tz = $this->bannerService->schoolTimezone();
        $now = $this->bannerService->nowInSchoolTimezone();
        $activeYear = AcademicYear::active();

        $allBanners = PortalBanner::query()
            ->with(['targets', 'creator'])
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $statusCounts = [
            'all' => $allBanners->count(),
            PortalBanner::STATUS_ACTIVE => 0,
            PortalBanner::STATUS_SCHEDULED => 0,
            PortalBanner::STATUS_EXPIRED => 0,
            PortalBanner::STATUS_DRAFT => 0,
        ];

        foreach ($allBanners as $banner) {
            $status = $banner->lifecycleStatus($now);
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;
        }

        $statusFilter = $request->string('status')->toString();
        $categoryFilter = $request->string('category')->toString();
        $portalFilter = $request->string('portal')->toString();

        $banners = $allBanners->filter(function (PortalBanner $banner) use ($now, $statusFilter, $categoryFilter, $portalFilter): bool {
            if ($statusFilter !== '' && $statusFilter !== 'all' && $banner->lifecycleStatus($now) !== $statusFilter) {
                return false;
            }
            if ($categoryFilter !== '' && $banner->category !== $categoryFilter) {
                return false;
            }
            if ($portalFilter !== '' && ! $banner->supportsPortal($portalFilter)) {
                return false;
            }

            return true;
        })->values();

        $classes = SchoolClass::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('order')
            ->get(['id', 'name']);

        $sections = Section::query()
            ->with('class:id,name')
            ->when($activeYear, fn ($q) => $q->whereHas('class', fn ($cq) => $cq->where('academic_year_id', $activeYear->id)))
            ->get(['id', 'class_id', 'name']);

        $students = StudentProfile::query()
            ->where('status', 'active')
            ->get(['id', 'first_name', 'last_name', 'admission_number']);

        $staffMembers = StaffProfile::query()
            ->where('status', 'active')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        $birthdaySettings = PortalBannerSetting::current();

        $todayStudentBirthdaysCount = StudentProfile::query()
            ->where('status', 'active')
            ->whereNotNull('date_of_birth')
            ->get(['id', 'date_of_birth'])
            ->filter(fn (StudentProfile $student): bool => $this->bannerService->isBirthdayToday($student->date_of_birth, $now))
            ->count();

        $todayStaffBirthdaysCount = StaffProfile::query()
            ->where('status', 'active')
            ->whereNotNull('date_of_birth')
            ->get(['id', 'date_of_birth'])
            ->filter(fn (StaffProfile $staff): bool => $this->bannerService->isBirthdayToday($staff->date_of_birth, $now))
            ->count();

        return view('tenant.banners.index', [
            'banners' => $banners,
            'statusCounts' => $statusCounts,
            'statusFilter' => $statusFilter ?: 'all',
            'categoryFilter' => $categoryFilter,
            'portalFilter' => $portalFilter,
            'categories' => PortalBanner::categories(),
            'portals' => PortalBanner::portals(),
            'scopes' => PortalBanner::scopes(),
            'themes' => PortalBanner::themes(),
            'classNamesById' => $classes->pluck('name', 'id'),
            'sectionNamesById' => $sections->mapWithKeys(fn (Section $section): array => [
                $section->id => trim(($section->class?->name ?? '').' - '.$section->name),
            ]),
            'studentNamesById' => $students->mapWithKeys(fn (StudentProfile $student): array => [
                $student->id => trim($student->first_name.' '.$student->last_name).' ('.$student->admission_number.')',
            ]),
            'staffNamesById' => $staffMembers->mapWithKeys(fn (StaffProfile $staff): array => [
                $staff->id => trim($staff->first_name.' '.$staff->last_name).($staff->employee_code ? ' ('.$staff->employee_code.')' : ''),
            ]),
            'birthdaySettings' => $birthdaySettings,
            'todayStudentBirthdaysCount' => $todayStudentBirthdaysCount,
            'todayStaffBirthdaysCount' => $todayStaffBirthdaysCount,
            'timezone' => $tz,
            'nowInTimezone' => $now,
        ]);
    }

    public function create(): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_banners');

        return view('tenant.banners.create', $this->formViewData());
    }

    public function edit(PortalBanner $portalBanner): View
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_banners');

        $portalBanner->load('targets');

        return view('tenant.banners.edit', $this->formViewData($portalBanner));
    }

    public function store(SavePortalBannerRequest $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $validated = $request->validated();

        $banner = DB::connection('tenant')->transaction(function () use ($request, $validated, $user): PortalBanner {
            $imagePath = null;
            if ($request->hasFile('banner_image')) {
                $imagePath = $request->file('banner_image')->store('portal-banners', 'public');
            }

            $banner = PortalBanner::create($this->buildAttributes($validated, $user->id, $imagePath));
            $this->syncTargets($banner, $validated);

            return $banner;
        });

        ActivityLogger::log(
            action: 'portal_banner_created',
            description: "Portal banner created: {$banner->title}",
            subject: $banner,
            properties: [
                'banner_id' => $banner->id,
                'category' => $banner->category,
                'portals' => $banner->portal_audiences,
                'target_scope' => $banner->target_scope,
            ]
        );

        return redirect()
            ->route('tenant.banners.index')
            ->with('success', __('banners.messages.created'));
    }

    public function update(SavePortalBannerRequest $request, PortalBanner $portalBanner): RedirectResponse
    {
        $user = $this->tenantUser();
        $validated = $request->validated();

        DB::connection('tenant')->transaction(function () use ($request, $validated, $portalBanner, $user): void {
            $imagePath = $portalBanner->image_path;

            if ($request->boolean('remove_image') && $imagePath) {
                Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }

            if ($request->hasFile('banner_image')) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('banner_image')->store('portal-banners', 'public');
            }

            $attributes = $this->buildAttributes($validated, $user->id, $imagePath, isUpdate: true);
            $portalBanner->update($attributes);
            $this->syncTargets($portalBanner, $validated);
        });

        ActivityLogger::log(
            action: 'portal_banner_updated',
            description: "Portal banner updated: {$portalBanner->title}",
            subject: $portalBanner,
            properties: [
                'banner_id' => $portalBanner->id,
                'category' => $portalBanner->category,
                'is_published' => $portalBanner->is_published,
            ]
        );

        return redirect()
            ->route('tenant.banners.index')
            ->with('success', __('banners.messages.updated'));
    }

    public function togglePublish(PortalBanner $portalBanner): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_banners');

        $portalBanner->update([
            'is_published' => ! $portalBanner->is_published,
            'updated_by' => $user->id,
        ]);

        ActivityLogger::log(
            action: 'portal_banner_toggled',
            description: ($portalBanner->is_published ? 'Published' : 'Unpublished')." portal banner: {$portalBanner->title}",
            subject: $portalBanner,
            properties: ['is_published' => $portalBanner->is_published]
        );

        return redirect()
            ->route('tenant.banners.index')
            ->with('success', $portalBanner->is_published ? __('banners.messages.published') : __('banners.messages.unpublished'));
    }

    public function destroy(PortalBanner $portalBanner): RedirectResponse
    {
        $user = $this->tenantUser();
        $user->authorizePermission('can_manage_banners');

        ActivityLogger::log(
            action: 'portal_banner_deleted',
            description: "Portal banner deleted: {$portalBanner->title}",
            subject: $portalBanner,
            properties: ['title' => $portalBanner->title]
        );

        if ($portalBanner->image_path) {
            Storage::disk('public')->delete($portalBanner->image_path);
        }

        $portalBanner->delete();

        return redirect()
            ->route('tenant.banners.index')
            ->with('success', __('banners.messages.deleted'));
    }

    public function updateBirthdaySettings(UpdateBirthdaySettingsRequest $request): RedirectResponse
    {
        $user = $this->tenantUser();
        $validated = $request->validated();

        $settings = PortalBannerSetting::current();
        $settings->update(array_merge($validated, [
            'updated_by' => $user->id,
        ]));

        ActivityLogger::log(
            action: 'portal_banner_birthday_settings_updated',
            description: 'Updated automated student & staff birthday banner settings',
            subject: $settings,
            properties: [
                'student_birthday_enabled' => $settings->student_birthday_enabled,
                'parent_child_birthday_enabled' => $settings->parent_child_birthday_enabled,
                'staff_birthday_enabled' => $settings->staff_birthday_enabled,
            ]
        );

        return redirect()
            ->route('tenant.banners.index')
            ->with('success', __('banners.messages.birthday_saved'));
    }

    /**
     * Shared metadata and target lists for the Create/Edit Banner workspace pages.
     *
     * @return array<string, mixed>
     */
    protected function formViewData(?PortalBanner $banner = null): array
    {
        $activeYear = AcademicYear::active();

        $classes = SchoolClass::query()
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->orderBy('order')
            ->get(['id', 'name']);

        $sections = Section::query()
            ->with('class:id,name')
            ->when($activeYear, fn ($q) => $q->whereHas('class', fn ($cq) => $cq->where('academic_year_id', $activeYear->id)))
            ->orderBy('class_id')
            ->orderBy('name')
            ->get(['id', 'class_id', 'name']);

        $students = StudentProfile::query()
            ->with(['class:id,name', 'section:id,name'])
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'admission_number', 'class_id', 'section_id']);

        $staffMembers = StaffProfile::query()
            ->with('user:id,role')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get(['id', 'user_id', 'first_name', 'last_name', 'employee_code', 'designation']);

        return [
            'banner' => $banner,
            'categories' => PortalBanner::categories(),
            'portals' => PortalBanner::portals(),
            'scopes' => PortalBanner::scopes(),
            'themes' => PortalBanner::themes(),
            'icons' => PortalBanner::iconChoices(),
            'staffRoles' => TenantUser::STAFF_ROLES,
            'classes' => $classes,
            'sections' => $sections,
            'students' => $students,
            'staffMembers' => $staffMembers,
            'timezone' => $this->bannerService->schoolTimezone(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function buildAttributes(array $validated, int $userId, ?string $imagePath, bool $isUpdate = false): array
    {
        $startsAt = $this->bannerService->parseLocalDateTime(
            $validated['start_date'] ?? null,
            $validated['start_time'] ?? null,
            endOfDayWhenTimeEmpty: false
        );

        $expiresAt = ! empty($validated['is_permanent'])
            ? null
            : $this->bannerService->parseLocalDateTime(
                $validated['end_date'] ?? null,
                $validated['end_time'] ?? null,
                endOfDayWhenTimeEmpty: true
            );

        $scope = $validated['target_scope'];
        $displayMode = $validated['display_mode'];
        if ($displayMode === PortalBanner::DISPLAY_IMAGE && ! $imagePath) {
            $displayMode = PortalBanner::DISPLAY_THEME;
        }

        $attributes = [
            'academic_year_id' => AcademicYear::active()?->id,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'title_hi' => $validated['title_hi'] ?? null,
            'message' => $validated['message'] ?? null,
            'message_hi' => $validated['message_hi'] ?? null,
            'cta_label' => $validated['cta_label'] ?? null,
            'cta_label_hi' => $validated['cta_label_hi'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'display_mode' => $displayMode,
            'theme_preset' => $validated['theme_preset'],
            'icon' => $validated['icon'] ?? null,
            'image_path' => $imagePath,
            'portal_audiences' => array_values(array_unique($validated['portal_audiences'])),
            'target_scope' => $scope,
            'target_staff_roles' => $scope === PortalBanner::SCOPE_STAFF_ROLES
                ? array_values(array_unique($validated['target_staff_roles'] ?? []))
                : null,
            'is_dismissible' => (bool) $validated['is_dismissible'],
            'priority' => (int) $validated['priority'],
            'is_published' => (bool) $validated['is_published'],
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'updated_by' => $userId,
        ];

        if (! $isUpdate) {
            $attributes['created_by'] = $userId;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function syncTargets(PortalBanner $banner, array $validated): void
    {
        $banner->targets()->delete();

        $rows = match ($validated['target_scope']) {
            PortalBanner::SCOPE_CLASSES => collect($validated['target_class_ids'] ?? [])
                ->map(fn (mixed $id): array => ['target_type' => PortalBannerTarget::TYPE_CLASS, 'target_id' => (int) $id]),
            PortalBanner::SCOPE_SECTIONS => collect($validated['target_section_ids'] ?? [])
                ->map(fn (mixed $id): array => ['target_type' => PortalBannerTarget::TYPE_SECTION, 'target_id' => (int) $id]),
            PortalBanner::SCOPE_STUDENTS => collect($validated['target_student_ids'] ?? [])
                ->map(fn (mixed $id): array => ['target_type' => PortalBannerTarget::TYPE_STUDENT, 'target_id' => (int) $id]),
            PortalBanner::SCOPE_STAFF_MEMBERS => collect($validated['target_staff_ids'] ?? [])
                ->map(fn (mixed $id): array => ['target_type' => PortalBannerTarget::TYPE_STAFF, 'target_id' => (int) $id]),
            default => collect(),
        };

        if ($rows->isNotEmpty()) {
            $banner->targets()->createMany($rows->unique(fn (array $row): string => $row['target_type'].':'.$row['target_id'])->values()->all());
        }
    }
}
