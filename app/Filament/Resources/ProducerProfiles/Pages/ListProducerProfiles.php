<?php

namespace App\Filament\Resources\ProducerProfiles\Pages;

use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use App\Models\ProducerProfile;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProducerProfiles extends ListRecords
{
    protected static string $resource = ProducerProfileResource::class;

    public function getTabs(): array
    {
        return [
            'a_verifier' => Tab::make('À vérifier')
                ->icon('heroicon-m-clock')
                ->badge(ProducerProfile::whereNull('verified_at')->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('verified_at')),
            'verifies' => Tab::make('Vérifiés')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('verified_at')),
            'tous' => Tab::make('Tous')->badge(ProducerProfile::count()),
        ];
    }
}
