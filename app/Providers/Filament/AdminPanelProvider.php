<?php

namespace App\Providers\Filament;

use App\Filament\Espace\Pages\Account;
use App\Filament\Resources\SiteContents\SiteContentResource;
use App\Filament\Support\BrandColors;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Filament\Actions\Action;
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
 * Back-office Filament (`/admin`).
 *
 * - Pas d'écran de connexion propre : l'invité est renvoyé vers la connexion du site
 *   (`route('login')`, e-mail OU téléphone, Google) puis ramené ici — une seule porte
 *   d'entrée pour tout le monde. L'accès est tranché par `User::canAccessPanel()`
 *   (admin ET actif).
 * - `EnsureUserIsActive` est persistant : rejoué à chaque requête Livewire du panneau,
 *   pas seulement au chargement de la page (un compte suspendu en pleine session est
 *   déconnecté au clic suivant, même règle que le reste de l'appli).
 * - `SecurityHeaders` : les routes du panneau n'appartiennent pas au groupe `web`, elles
 *   n'héritent donc pas automatiquement des en-têtes de sécurité — ajouté explicitement.
 * - Police servie par Google Fonts (déjà autorisé par la CSP), pas Bunny Fonts (défaut
 *   Filament, non autorisé).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Le Roi du Manioc')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('img/logo.png'))
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors([
                'primary' => BrandColors::primary(),
                'gray' => Color::Stone,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::hex('#c6952f'),
                'danger' => Color::Rose,
            ])
            ->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->unsavedChangesAlerts()
            ->navigationGroups([
                NavigationGroup::make('Pilotage'),
                NavigationGroup::make('Formations'),
                NavigationGroup::make('Mise en relation'),
                NavigationGroup::make('Boutique & marketplace'),
                // « Pages & blocs » (tous les textes et images du site, en une liste), puis
                // les listes (témoignages, distinctions, partenaires, événements…).
                NavigationGroup::make(SiteContentResource::NAV_GROUP),
                NavigationGroup::make('Campagnes'),
                NavigationGroup::make('Gestion'),
            ])
            ->userMenuItems([
                Action::make('site')
                    ->label('Voir le site public')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn (): string => route('home'))
                    ->openUrlInNewTab(),
                Action::make('account')
                    ->label('Mon compte')
                    ->icon('heroicon-o-user-circle')
                    ->url(fn (): string => Account::getUrl(panel: 'admin')),
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render("@vite('resources/css/filament-admin.css')"))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // « Mon compte » : la même page que dans « Mon espace » (une seule implémentation
            // des règles e-mail/téléphone/mot de passe), servie aussi ici sur /admin/compte
            // pour qu'un admin n'en sorte pas. Hors du menu latéral : menu utilisateur.
            ->pages([Account::class])
            // Connexion en deux étapes (application d'authentification), facultative, que les
            // administrateurs activent dans « Mon compte ». Déclarée sur les DEUX panneaux : la
            // connexion se fait toujours par la page de « Mon espace », qui demande alors le code.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName('Le Roi du Manioc'),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
