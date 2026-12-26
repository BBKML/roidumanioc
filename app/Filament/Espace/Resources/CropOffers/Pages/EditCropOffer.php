<?php

namespace App\Filament\Espace\Resources\CropOffers\Pages;

use App\Enums\CropOfferStatus;
use App\Filament\Espace\Concerns\RequiresProducerProfile;
use App\Filament\Espace\Resources\CropOffers\CropOfferResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditCropOffer extends EditRecord
{
    use RequiresProducerProfile;

    protected static string $resource = CropOfferResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Modifier l\'offre';
    }

    protected function beforeSave(): void
    {
        CropOfferResource::ensureNotRateLimited();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('public')
                ->label('Voir en ligne')
                ->icon('heroicon-m-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('products.show', $this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->status === CropOfferStatus::Publiee),
            DeleteAction::make()->modalHeading('Supprimer cette offre ?'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Offre enregistrée.';
    }
}
