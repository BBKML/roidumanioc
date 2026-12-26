<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderPaymentMode;
use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Models\Order;
use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'handledBy']))
            ->defaultSort('ordered_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Réf.')->searchable()->sortable()->copyable()->weight('bold'),
                TextColumn::make('customer_name')
                    ->label('Client')
                    ->searchable(['customer_name', 'contact_phone'])
                    ->description(fn (Order $record): ?string => $record->contact_phone),
                TextColumn::make('item_label')
                    ->label('Article')
                    ->searchable()
                    ->limit(40)
                    ->description(fn (Order $record): string => '× '.$record->quantity),
                TextColumn::make('amount')
                    ->label('Total')
                    ->state(fn (Order $record): int => $record->total())
                    ->formatStateUsing(fn ($state): string => Money::fcfa($state))
                    ->sortable(query: fn ($query, string $direction) => $query->orderByRaw('(amount + delivery_fee) '.($direction === 'asc' ? 'asc' : 'desc')))
                    ->alignEnd(),
                TextColumn::make('payment_mode')
                    ->label('Paiement')
                    ->badge()
                    ->color(fn (OrderPaymentMode $state): string => match ($state) {
                        OrderPaymentMode::OnDelivery => 'warning',
                        OrderPaymentMode::Direct => 'gray',
                        default => 'info',
                    })
                    ->description(fn (Order $record): ?string => $record->payment_mode === OrderPaymentMode::Direct ? 'annonce producteur' : null),
                TextColumn::make('delivery_city')->label('Ville')->toggleable()->searchable(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('ordered_at')->label('Passée le')->dateTime('d/m/Y H:i')->sortable()
                    ->description(fn (Order $record): ?string => $record->ordered_at?->diffForHumans()),
            ])
            ->filters([
                SelectFilter::make('payment_mode')->label('Mode de paiement')->options(OrderPaymentMode::class),
            ])
            ->recordActions([
                OrderActions::ship(),
                OrderActions::deliver(),
                ActionGroup::make([
                    ViewAction::make()->label('Voir le détail'),
                    OrderActions::whatsapp(),
                    OrderActions::cancel(),
                ]),
            ])
            ->emptyStateHeading('Aucune commande dans cette vue')
            ->emptyStateIcon('heroicon-o-shopping-cart');
    }
}
