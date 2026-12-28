<?php

namespace App\Policies;

use App\Models\CropOrder;
use App\Models\User;

/**
 * `view` reste couvert par le contournement admin habituel (consultation). Toutes les
 * actions qui font agir une PARTIE (accept/refuse/submitPriceProposal/acceptPriceProposal/
 * refusePriceProposal/cancel/markDelivered/declarePayment/confirmPayment/contestPayment) en
 * sont explicitement exclues (AppServiceProvider::boot()) — jamais l'admin à la place d'un
 * producteur/acheteur. `markDisputed`/`resolveDispute` restent les seuls pouvoirs propres à
 * l'admin sur ce parcours (§7 — audit produit : « fonctionnement normal = admin aucune
 * intervention, problème/litige = admin intervention possible »).
 */
class CropOrderPolicy
{
    public function view(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->isParty($user);
    }

    public function accept(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canBeAcceptedBy($user);
    }

    public function refuse(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canBeRefusedBy($user);
    }

    public function cancel(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canBeCancelledBy($user);
    }

    public function submitPriceProposal(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canSubmitPriceProposalBy($user);
    }

    public function acceptPriceProposal(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canAcceptPriceProposalBy($user);
    }

    public function refusePriceProposal(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canRefusePriceProposalBy($user);
    }

    public function markDelivered(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canMarkDeliveredBy($user);
    }

    public function declarePayment(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canDeclarePaymentBy($user);
    }

    public function confirmPayment(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canRespondToPaymentBy($user);
    }

    public function contestPayment(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canRespondToPaymentBy($user);
    }

    public function markDisputed(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canBeDisputedBy($user);
    }

    public function resolveDispute(User $user, CropOrder $cropOrder): bool
    {
        return $cropOrder->canResolveDisputeBy($user);
    }
}
