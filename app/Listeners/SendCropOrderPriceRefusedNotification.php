<?php

namespace App\Listeners;

use App\Events\CropOrderPriceRefused;
use App\Notifications\CropOrderPriceRefusedNotification;

class SendCropOrderPriceRefusedNotification
{
    public function handle(CropOrderPriceRefused $event): void
    {
        $event->cropOrder->otherParty($event->actor)
            ->notify(new CropOrderPriceRefusedNotification($event->cropOrder));
    }
}
