<?php

namespace App\Filament\Resources\Formations\Pages;

use App\Filament\Resources\Formations\FormationResource;
use App\Models\Formation;
use App\Models\FormationModule;
use Filament\Resources\Pages\CreateRecord;

class CreateFormation extends CreateRecord
{
    protected static string $resource = FormationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['position'] = (int) Formation::max('position') + 1;

        return $data;
    }

    /** Un premier module vide, pour que l'admin puisse ajouter des leçons tout de suite. */
    protected function afterCreate(): void
    {
        FormationModule::create(['formation_id' => $this->record->id, 'title' => 'Module 1', 'position' => 1]);
    }

    /** Étape suivante naturelle : construire le programme. */
    protected function getRedirectUrl(): string
    {
        return FormationResource::getUrl('curriculum', ['record' => $this->record]);
    }
}
