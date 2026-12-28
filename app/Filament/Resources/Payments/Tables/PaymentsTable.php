<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Payments\Actions\PaymentActions;
use App\Models\Payment;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'confirmedBy']))
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('reference')
                    ->label('Référence')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('user.name')
                    ->label('Client')
                    ->searchable()
                    ->description(fn (Payment $record): ?string => $record->user?->phone ?: $record->user?->email),
                TextColumn::make('label')
                    ->label('Objet')
                    ->limit(40)
                    ->tooltip(fn (Payment $record): string => $record->label)
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Prix attendu')
                    ->formatStateUsing(fn ($state): string => Money::fcfa($state))
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('declared_amount')
                    ->label('Déclaré')
                    ->formatStateUsing(fn ($state): string => $state === null ? '—' : Money::fcfa($state))
                    ->color(fn (Payment $record): ?string => $record->isAmountConform() ? null : 'danger')
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('method')
                    ->label('Moyen')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('risk')
                    ->label('Risque')
                    ->state(fn (Payment $record): string => $record->risk())
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ['high' => 'Élevé', 'medium' => 'Moyen', 'low' => 'Faible'][$state] ?? '—')
                    ->color(fn (string $state): string => ['high' => 'danger', 'medium' => 'warning', 'low' => 'success'][$state] ?? 'gray'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                TextColumn::make('submitted_at')
                    ->label('Reçu le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->description(fn (Payment $record): ?string => $record->submitted_at?->diffForHumans()),
            ])
            ->filters([
                SelectFilter::make('method')
                    ->label('Moyen de paiement')
                    ->options(PaymentMethod::class),
            ])
            ->recordActions([
                PaymentActions::confirm(),
                ActionGroup::make([
                    ViewAction::make()->label('Voir le détail'),
                    PaymentActions::reject(),
                ]),
            ])
            ->emptyStateHeading('Aucun paiement dans cette vue')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
