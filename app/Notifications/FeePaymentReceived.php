<?php

namespace App\Notifications;

use App\Models\FeeCollection;
use App\Models\TenantUser;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FeePaymentReceived extends Notification
{
    use Queueable;

    public function __construct(
        public FeeCollection $collection
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $studentName = $this->collection->student?->full_name ?? 'Student';
        $amount = number_format($this->collection->total_amount, 2);

        return [
            'type' => 'fee_payment',
            'title' => 'Fee Payment Received',
            'message' => "Payment of ₹{$amount} received for {$studentName} (Receipt: {$this->collection->receipt_number}).",
            'url' => $this->resolveUrl($notifiable),
            'icon' => 'tabler-receipt',
            'color' => 'success',
            'collection_id' => $this->collection->id,
            'receipt_number' => $this->collection->receipt_number,
        ];
    }

    protected function resolveUrl(object $notifiable): string
    {
        if ($notifiable instanceof TenantUser && $notifiable->isParent()) {
            return route('tenant.parent-portal.fee-receipt', [
                $this->collection->student_profile_id,
                $this->collection->id,
            ]);
        }

        if ($notifiable instanceof TenantUser && $notifiable->isStudent()) {
            return route('tenant.student.fee-receipt', $this->collection->id);
        }

        return route('tenant.fees.receipt', $this->collection->id);
    }
}
