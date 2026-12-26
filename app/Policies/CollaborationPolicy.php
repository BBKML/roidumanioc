<?php

namespace App\Policies;

use App\Models\Collaboration;
use App\Models\User;

/**
 * `view` reste couvert par le contournement admin habituel (consultation, §18/§19).
 * Les actions qui font agir une PARTIE (markReceived/cancel) en sont explicitement exclues
 * (AppServiceProvider::boot()) — jamais l'admin à la place d'un producteur/acheteur.
 * `markDisputed` reste le seul pouvoir propre à l'admin.
 */
class CollaborationPolicy
{
    public function view(User $user, Collaboration $collaboration): bool
    {
        return $collaboration->isParty($user);
    }

    public function markReceived(User $user, Collaboration $collaboration): bool
    {
        return $collaboration->canMarkReceivedBy($user);
    }

    public function cancel(User $user, Collaboration $collaboration): bool
    {
        return $collaboration->canBeCancelledBy($user);
    }

    public function markDisputed(User $user, Collaboration $collaboration): bool
    {
        return $collaboration->canBeDisputedBy($user);
    }

    public function resolveDispute(User $user, Collaboration $collaboration): bool
    {
        return $collaboration->canResolveDisputeBy($user);
    }
}
