<?php

namespace App\Filament\Espace\Resources\BuyerNeeds\Pages;

use App\Filament\Espace\Concerns\RequiresBuyerProfile;
use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditBuyerNeed extends EditRecord
{
    use RequiresBuyerProfile;

    protected static string $resource = BuyerNeedResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Modifier le besoin';
    }

    protected function beforeSave(): void
    {
        BuyerNeedResource::ensureNotRateLimited();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('quotes')
                ->label('Devis reçus')
                ->icon('heroicon-m-scale')
                ->color('gray')
                ->url(fn (): string => BuyerNeedResource::getUrl('quotes', ['record' => $this->record])),
            DeleteAction::make()->modalHeading('Supprimer ce besoin ?'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Besoin enregistré.';
    }
}
