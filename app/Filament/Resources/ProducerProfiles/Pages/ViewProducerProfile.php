<?php

namespace App\Filament\Resources\ProducerProfiles\Pages;

use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewProducerProfile extends ViewRecord
{
    protected static string $resource = ProducerProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ProducerProfileResource::verifyAction(),
            ProducerProfileResource::revokeAction(),
            Action::make('public')
                ->label('Profil public')
                ->icon('heroicon-m-globe-alt')
                ->color('gray')
                ->url(fn (): string => route('producers.show', $this->record), shouldOpenInNewTab: true),
        ];
    }
}
