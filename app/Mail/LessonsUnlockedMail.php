<?php

namespace App\Mail;

use App\Models\Formation;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** Leçons programmées qui viennent de s'ouvrir (systeme.io prévient aussi par e-mail). */
class LessonsUnlockedMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, Lesson>  $lessons */
    public function __construct(public User $user, public Formation $formation, public Collection $lessons) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->lessons->count() > 1 ? 'Nouvelles leçons disponibles' : 'Nouvelle leçon disponible').' — '.$this->formation->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.formation.lessons-unlocked', with: [
            'user' => $this->user,
            'formation' => $this->formation,
            'lessons' => $this->lessons,
        ]);
    }
}
