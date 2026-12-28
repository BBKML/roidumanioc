<?php

namespace App\Filament\Support;

use App\Models\Collaboration;
use App\Models\CropOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;

/**
 * Résolution d'un litige (Collaboration ou CropOrder) — SEUL pouvoir propre de l'admin sur
 * ces deux objets. Signaler le litige se fait sur l'écran partagé (`isViewerAdmin`) ; ici on
 * le débloque : la machine à états reprend (jamais « terminée » d'office — ce n'est pas à
 * l'admin de décider que les parties se sont entendues).
 */
final class DisputeActions
{
    public static function resolve(string $successMessage): Action
    {
        return Action::make('resolveDispute')
            ->label('Résoudre le litige')
            ->icon('heroicon-m-scale')
            ->color('warning')
            ->visible(fn (Collaboration|CropOrder $record): bool => $record->canResolveDisputeBy(auth()->user()))
            ->modalHeading('Résoudre le litige')
            ->modalDescription('La résolution est journalisée. Les deux parties reprennent ensuite la main.')
            ->modalSubmitActionLabel('Confirmer la résolution')
            ->schema([
                Textarea::make('resolution')
                    ->label('Ce qui a été convenu / constaté')
                    ->required()
                    ->maxLength(500)
                    ->rows(4),
            ])
            ->action(function (Collaboration|CropOrder $record, array $data) use ($successMessage): void {
                Gate::authorize('resolveDispute', $record);

                if ($record->resolveDispute(auth()->user(), $data['resolution'])) {
                    Notification::make()->success()->title($successMessage)->send();

                    return;
                }

                Notification::make()->warning()->title('Ce litige a déjà été traité.')->send();
            });
    }
}
