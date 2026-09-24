<?php

namespace App\Events;

use App\Models\CropOrder;
use App\Models\User;

/** L'acheteur (`$actor`) refuse le prix proposé — la commande revient au producteur. */
class CropOrderPriceRefused
{
    public function __construct(public CropOrder $cropOrder, public User $actor) {}
}
