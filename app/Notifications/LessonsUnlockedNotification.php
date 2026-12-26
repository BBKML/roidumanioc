<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CoursePlayer;
use App\Models\Formation;
use App\Models\Lesson;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Contenu programmé (drip, façon systeme.io) : une ou plusieurs leçons d'une formation
 * viennent de s'ouvrir pour l'apprenant — in-app (cloche), regroupé par formation et par jour
 * pour ne pas envoyer une notification par leçon quand tout un module s'ouvre d'un coup.
 */
class LessonsUnlockedNotification extends Notification
{
    /** @param  Collection<int, Lesson>  $lessons */
    public function __construct(public Formation $formation, public Collection $lessons, public string $unlockedOn) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $first = $this->lessons->first();
        $count = $this->lessons->count();

        return [
            'type' => 'lessons_unlocked',
            'title' => $count > 1 ? "{$count} nouvelles leçons disponibles" : 'Nouvelle leçon disponible',
            'message' => $count > 1
                ? sprintf('« %s » et %d autre(s) leçon(s) de « %s » sont maintenant ouvertes.', $first->title, $count - 1, $this->formation->title)
                : sprintf('La leçon « %s » de « %s » est maintenant ouverte.', $first->title, $this->formation->title),
            'url' => CoursePlayer::getUrl(['formation' => $this->formation, 'lecon' => $first->id]),
            'formation_id' => $this->formation->id,
            'lesson_ids' => $this->lessons->pluck('id')->all(),
            'unlocked_on' => $this->unlockedOn,
        ];
    }
}
