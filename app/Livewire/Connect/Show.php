<?php

namespace App\Livewire\Connect;

use App\Actions\AcceptConnectionRequest;
use App\Enums\ConnectionRequestStatus;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * L'écran le plus important de la mise en relation : stepper vertical du cycle de
 * statuts + actions disponibles pour l'utilisateur courant + historique.
 */
#[Layout('components.layouts.learner')]
class Show extends Component
{
    public ConnectionRequest $connectionRequest;

    public function mount(ConnectionRequest $connectionRequest): void
    {
        $this->authorize('view', $connectionRequest);

        $this->connectionRequest = $connectionRequest;
    }

    private function applyTransition(string $ability, string $method, string $message): void
    {
        $this->authorize($ability, $this->connectionRequest);

        if ($this->connectionRequest->{$method}(Auth::user())) {
            $this->dispatch('notify', message: $message);
        }

        $this->connectionRequest->refresh();
    }

    /** Accepter (+ négociation, + confirmation directe si les termes étaient déjà fixés) — cf. AcceptConnectionRequest. */
    public function accept(): void
    {
        $this->authorize('accept', $this->connectionRequest);

        $result = app(AcceptConnectionRequest::class)->handle(Auth::user(), $this->connectionRequest);

        if ($result !== null) {
            $this->dispatch('notify', message: $result === AcceptConnectionRequest::CONFIRMED
                ? 'Demande acceptée — collaboration confirmée !'
                : 'Demande acceptée — vous pouvez négocier.');
        }

        $this->connectionRequest->refresh();
    }

    public function cancel(): void
    {
        $this->applyTransition('cancel', 'cancel', 'Demande annulée.');
    }

    public function refuse(): void
    {
        $this->applyTransition('refuse', 'refuse', 'Demande refusée.');
    }

    /**
     * « Faire une proposition » se fait désormais depuis la messagerie (carte structurée,
     * Phase 14 — cf. Connect\Conversation::sendProposal()), pas depuis ce bouton générique
     * : plus de méthode `propose()` ici. `confirmCollaboration()`/`refuse()` restent au
     * même endroit qu'avant (accessibles à la fois depuis ce panneau ET depuis la carte de
     * proposition dans le chat — deux points d'entrée vers le même prédicat/transition,
     * jamais de logique dupliquée).
     */
    public function confirmCollaboration(): void
    {
        $this->authorize('confirmCollaboration', $this->connectionRequest);

        if ($this->connectionRequest->confirmCollaboration(Auth::user())) {
            $this->dispatch('notify', message: 'Collaboration confirmée !');
        }

        $this->connectionRequest->refresh();
    }

    /** Rafraîchit l'état après une action déclenchée depuis le composant enfant Conversation. */
    #[On('connection-request-updated')]
    public function refreshConnectionRequest(): void
    {
        $this->connectionRequest->refresh();
    }

    public function render()
    {
        $user = Auth::user();
        $cr = $this->connectionRequest;

        return view('livewire.connect.show', [
            'steps' => ConnectionRequestStatus::happyPath(),
            'furthestIndex' => $cr->furthestHappyPathIndex(),
            'currentIndex' => in_array($cr->status, ConnectionRequestStatus::happyPath(), true)
                ? array_search($cr->status, ConnectionRequestStatus::happyPath(), true)
                : null,
            'activities' => $cr->activities()->latest()->get(),
            'isRequester' => $cr->isRequester($user),
            'isReceiver' => $cr->isReceiver($user),
            'canAccept' => $cr->canBeAcceptedBy($user),
            'canCancel' => $cr->canBeCancelledBy($user),
            'canRefuse' => $cr->canBeRefusedBy($user),
            'canConfirmCollaboration' => $cr->canConfirmCollaborationBy($user),
            'collaboration' => Collaboration::where('connection_request_id', $cr->id)->first(),
            // Écran partagé : un admin peut l'ouvrir en lecture seule depuis
            // /admin/demandes (Phase 10, §37) sans être partie à la demande — jamais pour
            // agir à sa place (cf. Gate::before, AppServiceProvider). Affiché à part pour
            // que la vue le signale clairement, plutôt que de laisser croire qu'il navigue
            // comme n'importe quel apprenant (audit UX, Phase 13).
            'isViewerAdmin' => $user->isAdmin() && ! $cr->isParty($user),
        ]);
    }
}
