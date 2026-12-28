<?php

namespace App\Providers\Filament;

use App\Filament\Espace\Auth\Login;
use App\Filament\Espace\Auth\Register;
use App\Filament\Espace\Auth\RequestPasswordReset;
use App\Filament\Espace\Auth\ResetPassword;
use App\Filament\Espace\Auth\Responses\LoginResponse;
use App\Filament\Espace\Auth\Responses\LogoutResponse;
use App\Filament\Support\BrandColors;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * « Mon espace » (`/mon-espace`) : le tableau de bord de TOUS les membres — apprenants,
 * producteurs et acheteurs (un même compte peut cumuler les trois) —, en Filament comme le
 * back-office.
 *
 * - C'est aussi LA porte d'entrée du site : connexion (e-mail OU téléphone, Google),
 *   inscription et mot de passe oublié sont des pages Filament de ce panneau ; les
 *   anciennes adresses `/login`, `/register`, `/forgot-password` y redirigent. Un
 *   administrateur se connecte ici comme tout le monde et `LoginResponse` l'envoie sur
 *   `/admin` (le panneau admin n'a pas d'écran de connexion propre).
 * - Accès : `User::canAccessPanel()` — tout compte actif. Un compte suspendu ne peut ni se
 *   connecter (message explicite, cf. `Login`) ni continuer une session ouverte
 *   (`EnsureUserIsActive`, persistant : rejoué à chaque requête Livewire du panneau).
 * - Les règles métier ne vivent pas ici : chaque écran appelle les mêmes actions et
 *   méthodes de modèle que l'ancien espace (`App\Actions\*`, `ConnectionRequest::accept()`,
 *   `Curriculum`…). L'ancien espace Livewire reste joignable sur `/mon-espace-ancien` le
 *   temps de la validation client, puis sera supprimé.
 * - Thème Vite dédié (`resources/css/filament/espace/theme.css`, Tailwind v4) : les écrans
 *   sur mesure (lecteur de cours, négociation…) peuvent utiliser les classes Tailwind.
 */
class EspacePanelProvider extends PanelProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        // Petits composants Blade des écrans sur mesure : <x-espace::status>, <x-espace::stat>…
        Blade::anonymousComponentPath(resource_path('views/filament/espace/components'), 'espace');
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('espace')
            ->path('mon-espace')
            ->login(Login::class)
            ->loginRouteSlug('connexion')
            ->registration(Register::class)
            ->registrationRouteSlug('inscription')
            ->passwordReset(RequestPasswordReset::class, ResetPassword::class)
            ->passwordResetRoutePrefix('mot-de-passe')
            ->passwordResetRequestRouteSlug('oublie')
            ->passwordResetRouteSlug('nouveau')
            ->revealablePasswords()
            // Connexion en deux étapes (application d'authentification), facultative, que les
            // administrateurs activent dans « Mon compte ». Déclarée sur les DEUX panneaux : la
            // connexion se fait toujours par la page de « Mon espace », qui demande alors le code.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName('Le Roi du Manioc'),
            ])
            ->brandName('Le Roi du Manioc')
            ->brandLogo(fn () => view('filament.brand', ['tag' => 'Mon espace']))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('img/logo.png'))
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->viteTheme('resources/css/filament/espace/theme.css')
            ->colors([
                'primary' => BrandColors::primary(),
                'gray' => Color::Stone,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::hex('#c6952f'),
                'danger' => Color::Rose,
            ])
            ->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)
            ->maxContentWidth(Width::SevenExtraLarge)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->databaseNotifications(false)
            ->unsavedChangesAlerts()
            // Chaque groupe n'apparaît que s'il a au moins une entrée pour ce membre
            // (`App\Support\MemberSpaces`) : un acheteur de formation ne voit que « Formations »
            // et « Compte ».
            ->navigationGroups([
                NavigationGroup::make('Espace producteur'),
                NavigationGroup::make('Espace acheteur'),
                NavigationGroup::make('Formations'),
                NavigationGroup::make('Marketplace'),
                NavigationGroup::make('Compte'),
            ])
            ->userMenuItems([
                Action::make('admin')
                    ->label('Administration')
                    ->icon('heroicon-o-shield-check')
                    ->url(fn (): string => route('filament.admin.pages.dashboard'))
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
                Action::make('site')
                    ->label('Voir le site public')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn (): string => route('home'))
                    ->openUrlInNewTab(),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render("@vite('resources/css/filament-admin.css')"))
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.espace.auth.before-form', ['google' => true])->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE,
                fn (): string => view('filament.espace.auth.before-form', ['google' => true])->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE,
                fn (): string => view('filament.espace.auth.before-form', ['google' => false, 'phoneOnlyNotice' => true])->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => Blade::render('@livewire(\App\Filament\Espace\Livewire\NotificationBell::class)'),
            )
            ->discoverResources(in: app_path('Filament/Espace/Resources'), for: 'App\Filament\Espace\Resources')
            ->discoverPages(in: app_path('Filament/Espace/Pages'), for: 'App\Filament\Espace\Pages')
            ->discoverWidgets(in: app_path('Filament/Espace/Widgets'), for: 'App\Filament\Espace\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                // Ici, avant Authenticate (que Laravel remonte de toute façon en tête via la
                // priorité des middlewares) : un compte suspendu est déconnecté et renvoyé vers
                // la connexion avec un message, au lieu d'un 403 sec — Authenticate refuse
                // l'accès dès que canAccessPanel() est faux. Rejoué à chaque requête Livewire.
                EnsureUserIsActive::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                SecurityHeaders::class,
            ])
            ->persistentMiddleware([EnsureUserIsActive::class])
            ->authMiddleware([
                Authenticate::class,
            ], isPersistent: true);
    }
}
