<?php

namespace App\Filament\Resources\ShopProducts\Pages;

use App\Filament\Resources\ShopProducts\ShopProductResource;
use App\Filament\Support\ManagesPublicFiles;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopProduct extends EditRecord
{
    use ManagesPublicFiles;

    protected static string $resource = ShopProductResource::class;

    protected function publicFileFields(): array
    {
        return ShopProductResource::FILE_FIELDS;
    }

    protected function seedCopyDirectory(): string
    {
        return 'shop-products';
    }

    protected function getRedirectUrl(): string
    {
        return ShopProductResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Supprimer')
                ->after(fn () => ManagesPublicFiles::deletePublicFiles($this->getRecord(), ShopProductResource::FILE_FIELDS)),
        ];
    }
}
