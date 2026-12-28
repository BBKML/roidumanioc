<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Enums\ContactMessageStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    public function getTabs(): array
    {
        return [
            'inbox' => Tab::make('Boîte de réception')
                ->icon('heroicon-m-inbox')
                ->badge(ContactMessage::inbox()->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->inbox()),
            'traite' => Tab::make('Traités')
                ->icon('heroicon-m-check')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ContactMessageStatus::Traite)),
            'spam' => Tab::make('Spam')
                ->icon('heroicon-m-no-symbol')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ContactMessageStatus::Spam)),
            'tous' => Tab::make('Tous'),
        ];
    }
}
