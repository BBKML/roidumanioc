<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CoursePlayer;
use App\Models\Enrollment;
use Illuminate\Notifications\Notification;

/** Un administrateur a ouvert (ou renvoyé) l'accès à une formation — in-app (cloche). */
class FormationAccessGrantedNotification extends Notification
{
    public function __construct(public Enrollment $enrollment) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $formation = $this->enrollment->formation;

        return [
            'type' => 'formation_access_granted',
            'title' => 'Nouvelle formation disponible 🎓',
            'message' => sprintf('Vous avez maintenant accès à « %s ».', $formation->title)
                .($this->enrollment->expires_at ? ' Accès jusqu\'au '.$this->enrollment->expires_at->translatedFormat('d F Y').'.' : ''),
            'url' => CoursePlayer::getUrl(['formation' => $formation]),
        ];
    }
}
