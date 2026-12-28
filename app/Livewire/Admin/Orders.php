<?php

namespace App\Livewire\Admin;

use App\Actions\Admin\HandleOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Orders extends Component
{
    use WithPagination;

    #[Url]
    public string $filter = 'a_traiter';

    public ?int $expanded = null;

    public ?int $cancelling = null;

    /** Colonnes triables (audit architecture) — liste blanche : $sort vient de l'URL, jamais fiable tel quel. */
    private const SORTABLE = ['reference', 'amount', 'ordered_at'];

    #[Url]
    public string $sort = 'ordered_at';

    #[Url]
    public string $direction = 'desc';

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function toggle(int $id): void
    {
        $this->expanded = $this->expanded === $id ? null : $id;
    }

    public function startCancel(int $id): void
    {
        $this->cancelling = $this->cancelling === $id ? null : $id;
    }

    public function ship(int $orderId): void
    {
        $order = Order::where('status', OrderStatus::Validee)->findOrFail($orderId);
        HandleOrder::ship($order, auth()->user());
        $this->dispatch('notify', message: "Commande {$order->reference} en livraison.");
    }

    public function deliver(int $orderId): void
    {
        $order = Order::whereIn('status', [OrderStatus::Expediee, OrderStatus::Validee])->findOrFail($orderId);
        HandleOrder::deliver($order, auth()->user());
        $this->dispatch('notify', message: "Commande {$order->reference} livrée.");
    }

    public function cancel(int $orderId, string $reason = 'other'): void
    {
        $order = Order::with('user')->findOrFail($orderId);

        if (! HandleOrder::cancel($order, auth()->user(), $reason)) {
            return;
        }

        $this->cancelling = null;
        $this->dispatch('notify', message: "Commande {$order->reference} annulée. Stock réintégré.");
    }

    public function render()
    {
        // $sort/$direction viennent de l'URL (#[Url]) : jamais utilisés tels quels dans la requête.
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'ordered_at';
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';

        $query = Order::with(['user', 'payment', 'handledBy', 'orderable'])->orderBy($sort, $direction);

        match ($this->filter) {
            'a_traiter' => $query->whereIn('status', [OrderStatus::Paiement, OrderStatus::Validee]),
            'expediee' => $query->where('status', OrderStatus::Expediee),
            'livree' => $query->where('status', OrderStatus::Livree),
            'annulee' => $query->where('status', OrderStatus::Refuse),
            default => null, // tous
        };

        return view('livewire.admin.orders', [
            'orders' => $query->paginate(20),
            'counts' => [
                'a_traiter' => Order::whereIn('status', [OrderStatus::Paiement, OrderStatus::Validee])->count(),
                'expediee' => Order::where('status', OrderStatus::Expediee)->count(),
                'on_delivery' => Order::where('payment_mode', 'on_delivery')->whereIn('status', [OrderStatus::Validee, OrderStatus::Expediee])->count(),
            ],
        ]);
    }
}
