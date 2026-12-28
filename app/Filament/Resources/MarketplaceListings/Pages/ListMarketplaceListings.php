<?php

namespace App\Filament\Resources\MarketplaceListings\Pages;

use App\Enums\ListingStatus;
use App\Filament\Resources\MarketplaceListings\MarketplaceListingResource;
use App\Models\MarketplaceListing;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMarketplaceListings extends ListRecords
{
    protected static string $resource = MarketplaceListingResource::class;

    public function getTabs(): array
    {
        $tabs = [];

        foreach (ListingStatus::cases() as $status) {
            $count = MarketplaceListing::where('status', $status)->count();
            $tabs[$status->value] = Tab::make($status->label())
                ->badge($count ?: null)
                ->badgeColor($status === ListingStatus::EnAttente ? 'warning' : 'gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs + ['tous' => Tab::make('Toutes')];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return ListingStatus::EnAttente->value;
    }
}
