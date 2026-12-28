<?php

namespace App\Filament\Resources\RegistrationForms\Pages;

use App\Filament\Resources\RegistrationForms\RegistrationFormResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRegistrationForms extends ListRecords
{
    protected static string $resource = RegistrationFormResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouveau formulaire')->icon('heroicon-m-plus')];
    }
}
