<?php

namespace App\Filament\Resources\ShopProducts\Pages;

use App\Filament\Resources\ShopProducts\ShopProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopProducts extends ListRecords
{
    protected static string $resource = ShopProductResource::class;

    public function getSubheading(): ?string
    {
        return 'Glissez les lignes pour changer l\'ordre d\'affichage dans la boutique.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouveau produit')->icon('heroicon-m-plus')];
    }
}
