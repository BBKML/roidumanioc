<?php

namespace App\Actions;

use App\Enums\OrderPaymentMode;
use App\Enums\OrderStatus;
use App\Mail\ListingOrderMail;
use App\Mail\NewOrderMail;
use App\Mail\OrderUpdateMail;
use App\Models\MarketplaceListing;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Demande sur une ANNONCE de producteur (`MarketplaceListing`) — point d'entrée unique,
 * partagé par l'ancien espace (`Learner\ListingCheckout`) et « Mon espace » (Filament).
 *
 * Le Roi du Manioc met en relation et historise, il ne touche jamais l'argent : commande
 * `direct`, montant 0 (« à convenir »), le producteur et l'admin sont prévenus.
 */
class PlaceListingOrder
{
    /**
     * @param  array{contact_phone: string, delivery_address: string, delivery_city: string, customer_note?: string|null}  $delivery
     *
     * @throws ValidationException une demande est déjà ouverte sur cette annonce (clé `quantity`)
     */
    public function handle(User $user, MarketplaceListing $listing, string $quantityText, array $delivery): Order
    {
        abort_unless($user->isActive(), 403);
        abort_unless($listing->status->value === 'validee', 404);

        // Anti-spam : une seule demande ouverte par (acheteur, annonce).
        $exists = $user->orders()
            ->where('orderable_type', $listing->getMorphClass())
            ->where('orderable_id', $listing->id)
            ->whereIn('status', [OrderStatus::Validee->value, OrderStatus::Expediee->value])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'quantity' => 'Vous avez déjà une demande en cours pour cette annonce.',
            ]);
        }

        $order = $user->orders()->create([
            'customer_name' => $user->name,
            'contact_phone' => $delivery['contact_phone'],
            'delivery_address' => $delivery['delivery_address'],
            'delivery_city' => $delivery['delivery_city'],
            'orderable_type' => $listing->getMorphClass(),
            'orderable_id' => $listing->id,
            'item_label' => $listing->title.' — '.$quantityText,
            'quantity' => 1,
            'amount' => 0,
            'delivery_fee' => 0,
            'customer_note' => $delivery['customer_note'] ?? null,
            'payment_mode' => OrderPaymentMode::Direct,
            'status' => OrderStatus::Validee,
        ]);

        $this->notify($order, $listing);

        return $order;
    }

    /** Lien WhatsApp vers le vendeur (ou, à défaut, vers Le Roi du Manioc). */
    public static function sellerWhatsapp(MarketplaceListing $listing): ?string
    {
        $phone = $listing->seller?->phone ?: PaymentSetting::current()->whatsapp;
        $number = preg_replace('/\D+/', '', (string) $phone);
        if ($number === '') {
            return null;
        }
        if (strlen($number) <= 10) {
            $number = '225'.ltrim($number, '0');
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode(
            "Bonjour, je suis intéressé(e) par votre annonce « {$listing->title} » sur Le Roi du Manioc."
        );
    }

    private function notify(Order $order, MarketplaceListing $listing): void
    {
        try {
            if ($order->user->email) {
                Mail::to($order->user->email)->send(new OrderUpdateMail($order, 'placed'));
            }

            if ($listing->seller?->email) {
                Mail::to($listing->seller->email)->send(new ListingOrderMail($order));
            }

            $adminEmail = User::where('role', 'admin')->where('status', 'actif')->value('email')
                ?: config('mail.from.address');
            Mail::to($adminEmail)->send(new NewOrderMail($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
