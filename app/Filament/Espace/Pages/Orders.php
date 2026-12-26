<?php

namespace App\Filament\Espace\Pages;

use App\Enums\CropOrderStatus;
use App\Filament\Espace\Support\EspacePage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use UnitEnum;

/**
 * « Mes commandes » — la page UNIQUE de tout ce qui s'appelle « commande » sur un compte :
 * paiements de formations, achats boutique/annonces (`Order`), et commandes producteur
 * structurées (`CropOrder`) reçues en tant que producteur et/ou passées en tant qu'acheteur.
 * Mêmes regroupements de statuts que l'ancien `Learner\Orders` (5 grandes étapes plutôt
 * qu'un onglet par statut brut).
 */
class Orders extends EspacePage
{
    use WithPagination;

    protected static ?string $slug = 'commandes';

    protected static ?string $title = 'Mes commandes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Le royaume';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.espace.pages.orders';

    public const GROUP_LABELS = [
        'nouvelles' => 'Nouvelles demandes',
        'negociation' => 'En négociation',
        'confirmees' => 'Confirmées',
        'terminees' => 'Terminées',
        'refusees' => 'Refusées / annulées',
    ];

    #[Url]
    public string $producerOrderFilter = 'nouvelles';

    #[Url]
    public string $buyerOrderFilter = 'tous';

    public function getSubheading(): ?string
    {
        return 'Suivi de vos achats, de vos paiements et de vos commandes producteur.';
    }

    public function updatingProducerOrderFilter(): void
    {
        $this->resetPage('producerOrdersPage');
    }

    public function updatingBuyerOrderFilter(): void
    {
        $this->resetPage('buyerOrdersPage');
    }

    /**
     * @return array<string, list<CropOrderStatus>>
     */
    private function statusGroups(): array
    {
        return [
            'nouvelles' => [CropOrderStatus::EnAttenteProducteur],
            'negociation' => [CropOrderStatus::Acceptee, CropOrderStatus::PropositionEnvoyee],
            'confirmees' => [CropOrderStatus::CommandeConfirmee],
            'terminees' => [CropOrderStatus::Livree],
            'refusees' => [CropOrderStatus::Refusee, CropOrderStatus::Annulee],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();

        $data = [
            'payments' => $user->payments()->with('enrollment.formation')->latest('submitted_at')->get(),
            'orders' => $user->orders()->latest('ordered_at')->get(),
            'isProducer' => $user->isProducer(),
            'isBuyer' => $user->isBuyer(),
        ];

        if ($data['isProducer']) {
            $statuses = $this->statusGroups()[$this->producerOrderFilter] ?? null;

            $data['producerOrders'] = $user->producerProfile->cropOrders()
                ->with(['buyerProfile', 'cropOffer'])
                ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
                ->latest()
                ->paginate(10, pageName: 'producerOrdersPage');
        }

        if ($data['isBuyer']) {
            $statuses = $this->statusGroups()[$this->buyerOrderFilter] ?? null;

            $data['buyerOrders'] = $user->buyerProfile->cropOrders()
                ->with(['producerProfile', 'cropOffer'])
                ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
                ->latest()
                ->paginate(10, pageName: 'buyerOrdersPage');
        }

        return $data;
    }
}
