<?php

namespace App\Filament\Resources\ContactMessages\Actions;

use App\Enums\ContactMessageStatus;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;

final class ContactMessageActions
{
    /** Réponse par e-mail depuis l'application → `replied_at` + statut « traité ». */
    public static function reply(): Action
    {
        return Action::make('reply')
            ->label('Répondre par e-mail')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (ContactMessage $record): bool => filled($record->email))
            ->modalHeading(fn (ContactMessage $record): string => 'Répondre à '.$record->name)
            ->modalDescription(fn (ContactMessage $record): string => 'Envoyé à '.$record->email.' — le message d\'origine est cité automatiquement.')
            ->modalSubmitActionLabel('Envoyer la réponse')
            ->schema([
                Textarea::make('body')->label('Votre réponse')->required()->minLength(5)->maxLength(5000)->rows(8),
            ])
            ->action(function (ContactMessage $record, array $data, Action $action): void {
                try {
                    Mail::to($record->email)->send(new ContactReplyMail($record, $data['body']));
                } catch (\Throwable $e) {
                    report($e);
                    Notification::make()->danger()
                        ->title("L'e-mail n'a pas pu partir")
                        ->body('Réessayez ou répondez depuis votre boîte e-mail.')
                        ->send();
                    $action->halt();
                }

                $record->markHandled(auth()->user(), replied: true);
                Notification::make()->success()->title("Réponse envoyée à {$record->email}")->send();
            });
    }

    public static function note(): Action
    {
        return Action::make('note')
            ->label('Note interne')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->fillForm(fn (ContactMessage $record): array => ['admin_note' => $record->admin_note])
            ->schema([
                Textarea::make('admin_note')->label('Note (visible seulement par l\'équipe)')->maxLength(2000)->rows(4),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                $record->update(['admin_note' => $data['admin_note'] ?: null]);
                Notification::make()->success()->title('Note enregistrée')->send();
            });
    }

    public static function markHandled(): Action
    {
        return Action::make('markHandled')
            ->label('Marquer traité')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (ContactMessage $record): bool => in_array($record->status, [ContactMessageStatus::Nouveau, ContactMessageStatus::Lu], true))
            ->action(function (ContactMessage $record): void {
                $record->markHandled(auth()->user());
                Notification::make()->success()->title('Message marqué traité')->send();
            });
    }

    public static function markSpam(): Action
    {
        return Action::make('markSpam')
            ->label('Spam')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (ContactMessage $record): bool => $record->status !== ContactMessageStatus::Spam)
            ->action(function (ContactMessage $record): void {
                $record->markSpam(auth()->user());
                Notification::make()->success()->title('Message classé en spam')->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('Rouvrir')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (ContactMessage $record): bool => in_array($record->status, [ContactMessageStatus::Traite, ContactMessageStatus::Spam], true))
            ->action(function (ContactMessage $record): void {
                $record->reopen();
                Notification::make()->success()->title('Message rouvert')->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('success')
            ->url(fn (ContactMessage $record): ?string => $record->whatsappLink(), shouldOpenInNewTab: true)
            ->visible(fn (ContactMessage $record): bool => filled($record->whatsappLink()));
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()->label('Supprimer');
    }
}
