<?php

namespace App\Notifications;

use App\Models\FeeCollection;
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
            'url' => route('tenant.fees.receipt', $this->collection->id),
            'icon' => 'tabler-receipt',
            'color' => 'success',
            'collection_id' => $this->collection->id,
            'receipt_number' => $this->collection->receipt_number,
        ];
    }
}
