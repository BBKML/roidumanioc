<?php

namespace App\Filament\Espace\Resources\BuyerNeeds\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBuyerNeed extends CreateRecord
{
    use RequiresBuyerProfile;

    protected static string $resource = BuyerNeedResource::class;

    protected static ?string $title = 'Nouveau besoin';

    protected static bool $canCreateAnother = false;

    protected function beforeCreate(): void
    {
        BuyerNeedResource::ensureNotRateLimited();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['buyer_profile_id'] = auth()->user()->buyerProfile->id;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return BuyerNeedResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Besoin publié.';
    }
}
