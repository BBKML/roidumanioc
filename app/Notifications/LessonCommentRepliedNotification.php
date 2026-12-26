<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CoursePlayer;
use App\Models\LessonComment;
use Illuminate\Notifications\Notification;

/** L'équipe a répondu à la question d'un apprenant sous une leçon — in-app (cloche). */
class LessonCommentRepliedNotification extends Notification
{
    public function __construct(public LessonComment $reply) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $lesson = $this->reply->lesson;

        return [
            'type' => 'lesson_comment_replied',
            'title' => 'Réponse à votre question',
            'message' => sprintf('L\'équipe a répondu à votre commentaire sur la leçon « %s ».', $lesson->title),
            'url' => CoursePlayer::getUrl(['formation' => $lesson->formation, 'lecon' => $lesson->id]),
        ];
    }
}
