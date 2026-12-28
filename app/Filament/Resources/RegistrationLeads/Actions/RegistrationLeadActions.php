<?php

namespace App\Filament\Resources\RegistrationLeads\Actions;

use App\Enums\RegistrationLeadStatus;
use App\Models\RegistrationLead;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Suivi manuel d'un prospect de campagne : nouveau → contacté → inscrit / abandonné. */
final class RegistrationLeadActions
{
    public static function markContacted(): Action
    {
        return Action::make('markContacted')->label('Marquer contacté')->icon(Heroicon::OutlinedPhone)->color('info')
            ->visible(fn (RegistrationLead $record): bool => $record->status === RegistrationLeadStatus::Nouveau)
            ->action(function (RegistrationLead $record): void {
                $record->markContacted(auth()->user());
                Notification::make()->success()->title('Prospect marqué contacté')->send();
            });
    }

    public static function markEnrolled(): Action
    {
        return Action::make('markEnrolled')->label('Marquer inscrit')->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (RegistrationLead $record): bool => in_array($record->status, [RegistrationLeadStatus::Nouveau, RegistrationLeadStatus::Contacte], true))
            ->action(function (RegistrationLead $record): void {
                $record->markEnrolled(auth()->user());
                Notification::make()->success()->title('Prospect marqué inscrit')->send();
            });
    }

    public static function markAbandoned(): Action
    {
        return Action::make('markAbandoned')->label('Abandonné')->icon(Heroicon::OutlinedXCircle)->color('gray')
            ->visible(fn (RegistrationLead $record): bool => in_array($record->status, [RegistrationLeadStatus::Nouveau, RegistrationLeadStatus::Contacte], true))
            ->action(function (RegistrationLead $record): void {
                $record->markAbandoned(auth()->user());
                Notification::make()->success()->title('Prospect marqué abandonné')->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')->label('Rouvrir')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->visible(fn (RegistrationLead $record): bool => $record->status !== RegistrationLeadStatus::Nouveau)
            ->action(function (RegistrationLead $record): void {
                $record->reopen();
                Notification::make()->success()->title('Prospect rouvert')->send();
            });
    }

    public static function note(): Action
    {
        return Action::make('note')->label('Note interne')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->fillForm(fn (RegistrationLead $record): array => ['admin_note' => $record->admin_note])
            ->schema([
                Textarea::make('admin_note')->label('Note (visible seulement par l\'équipe)')->maxLength(2000)->rows(4),
            ])
            ->action(function (RegistrationLead $record, array $data): void {
                $record->update(['admin_note' => $data['admin_note'] ?: null]);
                Notification::make()->success()->title('Note enregistrée')->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('success')
            ->url(fn (RegistrationLead $record): ?string => $record->whatsappLink(), shouldOpenInNewTab: true)
            ->visible(fn (RegistrationLead $record): bool => filled($record->whatsappLink()));
    }

    public static function email(): Action
    {
        return Action::make('email')->label('E-mail')->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->url(fn (RegistrationLead $record): ?string => $record->mailtoLink())
            ->visible(fn (RegistrationLead $record): bool => filled($record->email));
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()->label('Supprimer');
    }
}
