<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsBuyer;
use App\Http\Middleware\EnsureUserIsProducer;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
            'producer' => EnsureUserIsProducer::class,
            'buyer' => EnsureUserIsBuyer::class,
        ]);

        // Domaine refusé s'il n'est pas celui du site (APP_URL, sous-domaines et version avec
        // ou sans « www » compris) : sinon un en-tête Host forgé ferait pointer les liens des
        // e-mails (mot de passe oublié…) vers un autre site. Sans effet en local et en test.
        $middleware->trustHosts(at: function (): array {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            return $host ? ['^(.+\\.)?'.preg_quote(preg_replace('/^www\\./i', '', $host)).'$'] : [];
        });

        // Changer son mot de passe déconnecte ses autres appareils PARTOUT (Auth::
        // logoutOtherDevices) : les panneaux Filament le font déjà, ceci couvre aussi les
        // routes du site (vidéos de leçon, preuves de paiement…).
        $middleware->authenticateSessions();

        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
