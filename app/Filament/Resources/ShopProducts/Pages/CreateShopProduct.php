<?php

namespace App\Filament\Resources\ShopProducts\Pages;

use App\Filament\Resources\ShopProducts\ShopProductResource;
use App\Models\ShopProduct;
use Filament\Resources\Pages\CreateRecord;

class CreateShopProduct extends CreateRecord
{
    protected static string $resource = ShopProductResource::class;

    protected static bool $canCreateAnother = false;

    /** Nouveau produit = fin de liste, comme dans l'ancien écran. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['position'] = (int) ShopProduct::max('position') + 1;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return ShopProductResource::getUrl('index');
    }
}
