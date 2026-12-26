<?php

namespace App\Filament\Espace\Auth\Concerns;

use App\Http\Middleware\SetLocale;

/**
 * Écrans de connexion / inscription / mot de passe oublié : bilingues FR/EN comme l'étaient
 * les anciens écrans (cookie `locale`, bascule par drapeaux). Les routes du panneau ne
 * passent pas par le groupe `web`, donc pas par `SetLocale` : la langue est appliquée ici, à
 * chaque requête du composant (affichage ET envoi du formulaire). Volontairement limité à
 * ces écrans — le reste de « Mon espace » reste en français, comme l'ancien espace.
 */
trait UsesVisitorLocale
{
    public function bootUsesVisitorLocale(): void
    {
        SetLocale::applyFrom(request());
    }
}
