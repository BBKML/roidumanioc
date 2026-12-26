<?php

namespace App\Filament\Resources\ProducerProfiles\RelationManagers;

use App\Models\CropOffer;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CropOffersRelationManager extends RelationManager
{
    protected static string $relationship = 'cropOffers';

    protected static ?string $title = 'Offres';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product_name')->label('Produit')->weight('bold')->description(fn (CropOffer $record) => $record->variety),
                TextColumn::make('quantity')->label('Quantité')->formatStateUsing(fn ($state, CropOffer $record) => rtrim(rtrim(number_format((float) $state, 2, ',', ' '), '0'), ',').' '.$record->unit?->label()),
                TextColumn::make('price_indicative')->label('Prix indicatif')->formatStateUsing(fn ($state) => $state ? Money::fcfa($state) : '—'),
                TextColumn::make('location')->label('Lieu'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('created_at')->label('Publiée le')->date('d/m/Y'),
            ])
            ->recordActions([
                Action::make('public')->label('Voir')->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (CropOffer $record): string => route('products.show', $record), shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading('Aucune offre');
    }
}
