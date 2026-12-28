<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CropOrderDetail;
use App\Models\CropOrder;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

class CropOrderPriceProposedNotification extends Notification
{
    public function __construct(public CropOrder $cropOrder, public User $actor, public bool $isFirst) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $total = Number::format((float) ($this->cropOrder->product_price_total + $this->cropOrder->delivery_fee_agreed), 0).' FCFA';

        return [
            'type' => 'crop_order_price_proposed',
            'title' => $this->isFirst ? 'Prix reçu' : 'Nouveau prix proposé',
            'message' => sprintf(
                '%s propose %s (produit + livraison) pour « %s ».',
                $this->actor->name,
                $total,
                $this->cropOrder->product_name,
            ),
            'url' => CropOrderDetail::getUrl(['cropOrder' => $this->cropOrder]),
        ];
    }
}
