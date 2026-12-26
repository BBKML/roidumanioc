<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Filament\Resources\Formations\FormationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFormations extends ListRecords
{
    protected static string $resource = FormationResource::class;

    public function getSubheading(): ?string
    {
        return 'Glissez les lignes pour changer l\'ordre d\'affichage sur le site. Cliquez sur une formation pour construire son programme.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle formation')->icon('heroicon-m-plus')];
    }
}
