<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CropOrderDetail;
use App\Models\CropOrder;
use Illuminate\Notifications\Notification;

/** In-app seulement (pas fort enjeu comme un prix accepté/une commande créée — le producteur n'a qu'à resoumettre un prix). */
class CropOrderPriceRefusedNotification extends Notification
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
            'type' => 'crop_order_price_refused',
            'title' => 'Prix refusé',
            'message' => sprintf(
                "L'acheteur a refusé le prix proposé pour « %s ». Vous pouvez soumettre un nouveau prix.",
                $this->cropOrder->product_name,
            ),
            'url' => CropOrderDetail::getUrl(['cropOrder' => $this->cropOrder]),
        ];
    }
}
