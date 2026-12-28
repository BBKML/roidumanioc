<?php

namespace App\Mail;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mail d'accès à une formation accordée par l'administrateur (systeme.io : e-mail d'accès
 * de l'élève ajouté à la main, renvoyable depuis l'admin).
 */
class FormationAccessGrantedMail extends Mailable
{
    use Queueable, SerializesModels;

    /** `$password` : mot de passe temporaire d'un compte tout juste créé (ou réinitialisé), sinon null. */
    public function __construct(public Enrollment $enrollment, public ?string $password = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre accès à « '.$this->enrollment->formation->title.' » est ouvert');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.formation.access-granted', with: [
            'enrollment' => $this->enrollment,
            'password' => $this->password,
        ]);
    }
}
