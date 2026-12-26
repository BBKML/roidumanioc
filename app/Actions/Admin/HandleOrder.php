<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Suivi d'une commande boutique / annonce par l'administration (expédier, livrer,
 * annuler) + e-mail au client — point d'entrée unique partagé par les écrans d'admin.
 *
 * Les effets métier restent dans le modèle (`Order::markShipped()`… : stock réintégré à
 * l'annulation via les events du modèle). Chaque méthode renvoie false sans rien faire si
 * la commande n'est pas dans un statut qui autorise la transition.
 */
final class HandleOrder
{
    /** Motifs d'annulation proposés à l'admin. `no_show` = client absent → +1 « strike ». */
    public const CANCEL_REASONS = [
        'other' => 'Annulation simple',
        'unpaid' => 'Paiement non reçu',
        'no_show' => 'Client absent à la livraison (pénalité)',
    ];

    public static function canShip(Order $order): bool
    {
        return $order->status === OrderStatus::Validee;
    }

    public static function canDeliver(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Expediee, OrderStatus::Validee], true);
    }

    public static function ship(Order $order, User $admin): bool
    {
        if (! self::canShip($order)) {
            return false;
        }

        $order->markShipped($admin);
        self::mail($order, 'shipped');

        return true;
    }

    public static function deliver(Order $order, User $admin): bool
    {
        if (! self::canDeliver($order)) {
            return false;
        }

        $order->markDelivered($admin);
        self::mail($order, 'delivered');

        return true;
    }

    public static function cancel(Order $order, User $admin, string $reason = 'other'): bool
    {
        if (! $order->status->isOpen()) {
            return false;
        }

        $order->cancel($admin);

        // Livraison refusée par le client -> un « strike » (2 = plus de paiement à la livraison).
        if ($reason === 'no_show' && $order->user) {
            $order->user->increment('delivery_strikes');
            activity('order')->performedOn($order)->causedBy($admin)->log('cancelled_no_show');
        }

        self::mail($order, 'cancelled');

        return true;
    }

    private static function mail(Order $order, string $stage): void
    {
        if (blank($order->user?->email)) {
            return;
        }

        try {
            Mail::to($order->user->email)->send(new OrderUpdateMail($order->fresh(), $stage));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
