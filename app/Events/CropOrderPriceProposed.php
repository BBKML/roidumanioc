<?php

namespace App\Events;

use App\Models\CropOrder;
use App\Models\User;

/**
 * Le producteur (`$actor`) soumet son prix + ses frais de livraison — visibles
 * IMMÉDIATEMENT de l'acheteur (§3, plus d'étape de validation admin). `$isFirst` distingue
 * la toute première soumission d'une resoumission après un refus de l'acheteur (§ CropOrder::
 * submitPriceProposal()) — seul le libellé change, la mécanique est identique.
 */
class CropOrderPriceProposed
{
    public function __construct(public CropOrder $cropOrder, public User $actor, public bool $isFirst) {}
}
