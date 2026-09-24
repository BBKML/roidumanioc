<?php

namespace App\Livewire\Buyer;

use App\Models\BuyerNeed;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Comparaison des devis reçus pour un même besoin (§7 — le cœur du modèle Alibaba : un
 * acheteur diffuse une demande, plusieurs producteurs répondent, il compare côte à côte).
 * Purement additif : agrège les ConnectionRequest déjà créées par CHAQUE producteur ayant
 * répondu à ce besoin (chacune via son propre fil 1:1, App\Livewire\Connect\RequestNeed) —
 * aucune nouvelle donnée, aucun nouveau modèle, seulement la vue groupée par besoin qui
 * manquait pour comparer plusieurs offres au même endroit.
 */
#[Layout('components.layouts.learner')]
class NeedQuotes extends Component
{
    public BuyerNeed $need;

    public function mount(BuyerNeed $need): void
    {
        $this->authorize('view', $need);

        $this->need = $need;
    }

    public function render()
    {
        // Le prix/quantité affiché est le dernier chiffré connu pour cette demande : la
        // dernière carte de proposition du fil (App\Models\ConnectionRequest::
        // latestProposal(), Phase 14) si la négociation a avancé, sinon le chiffrage
        // initial saisi au moment du contact (initial_proposal_terms, Connect\RequestNeed)
        // — jamais un chiffre recalculé ou deviné.
        $quotes = $this->need->connectionRequests()
            ->with('producerProfile')
            ->latest()
            ->get()
            ->map(function ($request) {
                $terms = $request->latestProposal()?->proposal_terms ?? $request->initial_proposal_terms ?? [];

                return [
                    'request' => $request,
                    'quantity' => $terms['quantity'] ?? null,
                    'unit' => $terms['unit'] ?? null,
                    'priceTotal' => $terms['price_total'] ?? null,
                ];
            });

        return view('livewire.buyer.need-quotes', [
            'need' => $this->need,
            'quotes' => $quotes,
        ]);
    }
}
