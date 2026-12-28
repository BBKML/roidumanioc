<?php

namespace App\Filament\Resources\Users\Actions;

use App\Actions\Admin\ManageMember;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * Actions sur un membre — toutes délèguent à ManageMember (mêmes gardes que l'ancien
 * écran). Aucune n'est proposée sur son propre compte.
 */
final class MemberActions
{
    private static function notOwnAccount(User $record): bool
    {
        return $record->id !== auth()->id();
    }

    private static function notify(array $result): void
    {
        $notification = Notification::make()->title($result['message']);
        ($result['ok'] ? $notification->success() : $notification->danger())->send();
    }

    /** Mot de passe temporaire : notification persistante, montrée une seule fois. */
    private static function revealPassword(string $title, string $name, string $password, bool $mailed): void
    {
        Notification::make()
            ->success()
            ->persistent()
            ->title($title)
            ->body("Mot de passe temporaire de {$name} : **{$password}** — ".($mailed
                ? 'déjà envoyé par e-mail.'
                : 'communiquez-le au membre (WhatsApp, téléphone). Il ne sera plus jamais affiché.'))
            ->send();
    }

    public static function create(): Action
    {
        return Action::make('createMember')
            ->label('Nouveau membre')
            ->icon(Heroicon::OutlinedUserPlus)
            ->modalHeading('Créer un compte membre')
            ->modalDescription('Un mot de passe temporaire est généré ; le membre devra le changer. E-mail OU téléphone obligatoire.')
            ->modalSubmitActionLabel('Créer le compte')
            ->schema([
                TextInput::make('name')->label('Nom complet')->required()->maxLength(120),
                Grid::make(2)->schema([
                    TextInput::make('email')->label('E-mail')->email()->maxLength(180),
                    TextInput::make('phone')->label('Téléphone')->tel()->maxLength(20)->placeholder('07 00 00 00 00'),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('city')->label('Ville')->maxLength(120),
                    Select::make('role')->label('Rôle')->options(UserRole::class)->default(UserRole::Apprenant->value)->required()->native(false),
                ]),
            ])
            ->action(function (array $data): void {
                $result = ManageMember::create($data);
                self::revealPassword('Compte créé', $result['user']->name, $result['password'], $result['notified']);
            });
    }

    public static function toggleRole(): Action
    {
        return Action::make('toggleRole')
            ->label(fn (User $record): string => $record->isAdmin() ? 'Retirer le rôle administrateur' : 'Passer administrateur')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('warning')
            ->visible(fn (User $record): bool => self::notOwnAccount($record))
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->isAdmin()
                ? "{$record->name} perdra l'accès au back-office."
                : "{$record->name} aura accès à TOUT le back-office (paiements, membres, contenu).")
            ->action(fn (User $record) => self::notify(ManageMember::toggleRole($record->id, auth()->user())));
    }

    public static function toggleSuspend(): Action
    {
        return Action::make('toggleSuspend')
            ->label(fn (User $record): string => $record->isActive() ? 'Suspendre le compte' : 'Réactiver le compte')
            ->icon(fn (User $record) => $record->isActive() ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->color(fn (User $record): string => $record->isActive() ? 'danger' : 'success')
            ->visible(fn (User $record): bool => self::notOwnAccount($record))
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->isActive()
                ? "{$record->name} sera déconnecté immédiatement et ne pourra plus se connecter."
                : "{$record->name} pourra de nouveau se connecter.")
            ->action(fn (User $record) => self::notify(ManageMember::toggleSuspend($record->id, auth()->user())));
    }

    public static function resetPassword(): Action
    {
        return Action::make('resetPassword')
            ->label('Réinitialiser le mot de passe')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->visible(fn (User $record): bool => self::notOwnAccount($record))
            ->requiresConfirmation()
            ->modalDescription('Un nouveau mot de passe temporaire est généré et l\'ancien cesse de fonctionner.')
            ->action(function (User $record): void {
                $result = ManageMember::resetPassword($record->id, auth()->user());

                $result['ok']
                    ? self::revealPassword('Mot de passe réinitialisé', $record->name, $result['password'], filled($record->email))
                    : self::notify($result);
            });
    }

    public static function clearDeliveryStrikes(): Action
    {
        return Action::make('clearDeliveryStrikes')
            ->label('Réactiver le paiement à la livraison')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (User $record): bool => $record->delivery_strikes > 0)
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => "Remet à zéro les {$record->delivery_strikes} pénalité(s) « client absent » de {$record->name}.")
            ->action(fn (User $record) => self::notify(ManageMember::clearDeliveryStrikes($record->id, auth()->user())));
    }

    public static function delete(): Action
    {
        return Action::make('deleteMember')
            ->label('Supprimer le compte')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (User $record): bool => self::notOwnAccount($record))
            ->requiresConfirmation()
            ->modalDescription('Suppression définitive. Impossible si le membre a un historique de paiements : suspendez-le à la place.')
            ->action(fn (User $record) => self::notify(ManageMember::delete($record->id, auth()->user())));
    }
}
