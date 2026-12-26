<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CropOrderDetail;
use App\Models\CropOrder;
use Illuminate\Notifications\Notification;

/**
 * In-app via ce canal ; l'e-mail associé (fort enjeu, §24) est envoyé séparément par
 * App\Listeners\SendCropOrderPaymentDeclaredNotifications (classe Mail dédiée). Toujours
 * l'acheteur qui déclare, toujours le producteur qui est notifié (cf.
 * CropOrder::canDeclarePaymentBy).
 */
class CropOrderPaymentDeclaredNotification extends Notification
{
    public function __construct(public CropOrder $cropOrder) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'crop_order_payment_declared',
            'title' => 'Paiement déclaré',
            'message' => sprintf(
                "L'acheteur a déclaré un paiement pour la commande « %s ». Vérifiez et confirmez la réception.",
                $this->cropOrder->product_name,
            ),
            'url' => CropOrderDetail::getUrl(['cropOrder' => $this->cropOrder]),
        ];
    }
}
