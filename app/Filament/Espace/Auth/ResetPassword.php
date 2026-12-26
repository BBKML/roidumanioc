<?php

namespace App\Filament\Espace\Auth;

use App\Filament\Espace\Auth\Concerns\UsesVisitorLocale;
use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;

/** Nouveau mot de passe — page Filament d'origine, dans la langue choisie par le visiteur. */
class ResetPassword extends BaseResetPassword
{
    use UsesVisitorLocale;
}
