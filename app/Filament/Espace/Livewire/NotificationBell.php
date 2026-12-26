<?php

namespace App\Filament\Espace\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Cloche de « Mon espace » (barre du haut). Lit les notifications natives Laravel
 * (`notifications`, §24) au format maison `['type','title','message','url']` — d'où une
 * cloche dédiée plutôt que le centre de notifications Filament, qui n'affiche que des
 * notifications au format Filament.
 *
 * `markAsRead()` / `markAllAsRead()` passent toujours par `auth()->user()->notifications()` :
 * un membre ne peut jamais marquer comme lue la notification d'un autre.
 */
class NotificationBell extends Component
{
    /** Les 10 plus récentes — une cloche n'est pas un centre de notifications complet. */
    private const RECENT_LIMIT = 10;

    public function markAsRead(string $notificationId): void
    {
        auth()->user()->notifications()->whereKey($notificationId)->first()?->markAsRead();
    }

    public function open(string $notificationId): void
    {
        $notification = auth()->user()->notifications()->whereKey($notificationId)->first();

        if (! $notification) {
            return;
        }

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        if (is_string($url) && $url !== '') {
            $this->redirect($url);
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('filament.espace.livewire.notification-bell', [
            'recent' => $user->notifications()->latest()->limit(self::RECENT_LIMIT)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
