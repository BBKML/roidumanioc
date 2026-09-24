<?php

namespace App\Events;

use App\Models\CropOrder;
use App\Models\CropOrderPayment;

/**
 * Toujours acheteur -> producteur (CropOrder::declarePayment() est réservée à l'acheteur),
 * même famille que CollaborationPaymentDeclared.
 */
class CropOrderPaymentDeclared
{
    public function __construct(public CropOrder $cropOrder, public CropOrderPayment $payment) {}
}
