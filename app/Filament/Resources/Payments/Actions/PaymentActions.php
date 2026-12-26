<?php

namespace App\Filament\Resources\Payments\Actions;

use App\Actions\Admin\DecidePayment;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Actions « Confirmer » / « Refuser » d'un paiement, partagées par la liste et la fiche.
 *
 * Confirmer exige de cocher « j'ai vérifié la réception » (même garde-fou que l'ancien
 * écran) : le contrôle automatique n'est qu'une aide au tri, seule la réception réelle
 * de l'argent sur le compte marchand autorise le déblocage.
 */
final class PaymentActions
{
    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Confirmer')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::AVerifier)
            ->modalHeading(fn (Payment $record): string => 'Confirmer le paiement '.$record->reference)
            ->modalDescription('Confirmer débloque immédiatement la formation ou la commande du client. Cette action est définitive.')
            ->modalSubmitActionLabel("J'ai reçu l'argent — confirmer")
            ->schema(fn (Payment $record): array => [
                Checkbox::make('received')
                    ->label("J'ai vérifié la réception de ".Money::fcfa($record->amount).' sur le compte '.$record->method->label())
                    ->accepted()
                    ->validationMessages(['accepted' => 'Cochez la case après avoir vérifié la réception réelle de l\'argent.']),
            ])
            ->action(function (Payment $record): void {
                if (DecidePayment::confirm($record, auth()->user())) {
                    Notification::make()->success()
                        ->title("Paiement {$record->reference} confirmé")
                        ->body('Accès débloqué, le client est prévenu par e-mail.')
                        ->send();

                    return;
                }

                Notification::make()->danger()
                    ->title('Confirmation impossible')
                    ->body('Ce paiement a déjà été traité, ou il s\'agit de votre propre paiement.')
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Refuser')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::AVerifier)
            ->modalHeading(fn (Payment $record): string => 'Refuser le paiement '.$record->reference)
            ->modalSubmitActionLabel('Confirmer le refus')
            ->schema([
                Textarea::make('reason')
                    ->label('Motif du refus (communiqué au client)')
                    ->placeholder('Ex : aucun versement retrouvé sur le compte Wave à cette date.')
                    ->required()
                    ->minLength(5)
                    ->maxLength(300)
                    ->rows(3),
            ])
            ->action(function (Payment $record, array $data): void {
                if (DecidePayment::reject($record, auth()->user(), $data['reason'])) {
                    Notification::make()->success()->title("Paiement {$record->reference} refusé")->send();

                    return;
                }

                Notification::make()->danger()
                    ->title('Refus impossible')
                    ->body('Ce paiement a déjà été traité, ou il s\'agit de votre propre paiement.')
                    ->send();
            });
    }
}
