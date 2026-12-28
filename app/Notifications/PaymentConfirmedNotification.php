<?php

namespace App\Notifications;

use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Espace\Pages\Orders;
use App\Models\Payment;
use Illuminate\Notifications\Notification;

/**
 * Paiement confirmé par l'équipe — in-app (cloche), en plus de l'e-mail : un membre inscrit
 * par téléphone seulement n'a pas d'e-mail et doit quand même savoir que son accès est ouvert.
 */
class PaymentConfirmedNotification extends Notification
{
    public function __construct(public Payment $payment) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $formation = $this->payment->enrollment?->formation;

        return [
            'type' => 'payment_confirmed',
            'title' => $formation ? 'Votre formation est ouverte 🎉' : 'Paiement confirmé',
            'message' => $formation
                ? sprintf('Votre paiement est confirmé : vous pouvez commencer « %s » dès maintenant.', $formation->title)
                : sprintf('Votre paiement %s pour « %s » est confirmé. Votre commande passe en préparation.', $this->payment->reference, $this->payment->label),
            'url' => $formation
                ? CoursePlayer::getUrl(['formation' => $formation])
                : Orders::getUrl(),
        ];
    }
}
