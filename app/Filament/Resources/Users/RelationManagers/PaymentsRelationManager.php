<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Historique des paiements du membre (lecture seule, lien vers la fiche paiement). */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Paiements';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Référence')->weight('bold'),
                TextColumn::make('label')->label('Objet')->limit(40),
                TextColumn::make('amount')->label('Montant')->formatStateUsing(fn ($state) => Money::fcfa($state)),
                TextColumn::make('method')->label('Moyen')->badge()->color('gray'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('submitted_at')->label('Le')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Ouvrir')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Aucun paiement');
    }
}
