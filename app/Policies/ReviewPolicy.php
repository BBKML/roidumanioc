<?php

namespace App\Policies;

use App\Models\Collaboration;
use App\Models\CropOrder;
use App\Models\User;

/**
 * `create` exclu du contournement admin (AppServiceProvider::boot()) — un administrateur
 * n'est jamais partie à une collaboration ni à une commande, il ne doit donc jamais
 * pouvoir déposer un avis. `$subject` : Collaboration (devis/négociation) OU CropOrder
 * (commande directe) — les deux exposent canBeReviewedBy() avec la même sémantique.
 */
class ReviewPolicy
{
    public function create(User $user, Collaboration|CropOrder $subject): bool
    {
        return $subject->canBeReviewedBy($user);
    }
}
