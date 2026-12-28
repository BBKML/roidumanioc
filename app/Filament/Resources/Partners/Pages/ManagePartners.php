<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use App\Models\Partner;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePartners extends ManageRecords
{
    protected static string $resource = PartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-m-plus')
                // Nouvel élément = fin de liste (ordre d'affichage sur le site).
                ->mutateDataUsing(fn (array $data): array => $data + ['position' => (int) Partner::max('position') + 1])
                ->createAnother(false),
        ];
    }
}
