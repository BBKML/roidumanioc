<?php

namespace App\Filament\Resources\Awards\Pages;

use App\Filament\Resources\Awards\AwardResource;
use App\Models\Award;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAwards extends ManageRecords
{
    protected static string $resource = AwardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-m-plus')
                // Nouvel élément = fin de liste (ordre d'affichage sur le site).
                ->mutateDataUsing(fn (array $data): array => $data + ['position' => (int) Award::max('position') + 1])
                ->createAnother(false),
        ];
    }
}
