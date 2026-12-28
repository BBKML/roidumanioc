<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

/*
| Connexion / inscription / mot de passe oublié : les écrans sont désormais les pages
| Filament de « Mon espace » (App\Providers\Filament\EspacePanelProvider). Les anciennes
| adresses restent les points d'entrée nommés du site (`route('login')` est la cible de
| redirection de tout invité, y compris depuis /admin) et redirigent vers elles — l'adresse
| demandée avant la connexion (`url.intended`, en session) survit à la redirection. Les
| POST historiques restent en place pendant la transition.
*/
// `reflash()` : un message posé juste avant (compte suspendu, échec Google…) doit survivre
// à ce saut supplémentaire jusqu'à l'écran Filament qui l'affiche.
$toEspace = function (string $url) {
    session()->reflash();

    return redirect()->to($url);
};

// Les POST historiques sont limités (6/min par adresse, un compteur par usage — le 3e
// paramètre de throttle, sans quoi toutes les limites « 6,1 » du site partageraient le même
// compteur) : création de comptes en masse, e-mails de réinitialisation répétés, essais de
// mots de passe.
Route::middleware('guest')->group(function () use ($toEspace) {
    Route::get('register', fn () => $toEspace(Filament::getPanel('espace')->getRegistrationUrl()))
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1,register');

    Route::get('login', fn () => $toEspace(Filament::getPanel('espace')->getLoginUrl()))
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', fn () => $toEspace(Filament::getPanel('espace')->getRequestPasswordResetUrl()))
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1,password-reset')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1,password-reset')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->middleware('throttle:6,1,password-check');

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1,password-check')
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
