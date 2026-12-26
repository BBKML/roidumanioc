<?php

namespace App\Filament\Espace\Concerns;

use App\Filament\Espace\Pages\ProducerProfileSettings;
use Filament\Notifications\Notification;

/**
 * Pages réservées aux membres qui ont activé leur espace producteur (offres, demandes…).
 * Même comportement que le middleware `producer` de l'ancien espace : sans profil, on
 * explique et on renvoie vers le formulaire d'activation plutôt qu'une erreur 403. Rejoué
 * à chaque requête Livewire de la page (`hydrate`), pas seulement au chargement.
 */
trait RequiresProducerProfile
{
    public function mountRequiresProducerProfile(): void
    {
        $this->ensureProducerProfile();
    }

    public function hydrateRequiresProducerProfile(): void
    {
        $this->ensureProducerProfile();
    }

    protected function ensureProducerProfile(): void
    {
        if (auth()->user()?->isProducer()) {
            return;
        }

        Notification::make()
            ->title('Activez d\'abord votre profil producteur pour accéder à cette page.')
            ->warning()
            ->send();

        $this->redirect(ProducerProfileSettings::getUrl());
    }
}
