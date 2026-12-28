<?php

namespace App\Filament\Espace\Resources\CropOffers\Pages;

use App\Filament\Espace\Concerns\RequiresProducerProfile;
use App\Filament\Espace\Resources\CropOffers\CropOfferResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCropOffer extends CreateRecord
{
    use RequiresProducerProfile;

    protected static string $resource = CropOfferResource::class;

    protected static ?string $title = 'Nouvelle offre';

    protected static bool $canCreateAnother = false;

    protected function beforeCreate(): void
    {
        CropOfferResource::ensureNotRateLimited();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Le profil vient toujours du compte connecté, jamais du formulaire.
        $data['producer_profile_id'] = auth()->user()->producerProfile->id;

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Offre créée.';
    }
}
