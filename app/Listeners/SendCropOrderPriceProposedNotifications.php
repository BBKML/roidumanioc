<?php

namespace App\Listeners;

use App\Events\CropOrderPriceProposed;
use App\Mail\CropOrderPriceProposedMail;
use App\Notifications\CropOrderPriceProposedNotification;
use Illuminate\Support\Facades\Mail;

/** Un montant réel est en jeu — fort enjeu, l'acheteur doit agir (in-app + e-mail). */
class SendCropOrderPriceProposedNotifications
{
    public function handle(CropOrderPriceProposed $event): void
    {
        $recipient = $event->cropOrder->buyerProfile->user;

        $recipient->notify(new CropOrderPriceProposedNotification($event->cropOrder, $event->actor, $event->isFirst));

        if (! $recipient->email) {
            return;
        }

        try {
            Mail::to($recipient->email)->send(new CropOrderPriceProposedMail($event->cropOrder, $event->actor, $event->isFirst));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
