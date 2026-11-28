<?php

namespace App\Notifications;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class NewContactEnquiry extends Notification
{
    use Queueable;

    public function __construct(
        public ContactEnquiry $enquiry
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'contact_enquiry',
            'title' => 'New Website Enquiry: '.$this->enquiry->subject,
            'message' => "{$this->enquiry->name} ({$this->enquiry->phone}) — ".Str::limit($this->enquiry->message, 100),
            'url' => Route::has('tenant.enquiries.index')
                ? route('tenant.enquiries.index')
                : route('tenant.dashboard'),
            'icon' => 'tabler-mail-opened',
            'color' => 'info',
            'enquiry_id' => $this->enquiry->id,
        ];
    }
}
