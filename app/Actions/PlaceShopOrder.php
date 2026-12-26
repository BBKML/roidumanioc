<?php

namespace App\Actions;

use App\Enums\OrderPaymentMode;
use App\Enums\OrderStatus;
use App\Mail\NewOrderMail;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\ShopProduct;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Commande d'un produit de la boutique officielle — point d'entrée unique, partagé par
 * l'ancien espace (`Learner\ShopCheckout`) et « Mon espace » (Filament).
 *
 * Deux modes : `online` (preuve de paiement → vérification admin, commande « paiement »)
 * ou `on_delivery` (réglé à la réception, commande directement « à préparer »). Le stock
 * est réservé par les events de `Order` ; le montant attendu est toujours recalculé ici,
 * jamais reçu du client.
 */
class PlaceShopOrder
{
    /** Commandes « à la livraison » ouvertes autorisées en même temps par client. */
    public const MAX_OPEN_DELIVERY_ORDERS = 3;

    public function __construct(private DeclarePayment $payments) {}

    public static function deliveryFee(): int
    {
        return (int) (PaymentSetting::current()->delivery_fee ?? 0);
    }

    /** Raison pour laquelle le paiement à la livraison est refusé à ce client, sinon null. */
    public static function cashOnDeliveryBlockedReason(User $user): ?string
    {
        if (! $user->canPayOnDelivery()) {
            return 'Suite à des livraisons non abouties, le paiement à la livraison n\'est plus disponible pour votre compte. Vous pouvez payer en ligne.';
        }

        if ($user->openDeliveryOrdersCount() >= self::MAX_OPEN_DELIVERY_ORDERS) {
            return 'Vous avez déjà '.self::MAX_OPEN_DELIVERY_ORDERS.' commandes « à la livraison » en cours. Réglez-les avant d\'en ouvrir une nouvelle, ou payez en ligne.';
        }

        return null;
    }

    /**
     * @param  array{contact_phone: string, delivery_address: string, delivery_city: string, customer_note?: string|null}  $delivery
     * @param  array{method: string, declared_amount: int, transaction_id?: string|null, proof: UploadedFile}|null  $payment  requis en mode `online`
     *
     * @throws ValidationException stock insuffisant (clé `quantity`) ou refus de `DeclarePayment` (clé `proof`)
     */
    public function handle(User $user, ShopProduct $product, int $quantity, string $mode, array $delivery, ?array $payment = null): Order
    {
        abort_unless($user->isActive(), 403);
        abort_unless($product->is_active, 404);
        abort_unless(in_array($mode, ['online', 'on_delivery'], true), 422);
        abort_if($mode === 'on_delivery' && self::cashOnDeliveryBlockedReason($user) !== null, 403, 'Paiement à la livraison indisponible.');
        abort_if($mode === 'online' && $payment === null, 422);

        $quantity = max(1, $quantity);

        if ($product->stock < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock insuffisant : il reste '.$product->stock.' unité(s).',
            ]);
        }

        $subtotal = (int) $product->price * $quantity;

        // Une déclaration refusée (rate limit, paiement déjà en vérification) annule aussi la
        // commande : jamais une commande « paiement » orpheline avec son stock bloqué.
        $order = DB::transaction(function () use ($user, $product, $quantity, $mode, $delivery, $payment, $subtotal): Order {
            $order = $user->orders()->create([
                'customer_name' => $user->name,
                'contact_phone' => $delivery['contact_phone'],
                'delivery_address' => $delivery['delivery_address'],
                'delivery_city' => $delivery['delivery_city'],
                'orderable_type' => $product->getMorphClass(),
                'orderable_id' => $product->id,
                'item_label' => $product->name.($quantity > 1 ? " ×{$quantity}" : ''),
                'quantity' => $quantity,
                'amount' => $subtotal,
                'delivery_fee' => self::deliveryFee(),
                'customer_note' => $delivery['customer_note'] ?? null,
                'payment_mode' => $mode === 'online' ? OrderPaymentMode::Online : OrderPaymentMode::OnDelivery,
                'status' => $mode === 'online' ? OrderStatus::Paiement : OrderStatus::Validee,
            ]);

            if ($mode === 'online') {
                $this->payments->handle(
                    user: $user,
                    payable: $product,
                    method: $payment['method'],
                    declaredAmount: (int) $payment['declared_amount'],
                    transactionId: $payment['transaction_id'] ?? null,
                    proof: $payment['proof'],
                    quantity: $quantity,
                    order: $order,
                );
            }

            return $order;
        });

        if ($mode === 'on_delivery') {
            $this->notifyDeliveryOrder($order);
        }

        return $order;
    }

    private function notifyDeliveryOrder(Order $order): void
    {
        try {
            if ($order->user->email) {
                Mail::to($order->user->email)->send(new OrderUpdateMail($order, 'placed'));
            }

            $adminEmail = User::where('role', 'admin')->where('status', 'actif')->value('email')
                ?: config('mail.from.address');
            Mail::to($adminEmail)->send(new NewOrderMail($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
