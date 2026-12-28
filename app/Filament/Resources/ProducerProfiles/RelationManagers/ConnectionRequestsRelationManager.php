<?php

namespace App\Filament\Resources\ProducerProfiles\RelationManagers;

use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Models\ConnectionRequest;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConnectionRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'connectionRequests';

    protected static ?string $title = 'Demandes de mise en relation';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['buyerProfile', 'cropOffer', 'buyerNeed']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product')->label('Produit')->state(fn (ConnectionRequest $record) => $record->productLabel())->weight('bold'),
                TextColumn::make('buyerProfile.company_name')->label('Acheteur')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Le')->date('d/m/Y'),
            ])
            ->recordActions([
                Action::make('open')->label('Ouvrir')->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (ConnectionRequest $record): string => ConnectionRequestDetail::getUrl(['connectionRequest' => $record])),
            ])
            ->emptyStateHeading('Aucune demande');
    }
}
