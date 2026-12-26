<?php

namespace App\Filament\Resources\ConnectionRequests\Pages;

use App\Enums\ConnectionRequestStatus;
use App\Filament\Resources\ConnectionRequests\ConnectionRequestResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListConnectionRequests extends ListRecords
{
    protected static string $resource = ConnectionRequestResource::class;

    public function getTabs(): array
    {
        $tabs = ['tous' => Tab::make('Toutes')];

        foreach (ConnectionRequestStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->label())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
