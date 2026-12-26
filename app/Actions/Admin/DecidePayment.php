<?php

namespace App\Actions\Admin;

use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentRejectedMail;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Décision d'un administrateur sur un paiement déclaré (confirmer / refuser) + e-mail au
 * client — point d'entrée unique partagé par tous les écrans d'administration, pour que la
 * règle ne puisse jamais diverger d'un écran à l'autre.
 *
 * Les gardes métier restent dans le modèle (`Payment::confirm()`/`reject()` : idempotents,
 * transaction, refus d'auto-validation de son propre paiement) ; cette classe n'ajoute que
 * l'e-mail, envoyé sans jamais bloquer la décision si le SMTP tombe.
 */
final class DecidePayment
{
    public static function confirm(Payment $payment, User $admin): bool
    {
        if (! $payment->confirm($admin)) {
            return false;
        }

        self::mail($payment, fn () => new PaymentConfirmedMail($payment));

        return true;
    }

    public static function reject(Payment $payment, User $admin, string $reason): bool
    {
        if (! $payment->reject($admin, $reason)) {
            return false;
        }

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
