<?php

namespace App\Livewire\CropOrder;

use App\Enums\CropOrderStatus;
use App\Models\CropOrder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Écran partagé du parcours de commande structuré, simplifié (§1-§7) — stepper vertical +
 * actions disponibles pour l'utilisateur courant. Délibérément SANS discussion libre (voir
 * App\Livewire\Connect\Show pour le système de chat, distinct).
 */
#[Layout('components.layouts.learner')]
class Show extends Component
{
    public CropOrder $cropOrder;

    public string $refusalReason = '';

    public bool $showRefuseForm = false;

    public string $productPriceTotal = '';

    public string $deliveryFee = '';

    public string $priceProposalNote = '';

    public string $amountDeclared = '';

    public string $paymentMethod = '';

    public string $paymentNote = '';

    public string $contestReason = '';

    public bool $showContestForm = false;

    public string $disputeReason = '';

    public bool $showDisputeForm = false;

    public function mount(CropOrder $cropOrder): void
    {
        $this->authorize('view', $cropOrder);

        $this->cropOrder = $cropOrder;
    }

    public function accept(): void
    {
        $this->authorize('accept', $this->cropOrder);

        if ($this->cropOrder->accept(Auth::user())) {
            $this->dispatch('notify', message: 'Commande acceptée.');
        }

        $this->cropOrder->refresh();
    }

    public function refuse(): void
    {
        $this->authorize('refuse', $this->cropOrder);

        $this->validate(['refusalReason' => ['nullable', 'string', 'max:500']]);

        if ($this->cropOrder->refuse(Auth::user(), $this->refusalReason ?: null)) {
            $this->reset('refusalReason');
            $this->showRefuseForm = false;
            $this->dispatch('notify', message: 'Commande refusée.');
        }

        $this->cropOrder->refresh();
    }

    public function cancel(): void
    {
        $this->authorize('cancel', $this->cropOrder);

        if ($this->cropOrder->cancel(Auth::user())) {
            $this->dispatch('notify', message: 'Commande annulée.');
        }

        $this->cropOrder->refresh();
    }

    /** Le producteur fixe son prix + ses frais de livraison — visibles immédiatement de l'acheteur. */
    public function submitPriceProposal(): void
    {
        $this->authorize('submitPriceProposal', $this->cropOrder);

        $validated = $this->validate([
            'productPriceTotal' => ['required', 'integer', 'min:1'],
            'deliveryFee' => ['required', 'integer', 'min:0'],
            'priceProposalNote' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->cropOrder->submitPriceProposal(
            Auth::user(),
            (int) $validated['productPriceTotal'],
            (int) $validated['deliveryFee'],
            $validated['priceProposalNote'] ?: null,
        )) {
            $this->reset('productPriceTotal', 'deliveryFee', 'priceProposalNote');
            $this->dispatch('notify', message: "Prix envoyé à l'acheteur.");
        }

        $this->cropOrder->refresh();
    }

    public function acceptPriceProposal(): void
    {
        $this->authorize('acceptPriceProposal', $this->cropOrder);

        if ($this->cropOrder->acceptPriceProposal(Auth::user())) {
            $this->dispatch('notify', message: 'Commande confirmée !');
        }

        $this->cropOrder->refresh();
    }

    public function refusePriceProposal(): void
    {
        $this->authorize('refusePriceProposal', $this->cropOrder);

        if ($this->cropOrder->refusePriceProposal(Auth::user())) {
            $this->dispatch('notify', message: 'Prix refusé — le producteur peut en proposer un nouveau.');
        }

        $this->cropOrder->refresh();
    }

    /** Seule action de livraison restante — l'acheteur confirme avoir reçu sa commande. */
    public function markDelivered(): void
    {
        $this->authorize('markDelivered', $this->cropOrder);

        if ($this->cropOrder->markDelivered(Auth::user())) {
            $this->dispatch('notify', message: 'Commande marquée comme livrée !');
        }

        $this->cropOrder->refresh();
    }

    public function declarePayment(): void
    {
        $this->authorize('declarePayment', $this->cropOrder);

        $this->validate([
            'amountDeclared' => ['required', 'integer', 'min:1'],
            'paymentMethod' => ['required', 'string', 'max:60'],
            'paymentNote' => ['nullable', 'string', 'max:500'],
        ]);

        if ($this->cropOrder->declarePayment(Auth::user(), (int) $this->amountDeclared, $this->paymentMethod, $this->paymentNote ?: null)) {
            $this->reset('amountDeclared', 'paymentMethod', 'paymentNote');
            $this->dispatch('notify', message: 'Paiement déclaré.');
        }

        $this->cropOrder->refresh();
    }

    public function confirmPayment(): void
    {
        $this->authorize('confirmPayment', $this->cropOrder);

        if ($this->cropOrder->confirmPayment(Auth::user())) {
            $this->dispatch('notify', message: 'Paiement confirmé.');
        }

        $this->cropOrder->refresh();
    }

    public function contestPayment(): void
    {
        $this->authorize('contestPayment', $this->cropOrder);

        $this->validate(['contestReason' => ['required', 'string', 'max:500']]);

        if ($this->cropOrder->contestPayment(Auth::user(), $this->contestReason)) {
            $this->reset('contestReason');
            $this->showContestForm = false;
            $this->dispatch('notify', message: 'Paiement contesté — l\'acheteur peut redéclarer.');
        }

        $this->cropOrder->refresh();
    }

    public function markDisputed(): void
    {
        $this->authorize('markDisputed', $this->cropOrder);

        $this->validate(['disputeReason' => ['required', 'string', 'max:500']]);

        if ($this->cropOrder->markDisputed(Auth::user(), $this->disputeReason)) {
            $this->reset('disputeReason');
            $this->showDisputeForm = false;
            $this->dispatch('notify', message: 'Litige signalé.');
        }

        $this->cropOrder->refresh();
    }

    public function render()
    {
        $user = Auth::user();
        $o = $this->cropOrder;
        $happyPath = CropOrderStatus::happyPath();
        $isTerminalNegative = in_array($o->status, [CropOrderStatus::Refusee, CropOrderStatus::Annulee], true);

        return view('livewire.crop-order.show', [
            'steps' => $happyPath,
            'furthestIndex' => $o->furthestHappyPathIndex(),
            'currentIndex' => in_array($o->status, $happyPath, true) ? array_search($o->status, $happyPath, true) : null,
            'isTerminalNegative' => $isTerminalNegative,
            'activities' => $o->activities()->latest()->get(),
            'canAccept' => $o->canBeAcceptedBy($user),
            'canRefuse' => $o->canBeRefusedBy($user),
            'canCancel' => $o->canBeCancelledBy($user),
            'canSubmitPriceProposal' => $o->canSubmitPriceProposalBy($user),
            'canAcceptPriceProposal' => $o->canAcceptPriceProposalBy($user),
            'canRefusePriceProposal' => $o->canRefusePriceProposalBy($user),
            'canMarkDelivered' => $o->canMarkDeliveredBy($user),
            'whatsappLink' => $o->isParty($user) ? $o->whatsappLinkFor($user) : null,
            'payments' => $o->payments()->latest('id')->get(),
            'latestPayment' => $o->latestPayment(),
            'amountPaid' => $o->amountPaid(),
            'amountRemaining' => $o->amountRemaining(),
            'canDeclarePayment' => $o->canDeclarePaymentBy($user),
            'canRespondToPayment' => $o->canRespondToPaymentBy($user),
            'canDispute' => $o->canBeDisputedBy($user),
            'isViewerAdmin' => $user->isAdmin() && ! $o->isParty($user),
        ]);
    }
}
