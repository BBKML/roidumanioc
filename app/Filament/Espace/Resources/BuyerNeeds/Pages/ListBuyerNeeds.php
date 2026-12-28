<?php

namespace App\Filament\Espace\Resources\BuyerNeeds\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuyerNeeds extends ListRecords
{
    use RequiresBuyerProfile;

    protected static string $resource = BuyerNeedResource::class;

    protected static ?string $title = 'Mes besoins';

    public function getSubheading(): ?string
    {
        return 'Ce que vous recherchez : les producteurs intéressés vous envoient leur proposition, comparez-les dans « Devis ».';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nouveau besoin')->icon('heroicon-m-plus'),
        ];
    }
}
