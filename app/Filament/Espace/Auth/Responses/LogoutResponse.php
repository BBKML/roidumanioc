<?php

namespace App\Filament\Espace\Auth\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as Responsable;
use Illuminate\Http\RedirectResponse;

/**
 * Déconnexion (depuis l'un ou l'autre panneau) : retour à l'accueil du site, comme
 * l'ancienne déconnexion — pas sur un écran de connexion.
 */
class LogoutResponse implements Responsable
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('home');
    }
}
