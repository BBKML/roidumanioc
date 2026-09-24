<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Enums\CollaborationPaymentStatus;
use App\Events\CropOrderPaymentDeclared;
use App\Mail\CropOrderPaymentDeclaredMail;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Déclaration/confirmation de paiement PAIR-À-PAIR sur CropOrder (§12/§18) — side channel :
 * ne bloque jamais les transitions de livraison, plusieurs déclarations possibles
 * (paiements partiels), calqué sur Collaboration::declarePayment()/confirmPayment()/
 * contestPayment() mais réutilise App\Enums\CollaborationPaymentStatus.
 */
class CropOrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected CropOffer $offer;

    protected User $buyerUser;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->producerUser = User::factory()->create();
        $this->producerProfile = ProducerProfile::create([
            'user_id' => $this->producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $this->offer = CropOffer::create([
            'producer_profile_id' => $this->producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 100, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ]);

        $this->buyerUser = User::factory()->create(['email' => 'buyer@example.com']);
        BuyerProfile::create(['user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        $this->admin = User::factory()->admin()->create();
    }

    protected function makeOrder(): CropOrder
    {
        return app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 20.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
    }

    protected function confirmedOrder(): CropOrder
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);
        $order->fresh()->submitDeliveryConditionsForReview($this->producerUser, 300000, 25000);
        $order->fresh()->approveDeliveryConditions($this->admin);
        $order = $order->fresh();
        $order->proposeDeliveryFee($this->buyerUser, 15000);
        $order->fresh()->acceptDeliveryFee($this->producerUser);

        return $order->fresh(); // total_amount = 315000

    }

    public function test_the_buyer_cannot_declare_a_payment_before_the_total_is_fixed(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse($order->declarePayment($this->buyerUser, 100000, 'Mobile Money'));
    }

    public function test_the_buyer_declares_a_payment_once_the_order_is_confirmed(): void
    {
        Event::fake();
        $order = $this->confirmedOrder();

        $this->assertTrue($order->declarePayment($this->buyerUser, 315000, 'Mobile Money', 'Paiement intégral'));

        $order->refresh();
        $this->assertCount(1, $order->payments);
        $payment = $order->payments->first();
        $this->assertSame(315000, $payment->amount_declared);
        $this->assertSame(CollaborationPaymentStatus::Declare, $payment->status);
        Event::assertDispatched(CropOrderPaymentDeclared::class);
    }

    public function test_only_the_buyer_can_declare_a_payment(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->declarePayment($this->producerUser, 315000, 'Mobile Money'));
    }

    public function test_the_producer_confirms_a_declared_payment(): void
    {
        $order = $this->confirmedOrder();
        $order->declarePayment($this->buyerUser, 315000, 'Mobile Money');
        $order->refresh();

        $this->assertFalse($order->confirmPayment($this->buyerUser));
        $this->assertTrue($order->confirmPayment($this->producerUser));

        $order->refresh();
        $this->assertSame(CollaborationPaymentStatus::Confirme, $order->payments->first()->status);
        $this->assertSame(315000, $order->amountPaid());
        $this->assertSame(0, $order->amountRemaining());
    }

    public function test_the_producer_contests_a_declared_payment_without_opening_a_dispute(): void
    {
        $order = $this->confirmedOrder();
        $order->declarePayment($this->buyerUser, 100000, 'Mobile Money');
        $order->refresh();

        $this->assertTrue($order->contestPayment($this->producerUser, 'Montant insuffisant reçu'));

        $order->refresh();
        $this->assertSame(CollaborationPaymentStatus::Conteste, $order->payments->first()->status);
        $this->assertSame('Montant insuffisant reçu', $order->payments->first()->note);
        // Aucun litige automatique — cf. Collaboration::contestPayment(), même doctrine.
        $this->assertNotEquals(\App\Enums\CropOrderStatus::Litige, $order->status);
        $this->assertSame(0, $order->amountPaid());

        // L'acheteur peut redéclarer (paiement partiel, side channel).
        $this->assertTrue($order->declarePayment($this->buyerUser, 315000, 'Mobile Money'));
    }

    public function test_partial_payments_accumulate_only_once_confirmed(): void
    {
        $order = $this->confirmedOrder();

        $order->declarePayment($this->buyerUser, 100000, 'Mobile Money');
        $order->fresh()->confirmPayment($this->producerUser);
        $order->refresh();

        $order->declarePayment($this->buyerUser, 215000, 'Espèces');
        $order->fresh()->confirmPayment($this->producerUser);
        $order->refresh();

        $this->assertCount(2, $order->payments);
        $this->assertSame(315000, $order->amountPaid());
        $this->assertSame(0, $order->amountRemaining());
    }

    public function test_confirming_or_contesting_without_a_pending_declaration_fails(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->confirmPayment($this->producerUser));
        $this->assertFalse($order->contestPayment($this->producerUser, 'motif'));
    }

    public function test_payment_declared_notifies_the_producer_in_app_and_by_email(): void
    {
        Mail::fake();
        $order = $this->confirmedOrder();

        $order->declarePayment($this->buyerUser, 315000, 'Mobile Money');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->producerUser->id,
            'type' => \App\Notifications\CropOrderPaymentDeclaredNotification::class,
        ]);
        Mail::assertNothingQueued();
        Mail::assertSent(CropOrderPaymentDeclaredMail::class);
    }

    public function test_gate_denies_payment_abilities_to_a_non_party_admin(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse(Gate::forUser($this->admin)->allows('declarePayment', $order));
        $this->assertTrue(Gate::forUser($this->buyerUser)->allows('declarePayment', $order));
    }
}
