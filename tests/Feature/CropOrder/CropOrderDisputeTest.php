<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Enums\CropOrderStatus;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Litige sur CropOrder (§14/§25) — pouvoir admin exclusif, calqué sur
 * Collaboration::markDisputed()/resolveDispute() mais restaure le statut d'AVANT le
 * litige (`disputed_from_status`) plutôt qu'un unique statut fixe, puisque CropOrder n'a
 * pas d'équivalent à Collaboration::EnCours.
 */
class CropOrderDisputeTest extends TestCase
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

        $this->buyerUser = User::factory()->create();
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

        return $order->fresh();
    }

    public function test_only_the_admin_can_mark_a_dispute(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->markDisputed($this->producerUser, 'Marchandise abîmée'));
        $this->assertFalse($order->fresh()->markDisputed($this->buyerUser, 'Marchandise abîmée'));
        $this->assertTrue($order->fresh()->markDisputed($this->admin, 'Marchandise abîmée'));

        $order->refresh();
        $this->assertSame(CropOrderStatus::Litige, $order->status);
        $this->assertSame('commande_confirmee', $order->disputed_from_status);
    }

    public function test_a_dispute_cannot_be_raised_on_a_terminal_order(): void
    {
        $order = $this->confirmedOrder();
        $order->declareSelfArrangedDelivery($this->buyerUser, 'acheteur');
        $order->fresh()->confirmSelfArrangedDelivery($this->buyerUser);
        $order->refresh();

        $this->assertSame(CropOrderStatus::Livree, $order->status);
        $this->assertFalse($order->markDisputed($this->admin, 'Trop tard'));
    }

    public function test_marking_a_dispute_twice_is_idempotent(): void
    {
        $order = $this->confirmedOrder();
        $order->markDisputed($this->admin, 'Litige initial');

        $this->assertFalse($order->fresh()->markDisputed($this->admin, 'Autre motif'));
    }

    public function test_resolving_a_dispute_restores_the_prior_status(): void
    {
        $order = $this->confirmedOrder();
        $order->markDisputed($this->admin, 'Marchandise abîmée');
        $order->refresh();

        $this->assertTrue($order->resolveDispute($this->admin, 'Accord trouvé, remplacement envoyé'));

        $order->refresh();
        $this->assertSame(CropOrderStatus::CommandeConfirmee, $order->status);
        $this->assertNull($order->disputed_from_status);
    }

    public function test_only_the_admin_can_resolve_a_dispute(): void
    {
        $order = $this->confirmedOrder();
        $order->markDisputed($this->admin, 'Litige');
        $order->refresh();

        $this->assertFalse($order->resolveDispute($this->producerUser, 'motif'));
        $this->assertFalse($order->fresh()->resolveDispute($this->buyerUser, 'motif'));
        $this->assertTrue($order->fresh()->resolveDispute($this->admin, 'motif'));
    }

    public function test_resolving_a_dispute_is_impossible_outside_litige(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->resolveDispute($this->admin, 'motif'));
    }

    public function test_gate_denies_dispute_abilities_to_non_admin_parties(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse(Gate::forUser($this->producerUser)->allows('markDisputed', $order));
        $this->assertFalse(Gate::forUser($this->buyerUser)->allows('markDisputed', $order));
        $this->assertTrue(Gate::forUser($this->admin)->allows('markDisputed', $order));
    }
}
