<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use App\Models\LeaveApplication;
use App\Models\ParentProfile;
use App\Models\Section;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $user = Auth::guard('tenant')->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();

        return view('tenant.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(string $notificationId): RedirectResponse|JsonResponse
    {
        /** @var TenantUser $user */
        $user = Auth::guard('tenant')->user();
        $notification = $user->notifications()->find($notificationId);

        if ($notification) {
            $notification->markAsRead();
        }

        $url = $this->resolveNotificationUrl($user, $notification);

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'url' => $url]);
        }

        return redirect($url);
    }

    public function markAllRead(): RedirectResponse
    {
        Auth::guard('tenant')->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    protected function resolveNotificationUrl(TenantUser $user, ?DatabaseNotification $notification): string
    {
        if (! $notification) {
            return route('tenant.notifications.index');
        }

        $data = is_array($notification->data) ? $notification->data : [];
        $storedUrl = is_string($data['url'] ?? null) ? $data['url'] : null;
        $type = $data['type'] ?? null;

        if ($type === 'fee_payment' || ($storedUrl !== null && str_contains($storedUrl, '/fees/collections/receipt/'))) {
            return $this->resolveFeePaymentUrl($user, $data, $storedUrl);
        }

        if ($type === 'notice' || ($storedUrl !== null && preg_match('#/notices(?:$|[/?\#])#', $storedUrl) === 1)) {
            return $this->resolveNoticeUrl($user, $data, $storedUrl);
        }

        if (str_starts_with((string) $type, 'leave_') || ($storedUrl !== null && preg_match('#/leave/(\d+)#', $storedUrl) === 1)) {
            return $this->resolveLeaveUrl($user, $storedUrl);
        }

        return $storedUrl ?: route('tenant.notifications.index');
    }

    /**
     * Ensure fee receipt notifications always open the caller's authorized portal route,
     * including legacy notifications stored before role-aware URLs were added.
     *
     * @param  array<string, mixed>  $data
     */
    protected function resolveFeePaymentUrl(TenantUser $user, array $data, ?string $storedUrl): string
    {
        $collectionId = $data['collection_id'] ?? null;
        if (! $collectionId && $storedUrl && preg_match('#/fees/collections/receipt/(\d+)#', $storedUrl, $matches) === 1) {
            $collectionId = (int) $matches[1];
        }

        if ($user->isParent()) {
            $collection = $collectionId ? FeeCollection::find($collectionId) : null;

            if ($collection) {
                $ownsStudent = ParentProfile::where('user_id', $user->id)
                    ->whereHas('students', fn ($q) => $q->where('student_profiles.id', $collection->student_profile_id))
                    ->exists();

                if ($ownsStudent) {
                    return route('tenant.parent-portal.fee-receipt', [
                        $collection->student_profile_id,
                        $collection->id,
                    ]);
                }
            }

            return route('tenant.parent-portal.dashboard');
        }

        if ($user->isStudent()) {
            return $collectionId
                ? route('tenant.student.fee-receipt', $collectionId)
                : route('tenant.student.fees');
        }

        if (Helpers::hasModule('fees') && $user->hasAnyPermission('can_view_fee_reports', 'can_collect_fees')) {
            return $collectionId
                ? route('tenant.fees.receipt', $collectionId)
                : route('tenant.fees.collections.index');
        }

        return route('tenant.notifications.index');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveNoticeUrl(TenantUser $user, array $data, ?string $storedUrl): string
    {
        $anchor = ! empty($data['notice_id']) ? '#notice-'.$data['notice_id'] : '';

        if ($user->isParent()) {
            return route('tenant.parent-portal.notices').$anchor;
        }

        if ($user->isStudent()) {
            return route('tenant.student.notices').$anchor;
        }

        if (Helpers::hasModule('notices') && $user->hasAnyPermission('can_view_notices', 'can_post_notices')) {
            return route('tenant.notices.index').$anchor;
        }

        return route('tenant.notifications.index');
    }

    protected function resolveLeaveUrl(TenantUser $user, ?string $storedUrl): string
    {
        if (! Helpers::hasModule('leave')) {
            return route('tenant.notifications.index');
        }

        $leaveId = null;
        if ($storedUrl && preg_match('#/leave/(\d+)#', $storedUrl, $matches) === 1) {
            $leaveId = (int) $matches[1];
        }

        $leave = $leaveId ? LeaveApplication::find($leaveId) : null;
        if (! $leave) {
            return route('tenant.leave.index');
        }

        if ($user->isSchoolAdmin() || $leave->user_id === $user->id) {
            return route('tenant.leave.show', $leave->id);
        }

        if ($user->isStaff() && $user->hasPermission('can_approve_student_leave') && $leave->applicant_type === 'student') {
            $sectionIds = Section::where('class_teacher_id', $user->id)->pluck('id');
            if ($sectionIds->isNotEmpty() && StudentProfile::whereIn('section_id', $sectionIds)->where('id', $leave->applicant_id)->exists()) {
                return route('tenant.leave.show', $leave->id);
            }
        }

        if ($user->isParent() && $leave->applicant_type === 'student') {
            $ownsStudent = ParentProfile::where('user_id', $user->id)
                ->whereHas('students', fn ($q) => $q->where('student_profiles.id', $leave->applicant_id))
                ->exists();

            if ($ownsStudent) {
                return route('tenant.leave.show', $leave->id);
            }
        }

        return route('tenant.leave.index');
    }
}
