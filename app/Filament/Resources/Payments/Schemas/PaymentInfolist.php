<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Payment;
use App\Support\Money;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Contrôle automatique')
                            ->description("Aide au tri uniquement : confirmez seulement après avoir vu l'argent sur votre compte marchand.")
                            ->icon('heroicon-o-shield-check')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('risk')
                                    ->label('Niveau de risque')
                                    ->state(fn (Payment $record): string => $record->risk())
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => ['high' => 'Élevé', 'medium' => 'Moyen', 'low' => 'Faible'][$state] ?? '—')
                                    ->color(fn (string $state): string => ['high' => 'danger', 'medium' => 'warning', 'low' => 'success'][$state] ?? 'gray'),
                                TextEntry::make('amount_check')
                                    ->label('Montant')
                                    ->state(function (Payment $record): string {
                                        $c = $record->check_result ?? [];

                                        return match ($c['amount'] ?? null) {
                                            'ok' => 'Montant déclaré conforme au prix',
                                            'insufficient' => 'Insuffisant : '.Money::fcfa(abs($c['gap'] ?? 0)).' de moins',
                                            'excess' => 'Supérieur : +'.Money::fcfa(abs($c['gap'] ?? 0)),
                                            default => 'Montant à contrôler',
                                        };
                                    })
                                    ->color(fn (Payment $record): string => $record->isAmountConform() ? 'success' : 'danger')
                                    ->icon(fn (Payment $record): string => $record->isAmountConform() ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle'),
                                TextEntry::make('flags')
                                    ->label('Signaux détectés')
                                    ->state(fn (Payment $record): array => collect($record->flags())
                                        ->reject(fn (string $f) => in_array($f, ['amount_insufficient', 'amount_excess'], true))
                                        ->map(fn (string $f) => Payment::flagLabel($f))
                                        ->values()
                                        ->all())
                                    ->badge()
                                    ->color('warning')
                                    ->placeholder('Aucun signal')
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Paiement')
                            ->icon('heroicon-o-banknotes')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('reference')->label('Référence')->copyable()->weight('bold'),
                                TextEntry::make('label')->label('Objet')->columnSpan(2),
                                TextEntry::make('amount')->label('Prix attendu')->formatStateUsing(fn ($state) => Money::fcfa($state)),
                                TextEntry::make('declared_amount')->label('Montant déclaré')->formatStateUsing(fn ($state) => Money::fcfa($state))->placeholder('—'),
                                TextEntry::make('method')->label('Moyen')->badge()->color('gray'),
                                TextEntry::make('transaction_id')->label('N° de transaction')->copyable()->placeholder('Non fourni'),
                                TextEntry::make('submitted_at')->label('Reçu le')->dateTime('d/m/Y à H:i'),
                                TextEntry::make('status')->label('Statut')->badge(),
                            ]),
                        Section::make('Décision')
                            ->icon('heroicon-o-scale')
                            ->columns(3)
                            ->visible(fn (Payment $record): bool => $record->confirmed_at !== null)
                            ->schema([
                                TextEntry::make('confirmedBy.name')->label('Traité par')->placeholder("L'équipe"),
                                TextEntry::make('confirmed_at')->label('Le')->dateTime('d/m/Y à H:i'),
                                TextEntry::make('rejection_reason')->label('Motif du refus')->placeholder('—'),
                            ]),
                    ]),
                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Client')
                            ->icon('heroicon-o-user')
                            ->schema([
                                TextEntry::make('user.name')->label('Nom')->weight('bold'),
                                TextEntry::make('user.phone')->label('Téléphone')->copyable()->placeholder('—'),
                                TextEntry::make('user.email')->label('E-mail')->copyable()->placeholder('—'),
                            ]),
                        Section::make('Capture du reçu')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                ImageEntry::make('proof')
                                    ->hiddenLabel()
                                    ->state(fn (Payment $record): ?string => $record->proof_path ? route('payments.proof', $record) : null)
                                    ->url(fn (Payment $record): ?string => $record->proof_path ? route('payments.proof', $record) : null, shouldOpenInNewTab: true)
                                    ->imageWidth('100%')
                                    ->imageHeight('auto')
                                    ->visible(fn (Payment $record): bool => $record->proof_path && Str::startsWith((string) $record->proof_mime, 'image/')),
                                TextEntry::make('proof_link')
                                    ->hiddenLabel()
                                    ->state('Ouvrir le document joint')
                                    ->url(fn (Payment $record): string => route('payments.proof', $record), shouldOpenInNewTab: true)
                                    ->icon('heroicon-m-arrow-top-right-on-square')
                                    ->color('primary')
                                    ->visible(fn (Payment $record): bool => $record->proof_path && ! Str::startsWith((string) $record->proof_mime, 'image/')),
                                TextEntry::make('no_proof')
                                    ->hiddenLabel()
                                    ->state('Capture non téléversée — le client l\'a peut-être envoyée sur WhatsApp.')
                                    ->color('gray')
                                    ->visible(fn (Payment $record): bool => blank($record->proof_path)),
                            ]),
                    ]),
            ]);
    }
}
