<?php

namespace App\Livewire\Admin;

use App\Enums\CropOrderStatus;
use App\Models\CropOrder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Supervision des commandes producteur↔acheteur (§7) — lecture seule pour l'essentiel :
 * le détail (App\Livewire\CropOrder\Show) est déjà ouvert à l'admin via le contournement
 * générique de `Gate::before` sur l'ability `view`, et c'est là que le litige est signalé
 * (`isViewerAdmin`, même patron que Collaboration\Show). Seule action de mutation ici :
 * RÉSOUDRE un litige déjà signalé (`CropOrder::resolveDispute()`, symétrique de
 * `markDisputed()` — même patron que Admin\Collaborations::resolveDispute()). Depuis la
 * simplification du parcours, c'est le SEUL pouvoir de l'admin sur CropOrder — plus de
 * validation des conditions de livraison, plus d'aide livraison.
 */
#[Layout('components.layouts.admin')]
class CropOrders extends Component
{
    use WithPagination;

    #[Url]
    public string $filter = 'tous';

    public ?int $resolvingId = null;

    public string $resolution = '';

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function startResolving(int $cropOrderId): void
    {
        $this->resolvingId = $cropOrderId;
        $this->resolution = '';
    }

    public function cancelResolving(): void
    {
        $this->resolvingId = null;
        $this->resolution = '';
    }

    public function resolveDispute(): void
    {
        $cropOrder = CropOrder::findOrFail($this->resolvingId);

        $this->authorize('resolveDispute', $cropOrder);

        $this->validate(['resolution' => ['required', 'string', 'max:500']]);

        if ($cropOrder->resolveDispute(Auth::user(), $this->resolution)) {
            $this->dispatch('notify', message: 'Litige résolu — la commande reprend son cours.');
            $this->cancelResolving();
        }
    }

    public function render()
    {
        $orders = CropOrder::query()
            ->with(['producerProfile', 'buyerProfile'])
            ->when($this->filter !== 'tous', fn ($q) => $q->where('status', $this->filter))
            ->latest()
            ->paginate(25);

        return view('livewire.admin.crop-orders', [
            'orders' => $orders,
            'statuses' => CropOrderStatus::cases(),
            'counts' => [
                'litige' => CropOrder::where('status', CropOrderStatus::Litige)->count(),
                'tous' => CropOrder::count(),
            ],
        ]);
    }
}
