<?php

namespace App\Actions;

use App\Models\ConnectionRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * « Accepter » une demande de mise en relation — partagé par l'ancien espace
 * (`Connect\Show`) et « Mon espace » (Filament).
 *
 * Accepter puis passer en négociation se font en un seul geste (les deux transitions du
 * modèle restent distinctes et journalisées chacune). Si le demandeur avait indiqué sa
 * quantité / son prix dès le premier contact (`initial_proposal_terms`), on va jusqu'au
 * bout : ces termes deviennent une vraie proposition dans le fil, au nom du demandeur, puis
 * la collaboration est confirmée au nom de celui qui accepte — accepter des termes déjà sur
 * la table veut dire être d'accord avec. `confirmCollaboration()` reste gardé par
 * `canConfirmCollaborationBy()` ; un échec à l'une de ces étapes laisse la demande à l'étape
 * la plus avancée atteinte, jamais un échec de l'acceptation elle-même.
 */
class AcceptConnectionRequest
{
    public const ACCEPTED = 'accepted';

    public const CONFIRMED = 'confirmed';

    /** @return self::ACCEPTED|self::CONFIRMED|null null = la transition n'était pas permise */
    public function handle(User $actor, ConnectionRequest $connectionRequest): ?string
    {
        if (! $connectionRequest->accept($actor)) {
            return null;
        }

        $connectionRequest->moveToNegotiation($actor);

        $terms = $connectionRequest->initial_proposal_terms;

        if ($terms) {
            try {
                app(SendConnectionProposal::class)->handle(
                    $connectionRequest->requester,
                    $connectionRequest,
                    (float) $terms['quantity'],
                    $terms['unit'],
                    $terms['price_total'] ?? null,
                    null,
                );

                if ($connectionRequest->confirmCollaboration($actor)) {
                    return self::CONFIRMED;
                }
            } catch (ValidationException) {
                // La demande reste en négociation : le demandeur pourra proposer, l'autre
                // partie confirmer, comme avant.
            }
        }

        return self::ACCEPTED;
    }
}
