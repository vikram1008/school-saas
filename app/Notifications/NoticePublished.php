<?php

namespace App\Notifications;

use App\Models\Notice;
use App\Models\TenantUser;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NoticePublished extends Notification
{
    use Queueable;

    public function __construct(
        public Notice $notice
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'notice',
            'title' => 'Notice: '.$this->notice->title,
            'message' => Str::limit(strip_tags($this->notice->content), 120),
            'url' => $this->resolveUrl($notifiable),
            'icon' => 'tabler-speakerphone',
            'color' => 'primary',
            'notice_id' => $this->notice->id,
        ];
    }

    protected function resolveUrl(object $notifiable): string
    {
        if ($notifiable instanceof TenantUser && $notifiable->isParent()) {
            return route('tenant.parent-portal.notices').'#notice-'.$this->notice->id;
        }

        if ($notifiable instanceof TenantUser && $notifiable->isStudent()) {
            return route('tenant.student.notices').'#notice-'.$this->notice->id;
        }

        return route('tenant.notices.index');
    }
}
