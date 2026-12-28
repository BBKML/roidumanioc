<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\MyPayments;
use App\Filament\Espace\Pages\Orders;
use App\Models\Payment;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Paiement refusé par l'équipe — in-app (cloche), en plus de l'e-mail. */
class PaymentRejectedNotification extends Notification
{
    public function __construct(public Payment $payment) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $reason = $this->payment->rejection_reason
            ? ' Motif : '.Str::limit($this->payment->rejection_reason, 140)
            : '';

        return [
            'type' => 'payment_rejected',
            'title' => 'Paiement non validé',
            'message' => sprintf('Nous n\'avons pas pu confirmer votre paiement %s pour « %s ».', $this->payment->reference, $this->payment->label).$reason,
            'url' => $this->payment->enrollment_id ? MyPayments::getUrl() : Orders::getUrl(),
        ];
    }
}
