<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Commande')
                    ->icon('heroicon-o-shopping-cart')
                    ->columnSpan(2)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('reference')->label('Référence')->copyable()->weight('bold'),
                        TextEntry::make('status')->label('Statut')->badge(),
                        TextEntry::make('payment_mode')->label('Paiement')->badge()->color('gray'),
                        TextEntry::make('item_label')->label('Article')->columnSpan(2),
                        TextEntry::make('quantity')->label('Quantité'),
                        TextEntry::make('amount')->label('Sous-total')->formatStateUsing(fn ($state) => Money::fcfa($state)),
                        TextEntry::make('delivery_fee')->label('Livraison')->formatStateUsing(fn ($state) => $state ? Money::fcfa($state) : 'À convenir'),
                        TextEntry::make('total')->label('Total')->state(fn (Order $record) => Money::fcfa($record->total()))->weight('bold'),
                        TextEntry::make('ordered_at')->label('Passée le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('delivered_at')->label('Livrée le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                        TextEntry::make('handledBy.name')->label('Traitée par')->placeholder('—'),
                        TextEntry::make('customer_note')->label('Note du client')->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make('Client & livraison')
                    ->icon('heroicon-o-map-pin')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('customer_name')->label('Client')->weight('bold'),
                        TextEntry::make('contact_phone')->label('Téléphone')->copyable()->placeholder('—'),
                        TextEntry::make('user.email')->label('E-mail')->copyable()->placeholder('—'),
                        TextEntry::make('delivery_address')->label('Adresse')
                            ->state(fn (Order $record) => trim($record->delivery_address.', '.$record->delivery_city, ', '))
                            ->placeholder('—'),
                        TextEntry::make('user.delivery_strikes')->label('Pénalités « client absent »')
                            ->badge()->color(fn ($state) => $state >= 2 ? 'danger' : ($state ? 'warning' : 'gray')),
                    ]),
            ]);
    }
}
