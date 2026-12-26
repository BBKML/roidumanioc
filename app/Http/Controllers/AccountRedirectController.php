<?php

namespace App\Http\Controllers;

use App\Filament\Espace\Pages\Account;
use Illuminate\Http\RedirectResponse;

/**
 * /mon-compte → la page « Mon compte » Filament du bon panneau : le back-office pour un
 * admin (il y reste), « Mon espace » pour tout autre membre.
 */
class AccountRedirectController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->to(Account::getUrl(panel: auth()->user()->isAdmin() ? 'admin' : 'espace'));
    }
}
