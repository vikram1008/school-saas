<?php

namespace App\Notifications;

use App\Models\LeaveApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeaveStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public LeaveApplication $leave,
        public string $event   // 'new_application' | 'approved' | 'rejected'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $applicantName = $this->resolveApplicantName();
        $leaveType = $this->leave->leaveType?->localized('name', __('leave.notification.leave')) ?? __('leave.notification.leave');
        $fromDate = $this->leave->from_date->format('d M');
        $toDate = $this->leave->to_date->format('d M Y');

        return match ($this->event) {
            'new_application' => [
                'type' => 'leave_new',
                'title' => __('leave.notification.new_title'),
                'message' => __('leave.notification.new_message', [
                    'applicant' => $applicantName,
                    'type' => $leaveType,
                    'from' => $fromDate,
                    'to' => $toDate,
                    'duration' => trans_choice('leave.days', $this->leave->total_days, ['count' => $this->leave->total_days]),
                ]),
                'url' => route('tenant.leave.show', $this->leave->id),
                'icon' => 'tabler-calendar-plus',
                'color' => 'warning',
            ],
            'approved' => [
                'type' => 'leave_approved',
                'title' => __('leave.notification.approved_title'),
                'message' => __('leave.notification.approved_message', [
                    'type' => $leaveType,
                    'from' => $fromDate,
                    'to' => $toDate,
                ]),
                'url' => route('tenant.leave.show', $this->leave->id),
                'icon' => 'tabler-calendar-check',
                'color' => 'success',
            ],
            'rejected' => [
                'type' => 'leave_rejected',
                'title' => __('leave.notification.rejected_title'),
                'message' => __('leave.notification.rejected_message', [
                    'type' => $leaveType,
                    'from' => $fromDate,
                    'to' => $toDate,
                ]).($this->leave->rejection_reason
                    ? __('leave.notification.rejection_reason', ['reason' => $this->leave->rejection_reason])
                    : ''),
                'url' => route('tenant.leave.show', $this->leave->id),
                'icon' => 'tabler-calendar-x',
                'color' => 'danger',
            ],
            default => [
                'type' => 'leave_update',
                'title' => __('leave.notification.updated_title'),
                'message' => __('leave.notification.updated_message'),
                'url' => route('tenant.leave.show', $this->leave->id),
                'icon' => 'tabler-bell',
                'color' => 'info',
            ],
        };
    }

    private function resolveApplicantName(): string
    {
        if ($this->leave->applicant_type === 'student') {
            $profile = $this->leave->studentProfile;

            return $profile ? "{$profile->first_name} {$profile->last_name}" : __('leave.notification.student');
        }

        $profile = $this->leave->staffProfile;

        return $profile ? "{$profile->first_name} {$profile->last_name}" : __('leave.notification.staff');
    }
}
