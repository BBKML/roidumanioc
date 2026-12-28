<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Les 8 paiements les plus anciens en attente — le travail du jour, en un coup d'œil. */
class PendingPayments extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Paiements à vérifier')
            ->description('Les 8 déclarations les plus anciennes en attente')
            ->query(fn () => Payment::toVerify()->with(['user', 'payable'])->oldest('submitted_at')->limit(8))
            ->paginated(false)
            ->poll('60s')
            ->recordUrl(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference')->label('Référence')->weight('bold'),
                TextColumn::make('user.name')->label('Client'),
                TextColumn::make('label')->label('Objet')->limit(40),
                TextColumn::make('amount')->label('Montant')->formatStateUsing(fn ($state) => Money::fcfa($state)),
                TextColumn::make('method')->label('Moyen')->badge()->color('gray'),
                TextColumn::make('submitted_at')->label('Déclaré')->since(),
            ])
            ->recordActions([
                Action::make('review')->label('Vérifier')->icon('heroicon-m-arrow-right')->button()
                    ->url(fn (Payment $record): string => PaymentResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Aucun paiement en attente')
            ->emptyStateDescription('Tout est à jour.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
