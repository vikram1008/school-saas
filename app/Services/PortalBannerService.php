<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\PortalBanner;
use App\Models\PortalBannerSetting;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use App\Support\LocaleManager;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PortalBannerService
{
    public function __construct(
        protected StaffAccessScope $staffAccessScope
    ) {}

    public function schoolTimezone(): string
    {
        return 'Asia/Kolkata';
    }

    public function nowInSchoolTimezone(): Carbon
    {
        return Carbon::now($this->schoolTimezone());
    }

    /**
     * Parse a school-local date + optional time string into app-timezone Carbon for storage.
     */
    public function parseLocalDateTime(?string $date, ?string $time, bool $endOfDayWhenTimeEmpty = false): ?Carbon
    {
        if (! $date) {
            return null;
        }

        $resolvedTime = $time ?: ($endOfDayWhenTimeEmpty ? '23:59:59' : '00:00:00');
        if (strlen($resolvedTime) === 5) {
            $resolvedTime .= $endOfDayWhenTimeEmpty ? ':59' : ':00';
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$resolvedTime}", $this->schoolTimezone())
            ->timezone(config('app.timezone', 'UTC'));
    }

    /**
     * Active banner payload collection for Student Portal Dashboard.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getActiveBannersForStudent(StudentProfile $student): Collection
    {
        if (! $this->isModuleEnabled()) {
            return collect();
        }

        $now = $this->nowInSchoolTimezone();
        $banners = $this->fetchCurrentlyActiveBanners($now)
            ->filter(fn (PortalBanner $banner): bool => $banner->matchesStudent($student))
            ->values();

        $cards = collect();
        $settings = PortalBannerSetting::current();

        if ($settings->student_birthday_enabled && $this->isBirthdayToday($student->date_of_birth, $now)) {
            $cards->push($this->buildStudentBirthdayCard($student, $settings, 'student'));
        }

        return $this->mergeAndSortCards($cards, $banners);
    }

    /**
     * Active banner payload collection for Parent Portal Dashboard.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getActiveBannersForParent(ParentProfile $parent): Collection
    {
        if (! $this->isModuleEnabled()) {
            return collect();
        }

        $now = $this->nowInSchoolTimezone();
        $banners = $this->fetchCurrentlyActiveBanners($now)
            ->filter(fn (PortalBanner $banner): bool => $banner->matchesParent($parent))
            ->values();

        $cards = collect();
        $settings = PortalBannerSetting::current();

        if ($settings->parent_child_birthday_enabled) {
            $children = $parent->relationLoaded('students')
                ? $parent->students
                : $parent->students()->get();

            foreach ($children as $child) {
                if ($this->isBirthdayToday($child->date_of_birth, $now)) {
                    $cards->push($this->buildStudentBirthdayCard($child, $settings, 'parent'));
                }
            }
        }

        return $this->mergeAndSortCards($cards, $banners);
    }

    /**
     * Active banner payload collection for Staff Portal Dashboard.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getActiveBannersForStaff(TenantUser $user, ?StaffProfile $staffProfile = null): Collection
    {
        if (! $this->isModuleEnabled()) {
            return collect();
        }

        $now = $this->nowInSchoolTimezone();
        $activeYearId = AcademicYear::active()?->id;

        if ($staffProfile === null) {
            $staffProfile = StaffProfile::where('user_id', $user->id)->first();
        }

        $teachingScope = $this->staffAccessScope->academicTeachingScope($user, $activeYearId);
        $assignedClassIds = $teachingScope['class_ids'] ?? [];
        $assignedSectionIds = $teachingScope['section_ids'] ?? [];

        $banners = $this->fetchCurrentlyActiveBanners($now)
            ->filter(fn (PortalBanner $banner): bool => $banner->matchesStaff(
                $user,
                $staffProfile,
                $assignedClassIds,
                $assignedSectionIds
            ))
            ->values();

        $cards = collect();
        $settings = PortalBannerSetting::current();

        if ($settings->staff_birthday_enabled && $staffProfile && $this->isBirthdayToday($staffProfile->date_of_birth, $now)) {
            $cards->push($this->buildStaffBirthdayCard($staffProfile, $settings));
        }

        return $this->mergeAndSortCards($cards, $banners);
    }

    public function isBirthdayToday(?CarbonInterface $dob, ?CarbonInterface $now = null): bool
    {
        if ($dob === null) {
            return false;
        }

        $reference = $now ?? $this->nowInSchoolTimezone();

        return $dob->month === $reference->month && $dob->day === $reference->day;
    }

    /**
     * @return Collection<int, PortalBanner>
     */
    protected function fetchCurrentlyActiveBanners(CarbonInterface $now): Collection
    {
        return PortalBanner::query()
            ->with('targets')
            ->currentlyActive($now)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $birthdayCards
     * @param  Collection<int, PortalBanner>  $banners
     * @return Collection<int, array<string, mixed>>
     */
    protected function mergeAndSortCards(Collection $birthdayCards, Collection $banners): Collection
    {
        $mappedBanners = $banners->map(fn (PortalBanner $banner): array => $this->serializeBannerCard($banner));

        return $mappedBanners
            ->concat($birthdayCards)
            ->sortByDesc(static fn (array $card): int => (int) ($card['sort_weight'] ?? 0))
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeBannerCard(PortalBanner $banner): array
    {
        $categoryMeta = $banner->categoryMeta();
        $themeMeta = $banner->themeMeta();

        $sortWeight = match ($banner->category) {
            PortalBanner::CATEGORY_EMERGENCY => 10000 + $banner->priority,
            PortalBanner::CATEGORY_OCCASION => 4000 + $banner->priority,
            PortalBanner::CATEGORY_ANNOUNCEMENT => 3000 + $banner->priority,
            default => 1000 + $banner->priority,
        };

        $tz = $this->schoolTimezone();

        return [
            'key' => 'banner-'.$banner->id.'-'.($banner->updated_at?->timestamp ?? 0),
            'is_birthday' => false,
            'is_emergency' => $banner->category === PortalBanner::CATEGORY_EMERGENCY,
            'category' => $banner->category,
            'category_label' => $categoryMeta['label'],
            'badge_color' => $categoryMeta['color'],
            'title' => $banner->localized('title', $banner->title),
            'message' => $banner->localized('message', (string) ($banner->message ?? '')),
            'cta_label' => $banner->cta_label ? $banner->localized('cta_label', $banner->cta_label) : null,
            'cta_url' => $banner->cta_url,
            'display_mode' => $banner->display_mode,
            'image_url' => $banner->display_mode === PortalBanner::DISPLAY_IMAGE ? $banner->imageUrl() : null,
            'theme' => $themeMeta,
            'icon' => $banner->resolvedIcon(),
            'is_dismissible' => $banner->category !== PortalBanner::CATEGORY_EMERGENCY && $banner->is_dismissible,
            'expires_label' => $banner->expires_at
                ? $banner->expires_at->copy()->timezone($tz)->format('d M Y, h:i A')
                : __('banners.labels.permanent'),
            'sort_weight' => $sortWeight,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildStudentBirthdayCard(StudentProfile $student, PortalBannerSetting $settings, string $viewer): array
    {
        $themes = PortalBanner::themes();
        $theme = $themes[$settings->birthday_theme] ?? $themes['gold'];

        $studentName = LocaleManager::usesHindiColumns()
            ? trim(($student->first_name_hi ?: $student->first_name).' '.($student->last_name_hi ?: $student->last_name))
            : trim($student->first_name.' '.$student->last_name);

        $firstName = LocaleManager::usesHindiColumns()
            ? ($student->first_name_hi ?: $student->first_name)
            : $student->first_name;

        $defaultTitle = $viewer === 'parent'
            ? __('banners.birthday.parent_title', ['name' => $studentName])
            : __('banners.birthday.student_title', ['name' => $firstName]);

        $defaultMessage = $viewer === 'parent'
            ? __('banners.birthday.parent_message', ['name' => $studentName, 'school' => tenant('school_name') ?? config('app.name')])
            : __('banners.birthday.student_message', ['name' => $firstName, 'school' => tenant('school_name') ?? config('app.name')]);

        $customTitle = $settings->localized('student_birthday_title');
        $customMessage = $settings->localized('student_birthday_message');

        $title = $viewer === 'student' && $customTitle !== ''
            ? str_replace(':name', $firstName, $customTitle)
            : $defaultTitle;

        $message = $viewer === 'student' && $customMessage !== ''
            ? str_replace(':name', $firstName, $customMessage)
            : $defaultMessage;

        return [
            'key' => 'birthday-student-'.$student->id.'-'.now($this->schoolTimezone())->toDateString(),
            'is_birthday' => true,
            'is_emergency' => false,
            'category' => 'birthday',
            'category_label' => __('banners.birthday.badge'),
            'badge_color' => 'warning',
            'title' => $title,
            'message' => $message,
            'cta_label' => null,
            'cta_url' => null,
            'display_mode' => PortalBanner::DISPLAY_THEME,
            'image_url' => null,
            'theme' => $theme,
            'icon' => 'tabler-cake',
            'is_dismissible' => true,
            'expires_label' => __('banners.birthday.today_only'),
            'sort_weight' => 8000,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildStaffBirthdayCard(StaffProfile $staff, PortalBannerSetting $settings): array
    {
        $themes = PortalBanner::themes();
        $theme = $themes[$settings->birthday_theme] ?? $themes['gold'];

        $firstName = LocaleManager::usesHindiColumns()
            ? ($staff->first_name_hi ?: $staff->first_name)
            : $staff->first_name;

        $customTitle = $settings->localized('staff_birthday_title');
        $customMessage = $settings->localized('staff_birthday_message');

        $title = $customTitle !== ''
            ? str_replace(':name', $firstName, $customTitle)
            : __('banners.birthday.staff_title', ['name' => $firstName]);

        $message = $customMessage !== ''
            ? str_replace(':name', $firstName, $customMessage)
            : __('banners.birthday.staff_message', ['name' => $firstName, 'school' => tenant('school_name') ?? config('app.name')]);

        return [
            'key' => 'birthday-staff-'.$staff->id.'-'.now($this->schoolTimezone())->toDateString(),
            'is_birthday' => true,
            'is_emergency' => false,
            'category' => 'birthday',
            'category_label' => __('banners.birthday.badge'),
            'badge_color' => 'warning',
            'title' => $title,
            'message' => $message,
            'cta_label' => null,
            'cta_url' => null,
            'display_mode' => PortalBanner::DISPLAY_THEME,
            'image_url' => null,
            'theme' => $theme,
            'icon' => 'tabler-cake',
            'is_dismissible' => true,
            'expires_label' => __('banners.birthday.today_only'),
            'sort_weight' => 8000,
        ];
    }

    protected function isModuleEnabled(): bool
    {
        $school = function_exists('tenant') ? tenant() : null;

        return ! $school || $school->hasModule('portal_banners');
    }
}
