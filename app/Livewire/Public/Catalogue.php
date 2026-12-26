<?php

namespace App\Livewire\Public;

use App\Enums\ActivityType;
use App\Models\CropOffer;
use App\Models\ProducerProfile;
use App\Models\SiteContent;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Catalogue PRODUITS (reprise fidèle de l'écran Stitch « catalogue_produits_b2b ») —
 * distinct de Public\Producers (annuaire producteurs, Phase 4) : point d'entrée par
 * PRODUIT plutôt que par fournisseur, même donnée sous-jacente (`CropOffer::published()`).
 * Même schéma de filtres/pagination que Public\Producers/Admin\Members
 * (`#[Url]`/`updating{Prop}()`/`resetPage()`).
 */
class Catalogue extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $zone = '';

    #[Url]
    public string $activityType = '';

    #[Url]
    public string $sort = 'recent';

    #[Url]
    public bool $availableNow = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingZone(): void
    {
        $this->resetPage();
    }

    public function updatingActivityType(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function updatingAvailableNow(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'zone', 'activityType', 'sort', 'availableNow']);
        $this->resetPage();
    }

    public function render()
    {
        $offers = CropOffer::query()
            ->published()
            ->with(['producerProfile', 'photos', 'priceTiers'])
            ->when($this->search !== '', function (Builder $q) {
                $q->where(function (Builder $q2) {
                    $q2->where('product_name', 'like', "%{$this->search}%")
                        ->orWhere('variety', 'like', "%{$this->search}%")
                        ->orWhereHas('producerProfile', fn (Builder $q3) => $q3->where('business_name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->zone !== '', fn (Builder $q) => $q->whereHas('producerProfile', fn (Builder $q2) => $q2->where('zone', 'like', "%{$this->zone}%")))
            ->when($this->activityType !== '', fn (Builder $q) => $q->whereHas('producerProfile', fn (Builder $q2) => $q2->where('activity_type', $this->activityType)))
            ->when($this->availableNow, fn (Builder $q) => $q->where(function (Builder $q2) {
                $q2->whereNull('available_from')->orWhereDate('available_from', '<=', now());
            }))
            ->when($this->sort === 'price_asc', fn (Builder $q) => $q->orderByRaw('price_indicative IS NULL, price_indicative asc'))
            ->when($this->sort === 'price_desc', fn (Builder $q) => $q->orderByRaw('price_indicative IS NULL, price_indicative desc'))
            ->when($this->sort === 'recent', fn (Builder $q) => $q->latest())
            ->paginate(9);

        $marche = SiteContent::section('marche', []);

        return view('livewire.public.catalogue', [
            'marche' => $marche,
            'offers' => $offers,
            'activityTypes' => ActivityType::cases(),
            'zones' => ProducerProfile::query()
                ->active()
                ->whereHas('cropOffers', fn (Builder $q) => $q->published())
                ->whereNotNull('zone')->where('zone', '!=', '')
                ->distinct()->orderBy('zone')->pluck('zone'),
            'totalCount' => CropOffer::published()->count(),
            'producersCount' => ProducerProfile::query()->active()->whereHas('cropOffers', fn (Builder $q) => $q->published())->count(),
        ])->layout('components.public-layout', [
            'title' => filled($marche['products_title'] ?? null) ? $marche['products_title'] : 'Produits',
            'description' => 'Le catalogue des produits agricoles publiés par les producteurs et coopératives vérifiés du Roi du Manioc.',
        ]);
    }
}
