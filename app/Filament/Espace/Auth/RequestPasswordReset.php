<?php

namespace App\Filament\Espace\Auth;

use App\Filament\Espace\Auth\Concerns\UsesVisitorLocale;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;

/** Mot de passe oublié — page Filament d'origine, dans la langue choisie par le visiteur. */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    use UsesVisitorLocale;
}
