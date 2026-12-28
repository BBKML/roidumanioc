<?php

namespace App\Events;

use App\Models\Collaboration;

/** L'acheteur a confirmé la réception : dernière étape du parcours (Demande → Discussion → Accord → Reçu). */
class CollaborationReceived
{
    public function __construct(public Collaboration $collaboration) {}
}
