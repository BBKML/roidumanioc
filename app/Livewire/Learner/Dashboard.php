<?php

namespace App\Livewire\Learner;

use App\Notifications\ConversationMessageSentNotification;
use App\Support\MemberDashboard;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Tableau de bord UNIQUE de l'espace apprenant (Phase 15 — audit UX : un compte cumulant
 * producteur ET/OU acheteur voyait jusque-là un lien de menu distinct par espace, dont
 * DEUX portant le même libellé « Tableau de bord » — confusion signalée en usage réel).
 * Cette page réunit désormais tout ce qui s'applique au compte connecté : progression des
 * formations (toujours), + section « Espace producteur » (si `isProducer()`) et/ou
 * « Espace acheteur » (si `isBuyer()`) — jamais plusieurs pages de tableau de bord.
 * Remplace les anciens App\Livewire\Producer\Dashboard / Buyer\Dashboard (supprimés).
 */
#[Layout('components.layouts.learner')]
class Dashboard extends Component
{
    /**
     * Un message reçu (offre/besoin en négociation) doit se remarquer dès la connexion,
     * pas seulement dans la petite cloche du topbar — demande explicite : « le message
     * envoyé par acheteurs ou producteurs [doit] attirer l'attention une fois connecté
     * dans son tableau de bord ». Marque lu au clic, même mécanique que NotificationBell.
     */
    public function markMessageRead(string $notificationId): void
    {
        Auth::user()->notifications()->whereKey($notificationId)->first()?->markAsRead();
    }

    public function markAllMessagesRead(): void
    {
        Auth::user()->unreadNotifications()
            ->where('type', ConversationMessageSentNotification::class)
            ->update(['read_at' => now()]);
    }

    public function render()
    {
        $data = MemberDashboard::data(Auth::user(), fn (string $kind, $model): string => match ($kind) {
            'request' => route('learner.requests.show', $model),
            'collaboration' => route('learner.collaborations.show', $model),
        });

        return view('livewire.learner.dashboard', $data);
    }
}
