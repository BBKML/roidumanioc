<?php

namespace App\Filament\Espace\Auth\Responses;

use Filament\Auth\Http\Responses\Contracts\RegistrationResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Après inscription : l'adresse demandée avant (ex. « S'inscrire à cette formation ») en
 * priorité, sinon le formulaire d'activation producteur/acheteur choisi, sinon l'accueil
 * de « Mon espace ».
 */
class RegistrationResponse implements Responsable
{
    public function __construct(private readonly ?string $fallback = null) {}

    public function toResponse($request): RedirectResponse|Redirector
    {
        return redirect()->intended($this->fallback ?? Filament::getPanel('espace')->getUrl());
    }
}
