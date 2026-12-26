<?php

namespace App\Actions\Admin;

use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentRejectedMail;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentConfirmedNotification;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Support\Facades\Mail;

/**
 * Décision d'un administrateur sur un paiement déclaré (confirmer / refuser) + avis au
 * client (cloche toujours, e-mail s'il en a un) — point d'entrée unique partagé par tous les écrans d'administration, pour que la
 * règle ne puisse jamais diverger d'un écran à l'autre.
 *
 * Les gardes métier restent dans le modèle (`Payment::confirm()`/`reject()` : idempotents,
 * transaction, refus d'auto-validation de son propre paiement) ; cette classe n'ajoute que
 * les avis au client : la cloche (un compte « téléphone seul » n'a pas d'e-mail) et l'e-mail,
 * envoyé sans jamais bloquer la décision si le SMTP tombe.
 */
final class DecidePayment
{
    public static function confirm(Payment $payment, User $admin): bool
    {
        if (! $payment->confirm($admin)) {
            return false;
        }

        $payment->user?->notify(new PaymentConfirmedNotification($payment));
        self::mail($payment, fn () => new PaymentConfirmedMail($payment));

        return true;
    }

    public static function reject(Payment $payment, User $admin, string $reason): bool
    {
        if (! $payment->reject($admin, $reason)) {
            return false;
        }

        $payment->user?->notify(new PaymentRejectedNotification($payment));
        self::mail($payment, fn () => new PaymentRejectedMail($payment));

        return true;
    }

    private static function mail(Payment $payment, callable $mailable): void
    {
        if (blank($payment->user?->email)) {
            return;
        }

        try {
            Mail::to($payment->user->email)->send($mailable());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
