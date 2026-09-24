<?php

namespace App\Livewire\Public;

use App\Models\CropOffer;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Fiche produit dédiée (reprise fidèle de l'écran Stitch « détail_produit ») — galerie,
 * grille tarifaire dégressive, fiche technique, producteur, avis, produits associés,
 * simulateur de quantité. Aucune coordonnée personnelle (§8.2, même garde que le reste du
 * catalogue) : les CTA renvoient vers les vrais parcours existants (devis via
 * Connect\RequestOffer, commande directe via Buyer\CropOrderForm) — jamais un nouveau
 * circuit de contact parallèle.
 */
#[Layout('components.marketplace-layout')]
class ProductShow extends Component
{
    public CropOffer $cropOffer;

    public function mount(CropOffer $cropOffer): void
    {
        abort_unless(CropOffer::published()->whereKey($cropOffer->id)->exists(), 404);

        $this->cropOffer = $cropOffer;
    }

    public function render()
    {
        $producer = $this->cropOffer->producerProfile;

        $related = CropOffer::published()
            ->where('producer_profile_id', $producer->id)
            ->where('id', '!=', $this->cropOffer->id)
            ->with('photos')
            ->latest()
            ->limit(3)
            ->get();

        return view('livewire.public.product-show', [
            'offer' => $this->cropOffer->load(['photos', 'priceTiers']),
            'producer' => $producer,
            'averageRating' => $producer->averageRating(),
            'reviewsCount' => $producer->reviewsCount(),
            'reviews' => $producer->receivedReviews()->with('rater')->latest()->limit(5)->get(),
            'related' => $related,
        ])->layout('components.marketplace-layout', [
            'title' => $this->cropOffer->product_name,
            'description' => "{$this->cropOffer->product_name} par {$producer->business_name} — {$this->cropOffer->location}, sur Le Roi du Manioc.",
        ]);
    }
}
