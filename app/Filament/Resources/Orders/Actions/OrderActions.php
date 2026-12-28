<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Actions\Admin\HandleOrder;
use App\Enums\OrderPaymentMode;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Actions de suivi d'une commande, partagées par la liste et la fiche. */
final class OrderActions
{
    public static function ship(): Action
    {
        return Action::make('ship')
            ->label(fn (Order $record): string => $record->payment_mode === OrderPaymentMode::Direct ? 'Marquer en cours' : 'Marquer expédiée')
            ->icon(Heroicon::OutlinedTruck)
            ->color('info')
            ->visible(fn (Order $record): bool => HandleOrder::canShip($record))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => 'Commande '.$record->reference.' — en livraison ?')
            ->modalDescription('Le client est prévenu par e-mail.')
            ->action(function (Order $record): void {
                HandleOrder::ship($record, auth()->user())
                    ? Notification::make()->success()->title("Commande {$record->reference} en livraison")->send()
                    : Notification::make()->danger()->title('Action impossible dans ce statut')->send();
            });
    }

    public static function deliver(): Action
    {
        return Action::make('deliver')
            ->label(fn (Order $record): string => $record->payment_mode === OrderPaymentMode::Direct ? 'Marquer conclue' : 'Marquer livrée')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Order $record): bool => HandleOrder::canDeliver($record))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => 'Commande '.$record->reference.' — livrée ?')
            ->modalDescription(fn (Order $record): string => $record->isPayOnDelivery()
                ? 'Confirmez que le client a bien payé à la livraison. Le client est prévenu par e-mail.'
                : 'Le client est prévenu par e-mail.')
            ->action(function (Order $record): void {
                HandleOrder::deliver($record, auth()->user())
                    ? Notification::make()->success()->title("Commande {$record->reference} livrée")->send()
                    : Notification::make()->danger()->title('Action impossible dans ce statut')->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('Prévenir sur WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('success')
            ->url(fn (Order $record): ?string => $record->whatsappLink(), shouldOpenInNewTab: true)
            ->visible(fn (Order $record): bool => filled($record->contact_phone) && $record->status->isOpen());
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Annuler')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->status->isOpen())
            ->modalHeading(fn (Order $record): string => 'Annuler la commande '.$record->reference)
            ->modalDescription('Le stock est réintégré automatiquement et le client est prévenu par e-mail.')
            ->modalSubmitActionLabel("Confirmer l'annulation")
            ->schema([
                Radio::make('reason')
                    ->label('Motif')
                    ->options(HandleOrder::CANCEL_REASONS)
                    ->descriptions([
                        'no_show' => 'Ajoute une pénalité au client : à 2, il ne peut plus payer à la livraison.',
                    ])
                    ->default('other')
                    ->required(),
            ])
            ->action(function (Order $record, array $data): void {
                HandleOrder::cancel($record, auth()->user(), $data['reason'])
                    ? Notification::make()->success()->title("Commande {$record->reference} annulée")->body('Stock réintégré.')->send()
                    : Notification::make()->danger()->title('Cette commande est déjà clôturée')->send();
            });
    }
}
