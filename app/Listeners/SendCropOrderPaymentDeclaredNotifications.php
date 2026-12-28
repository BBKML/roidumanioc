<?php

namespace App\Listeners;

use App\Events\CropOrderPaymentDeclared;
use App\Mail\CropOrderPaymentDeclaredMail;
use App\Notifications\CropOrderPaymentDeclaredNotification;
use Illuminate\Support\Facades\Mail;

/**
 * « Paiement déclaré » (§24, fort enjeu) : in-app + e-mail, jamais bloquant. Toujours
 * l'acheteur qui déclare, toujours le producteur qui est notifié — même patron que
 * SendCollaborationPaymentDeclaredNotifications.
 */
class SendCropOrderPaymentDeclaredNotifications
{
    public function handle(CropOrderPaymentDeclared $event): void
    {
        $recipient = $event->cropOrder->producerProfile->user;

        $recipient->notify(new CropOrderPaymentDeclaredNotification($event->cropOrder));

        if (! $recipient->email) {
            return;
        }

        try {
            Mail::to($recipient->email)->send(new CropOrderPaymentDeclaredMail($event->cropOrder));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
