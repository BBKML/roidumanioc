<?php

namespace App\Livewire\Collaboration;

use App\Enums\CollaborationStatus;
use App\Models\Collaboration;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * « Ma collaboration » de l'ancien espace (en sursis, cf. CLAUDE.md) — l'accord, le lien
 * WhatsApp et « J'ai bien reçu » (parcours simplifié : paiement et livraison se règlent
 * directement entre les deux parties).
 */
#[Layout('components.layouts.learner')]
class Show extends Component
{
    public Collaboration $collaboration;

    public string $disputeReason = '';

    public bool $showDisputeForm = false;

    public function mount(Collaboration $collaboration): void
    {
        $this->authorize('view', $collaboration);

        $this->collaboration = $collaboration;
    }

    public function markReceived(): void
    {
        $this->authorize('markReceived', $this->collaboration);

        if ($this->collaboration->markReceived(Auth::user())) {
            $this->dispatch('notify', message: 'Merci ! Affaire terminée.');
        }

        $this->collaboration->refresh();
    }

    public function cancel(): void
    {
        $this->authorize('cancel', $this->collaboration);

        if ($this->collaboration->cancel(Auth::user())) {
            $this->dispatch('notify', message: 'Collaboration annulée.');
        }

        $this->collaboration->refresh();
    }

    public function markDisputed(): void
    {
        $this->authorize('markDisputed', $this->collaboration);

        $this->validate(['disputeReason' => ['required', 'string', 'max:500']]);

        if ($this->collaboration->markDisputed(Auth::user(), $this->disputeReason)) {
            $this->reset('disputeReason');
            $this->showDisputeForm = false;
            $this->dispatch('notify', message: 'Litige signalé.');
        }

        $this->collaboration->refresh();
    }

    public function render()
    {
        $user = Auth::user();
        $c = $this->collaboration;

        return view('livewire.collaboration.show', [
            'steps' => CollaborationStatus::happyPath(),
            'currentIndex' => in_array($c->status, CollaborationStatus::happyPath(), true)
                ? array_search($c->status, CollaborationStatus::happyPath(), true)
                : null,
            'canMarkReceived' => $c->canMarkReceivedBy($user),
            'whatsappUrl' => $c->status === CollaborationStatus::EnCours ? $c->whatsappLinkFor($user) : null,
            'canCancel' => $c->canBeCancelledBy($user),
            'canDispute' => $c->canBeDisputedBy($user),
            'isViewerAdmin' => $user->isAdmin() && ! $c->isParty($user),
        ]);
    }
}
