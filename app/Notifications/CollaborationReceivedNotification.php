<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CollaborationDetail;
use App\Models\Collaboration;
use Illuminate\Notifications\Notification;

/** In-app uniquement (pas un événement à fort enjeu : l'affaire est close, rien à faire d'urgent). */
class CollaborationReceivedNotification extends Notification
{
    public function __construct(public Collaboration $collaboration) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'collaboration_received',
            'title' => 'Marchandise reçue',
            'message' => sprintf(
                "L'acheteur a confirmé la réception de « %s ». Vous pouvez lui laisser un avis.",
                $this->collaboration->agreed_product,
            ),
            'url' => CollaborationDetail::getUrl(['collaboration' => $this->collaboration]),
        ];
    }
}
