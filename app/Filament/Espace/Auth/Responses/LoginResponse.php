<?php

namespace App\Filament\Espace\Auth\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Après connexion : l'adresse demandée avant la connexion en priorité (« S'inscrire à
 * cette formation », un lien d'e-mail vers /admin/paiements/…) ; sinon le back-office pour
 * un administrateur, « Mon espace » pour tous les autres.
 */
class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $default = $request->user()?->isAdmin()
            ? Filament::getPanel('admin')->getUrl()
            : Filament::getPanel('espace')->getUrl();

        return redirect()->intended($default);
    }
}
