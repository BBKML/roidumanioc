<?php

namespace App\Filament\Espace\Concerns;

use App\Filament\Espace\Pages\BuyerProfileSettings;
use Filament\Notifications\Notification;

/**
 * Pages réservées aux membres qui ont activé leur espace acheteur (besoins, favoris, demandes…).
 * Même comportement que le middleware `buyer` de l'ancien espace : sans profil, on
 * explique et on renvoie vers le formulaire d'activation plutôt qu'une erreur 403. Rejoué
 * à chaque requête Livewire de la page (`hydrate`), pas seulement au chargement.
 */
trait RequiresBuyerProfile
{
    public function mountRequiresBuyerProfile(): void
    {
        $this->ensureBuyerProfile();
    }

    public function hydrateRequiresBuyerProfile(): void
    {
        $this->ensureBuyerProfile();
    }

    protected function ensureBuyerProfile(): void
    {
        if (auth()->user()?->isBuyer()) {
            return;
        }

        Notification::make()
            ->title('Activez d\'abord votre profil acheteur pour accéder à cette page.')
            ->warning()
            ->send();

        $this->redirect(BuyerProfileSettings::getUrl());
    }
}
