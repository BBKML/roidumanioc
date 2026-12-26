<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * Aiguillage post-connexion selon le rôle.
 * (Contrôleur invocable plutôt qu'une closure : permet `route:cache` en production.)
 */
class DashboardController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        // Admin → tableau de bord du back-office Filament (/admin).
        return redirect()->route(
            auth()->user()->isAdmin() ? 'filament.admin.pages.dashboard' : 'learner.dashboard'
        );
    }
}
