<?php

namespace App\Listeners;

use App\Events\CollaborationReceived;
use App\Notifications\CollaborationReceivedNotification;

/**
 * « Marchandise reçue » : in-app, vers le producteur (seul l'acheteur peut confirmer la
 * réception, cf. Collaboration::canMarkReceivedBy()) — l'invite aussi à laisser un avis.
 */
class SendCollaborationReceivedNotification
{
    public function handle(CollaborationReceived $event): void
    {
        $event->collaboration->producerProfile->user
            ->notify(new CollaborationReceivedNotification($event->collaboration));
    }
}
