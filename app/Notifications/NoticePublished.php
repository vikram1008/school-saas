<?php

namespace App\Notifications;

use App\Models\Notice;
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
            'url' => route('tenant.notices.index'),
            'icon' => 'tabler-speakerphone',
            'color' => 'primary',
            'notice_id' => $this->notice->id,
        ];
    }
}
