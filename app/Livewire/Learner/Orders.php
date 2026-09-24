<?php

namespace App\Livewire\Learner;

use App\Enums\CropOrderStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * « Mes commandes » — page UNIQUE pour tout ce qui s'appelle « commande » sur un compte :
 * achats boutique/annonces (Order/Payment, système historique) + commandes producteur
 * structurées (CropOrder, §1-§10). Un compte voyait auparavant DEUX liens différents
 * appelés « commande(s) » (« Mes commandes » et « Mes commandes produits »/« Commandes
 * reçues ») — fusionnés ici en sections sur une seule page, même principe que le tableau
 * de bord unique (Phase 15/16, cf. App\Livewire\Learner\Dashboard). Les anciens composants
 * séparés App\Livewire\Producer\CropOrders / Buyer\CropOrders sont supprimés.
 */
#[Layout('components.layouts.learner')]
class Orders extends Component
{
    use WithPagination;

    #[Url]
    public string $producerOrderFilter = 'nouvelles';

    #[Url]
    public string $buyerOrderFilter = 'tous';

    public function updatingProducerOrderFilter(): void
    {
        $this->resetPage('producerOrdersPage');
    }

    public function updatingBuyerOrderFilter(): void
    {
        $this->resetPage('buyerOrdersPage');
    }

    /**
     * Regroupe les 13 statuts de CropOrderStatus en 6 grandes étapes — un onglet par
     * statut brut (audit design : capture d'écran d'une barre de 14 onglets sur 3 lignes,
     * illisible) rendait la page « Mes commandes » illisible côté acheteur alors que le
     * côté producteur, juste au-dessus sur la même page, groupait déjà proprement. Même
     * regroupement des deux côtés — sémantique identique, seul le point de vue change.
     */
    private function statusGroups(): array
    {
        return [
            'nouvelles' => [CropOrderStatus::EnAttenteProducteur],
            'negociation' => [CropOrderStatus::Acceptee, CropOrderStatus::EnAttenteValidationAdmin, CropOrderStatus::NegociationLivraison],
            'confirmees' => [CropOrderStatus::CommandeConfirmee],
            'livraison' => [CropOrderStatus::AideLivraison, CropOrderStatus::LivraisonEnPreparation, CropOrderStatus::LivraisonEnCours, CropOrderStatus::LivraisonAutoOrganisee],
            'terminees' => [CropOrderStatus::Livree],
            'refusees' => [CropOrderStatus::Refusee, CropOrderStatus::Annulee],
        ];
    }

    private function producerStatusesForFilter(): ?array
    {
        return $this->statusGroups()[$this->producerOrderFilter] ?? null;
    }

    private function buyerStatusesForFilter(): ?array
    {
        return $this->statusGroups()[$this->buyerOrderFilter] ?? null;
    }

    public function render()
    {
        $user = Auth::user();
        $isProducer = $user->isProducer();
        $isBuyer = $user->isBuyer();

        $data = [
            'payments' => $user->payments()->with('enrollment.formation')->latest('submitted_at')->get(),
            'orders' => $user->orders()->latest('ordered_at')->get(),
            'isProducer' => $isProducer,
            'isBuyer' => $isBuyer,
        ];

        if ($isProducer) {
            $producerStatuses = $this->producerStatusesForFilter();

            $data['producerOrders'] = $user->producerProfile->cropOrders()
                ->with(['buyerProfile', 'cropOffer'])
                ->when($producerStatuses, fn ($q) => $q->whereIn('status', $producerStatuses))
                ->latest()
                ->paginate(10, pageName: 'producerOrdersPage');
        }

        if ($isBuyer) {
            $buyerStatuses = $this->buyerStatusesForFilter();

            $data['buyerOrders'] = $user->buyerProfile->cropOrders()
                ->with(['producerProfile', 'cropOffer'])
                ->when($buyerStatuses, fn ($q) => $q->whereIn('status', $buyerStatuses))
                ->latest()
                ->paginate(10, pageName: 'buyerOrdersPage');
        }

        return view('livewire.learner.orders', $data);
    }
}
