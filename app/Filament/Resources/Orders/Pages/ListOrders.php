<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected ?string $subheading = 'Commandes payées en ligne : « à préparer » après confirmation du paiement. Commandes à la livraison : directement « à préparer », l\'argent s\'encaisse à la remise.';

    public function getTabs(): array
    {
        $open = [OrderStatus::Paiement, OrderStatus::Validee];

        return [
            'a_traiter' => Tab::make('À traiter')
                ->icon('heroicon-m-inbox-arrow-down')
                ->badge(Order::whereIn('status', $open)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $open)),
            'expediee' => Tab::make('En livraison')
                ->icon('heroicon-m-truck')
                ->badge(Order::where('status', OrderStatus::Expediee)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Expediee)),
            'livree' => Tab::make('Livrées')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Livree)),
            'annulee' => Tab::make('Annulées')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Refuse)),
            'tous' => Tab::make('Toutes'),
        ];
    }
}
