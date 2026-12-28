<?php

namespace App\Filament\Espace\Resources\CropOffers\Pages;

use App\Filament\Espace\Concerns\RequiresProducerProfile;
use App\Filament\Espace\Resources\CropOffers\CropOfferResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCropOffers extends ListRecords
{
    use RequiresProducerProfile;

    protected static string $resource = CropOfferResource::class;

    protected static ?string $title = 'Mes offres';

    public function getSubheading(): ?string
    {
        return 'Récoltes, élevage, boutures, produits transformés et intrants que vous proposez à la vente.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nouvelle offre')->icon('heroicon-m-plus'),
        ];
    }
}
