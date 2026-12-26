<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Identité')
                    ->icon('heroicon-o-user')
                    ->columnSpan(2)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Nom')->weight('bold'),
                        TextEntry::make('phone')->label('Téléphone')->copyable()->placeholder('—'),
                        TextEntry::make('email')->label('E-mail')->copyable()->placeholder('—'),
                        TextEntry::make('city')->label('Ville')->placeholder('—'),
                        TextEntry::make('role')->label('Rôle')->badge(),
                        TextEntry::make('status')->label('Statut')->badge(),
                        TextEntry::make('created_at')->label('Inscrit le')->dateTime('d/m/Y'),
                        TextEntry::make('provider')->label('Connexion')->formatStateUsing(fn ($state) => $state === 'google' ? 'Google' : 'Mot de passe')->placeholder('Mot de passe'),
                        TextEntry::make('password_changed_at')->label('Mot de passe changé le')->dateTime('d/m/Y')->placeholder('Mot de passe temporaire'),
                    ]),
                Section::make('Activité')
                    ->icon('heroicon-o-chart-bar')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('producer')
                            ->label('Espace producteur')
                            ->state(fn (User $record): string => $record->producerProfile
                                ? $record->producerProfile->business_name.($record->producerProfile->isVerified() ? ' ✓ vérifié' : '')
                                : 'Non activé')
                            ->url(fn (User $record): ?string => $record->producerProfile
                                ? ProducerProfileResource::getUrl('view', ['record' => $record->producerProfile])
                                : null),
                        TextEntry::make('buyer')
                            ->label('Espace acheteur')
                            ->state(fn (User $record): string => $record->buyerProfile ? ($record->buyerProfile->company_name ?: 'Activé') : 'Non activé'),
                        TextEntry::make('delivery_strikes')
                            ->label('Pénalités « client absent »')
                            ->badge()
                            ->color(fn ($state) => $state >= 2 ? 'danger' : ($state ? 'warning' : 'gray'))
                            ->helperText(fn (User $record): ?string => $record->canPayOnDelivery() ? null : 'Paiement à la livraison bloqué'),
                    ]),
            ]);
    }
}
