<?php

namespace App\Filament\Espace\Pages;

use App\Notifications\ConversationMessageSentNotification;
use App\Support\MemberDashboard;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Tableau de bord UNIQUE de « Mon espace » (Phase 15) : formations (toujours), puis
 * section producteur et/ou acheteur selon les profils activés — jamais plusieurs pages de
 * tableau de bord, quel que soit le nombre de rôles du compte.
 *
 * Les chiffres viennent de `App\Support\MemberDashboard` (partagé avec l'ancien espace) ;
 * seuls l'affichage et les adresses des liens sont propres à Filament.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Tableau de bord';

    protected static ?string $navigationLabel = 'Tableau de bord';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.espace.pages.dashboard';

    public static function getUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        return parent::getUrl($parameters, $isAbsolute, $panel ?? 'espace', $tenant, $shouldGuessMissingParameters, $configuration);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Bonjour '.str(Auth::user()->name)->explode(' ')->first().' 🌱';
    }

    public function getSubheading(): ?string
    {
        return 'Voici ce qui vous attend aujourd\'hui sur le royaume.';
    }

    public function getWidgets(): array
    {
        return [];
    }

    /**
     * Un message reçu doit se remarquer dès la connexion (demande explicite, Phase 17) :
     * marquer lu au clic, même mécanique que la cloche — toujours via les notifications du
     * membre connecté, jamais celles d'un autre.
     */
    public function openMessage(string $notificationId): void
    {
        $notification = Auth::user()->notifications()->whereKey($notificationId)->first();

        if (! $notification) {
            return;
        }

        $notification->markAsRead();

        if (is_string($url = $notification->data['url'] ?? null) && $url !== '') {
            $this->redirect($url);
        }
    }

    public function markAllMessagesRead(): void
    {
        Auth::user()->unreadNotifications()
            ->where('type', ConversationMessageSentNotification::class)
            ->update(['read_at' => now()]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();

        return MemberDashboard::data($user, fn (string $kind, $model): string => match ($kind) {
            'request' => ConnectionRequestDetail::getUrl(['connectionRequest' => $model]),
            // Un accord n'a plus de page à lui : tout se suit sur la page de l'affaire.
            'collaboration' => ConnectionRequestDetail::getUrl(['connectionRequest' => $model->connection_request_id]),
        }) + ['user' => $user];
    }
}
