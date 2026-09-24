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
 * Parcours de commande simplifié (§1-§7, audit produit) : plus de validation admin des
 * conditions de livraison, plus de négociation des frais ligne par ligne, plus d'aide
 * livraison/mode auto-organisé — le producteur soumet un prix (visible immédiatement de
 * l'acheteur), l'acheteur accepte (commande confirmée, total figé) ou refuse (retour au
 * producteur, qui peut resoumettre), puis la livraison se règle directement entre les
 * parties. L'admin n'a plus qu'UN pouvoir sur ce parcours : le litige.
 */
class CropOrderTransitionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected CropOffer $offer;

    protected User $buyerUser;

    protected BuyerProfile $buyerProfile;

    protected User $admin;

    protected User $stranger;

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
        $this->buyerProfile = BuyerProfile::create([
            'user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan',
        ]);

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'actif']);
        $this->stranger = User::factory()->create();
    }

    protected function makeOrder(): CropOrder
    {
        return app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 20.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
    }

    protected function acceptedOrder(): CropOrder
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        return $order->fresh();
    }

    protected function proposedOrder(int $price = 300000, int $fee = 25000): CropOrder
    {
        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, $price, $fee, 'Livraison sous 3 jours');

        return $order->fresh();
    }

    protected function confirmedOrder(): CropOrder
    {
        $order = $this->proposedOrder();
        $order->acceptPriceProposal($this->buyerUser);

        return $order->fresh();
    }

    /* ------------------------------------------------------------------ *
     |  accept / refuse
     * ------------------------------------------------------------------ */

    public function test_the_producer_can_accept_a_pending_order(): void
    {
        $order = $this->makeOrder();

        $this->assertTrue($order->accept($this->producerUser));
        $this->assertSame(CropOrderStatus::Acceptee, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->accepted_at);
    }

    public function test_the_buyer_cannot_accept_their_own_order(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse($order->accept($this->buyerUser));
        $this->assertSame(CropOrderStatus::EnAttenteProducteur, $order->fresh()->status);
    }

    public function test_a_stranger_cannot_accept_an_order(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse($order->accept($this->stranger));
    }

    public function test_accept_is_idempotent_once_already_accepted(): void
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        $this->assertFalse($order->fresh()->accept($this->producerUser));
    }

    public function test_the_producer_can_refuse_with_a_reason(): void
    {
        $order = $this->makeOrder();

        $this->assertTrue($order->refuse($this->producerUser, 'Rupture de stock'));
        $order->refresh();
        $this->assertSame(CropOrderStatus::Refusee, $order->status);
        $this->assertSame('Rupture de stock', $order->refusal_reason);
    }

    public function test_refuse_is_only_possible_from_the_pending_status(): void
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        $this->assertFalse($order->fresh()->refuse($this->producerUser));
    }

    /* ------------------------------------------------------------------ *
     |  cancel
     * ------------------------------------------------------------------ */

    public function test_the_buyer_can_cancel_a_pending_order(): void
    {
        $order = $this->makeOrder();

        $this->assertTrue($order->cancel($this->buyerUser));
        $this->assertSame(CropOrderStatus::Annulee, $order->fresh()->status);
    }

    public function test_the_producer_cannot_cancel_a_still_pending_order(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse($order->cancel($this->producerUser));
    }

    public function test_either_party_can_cancel_once_accepted(): void
    {
        $order = $this->acceptedOrder();

        $this->assertTrue($order->fresh()->cancel($this->producerUser));
    }

    public function test_either_party_can_cancel_once_a_price_is_proposed(): void
    {
        $order = $this->proposedOrder();

        $this->assertTrue($order->fresh()->cancel($this->buyerUser));
    }

    public function test_cancel_is_impossible_once_confirmed(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->fresh()->cancel($this->buyerUser));
    }

    /* ------------------------------------------------------------------ *
     |  submitPriceProposal — visible IMMÉDIATEMENT de l'acheteur, sans admin
     * ------------------------------------------------------------------ */

    public function test_the_producer_submits_a_price_visible_immediately_by_the_buyer(): void
    {
        $order = $this->acceptedOrder();

        $this->assertTrue($order->submitPriceProposal($this->producerUser, 300000, 25000, 'Livraison sous 3 jours'));

        $order->refresh();
        $this->assertSame(CropOrderStatus::PropositionEnvoyee, $order->status);
        $this->assertSame(300000, $order->product_price_total);
        $this->assertSame(25000, $order->delivery_fee_agreed);
        $this->assertSame('Livraison sous 3 jours', $order->delivery_conditions_note);
        // Pas encore définitif : total_amount ne se fixe qu'à l'acceptation par l'acheteur.
        $this->assertNull($order->total_amount);
    }

    public function test_the_buyer_cannot_submit_a_price_proposal(): void
    {
        $order = $this->acceptedOrder();

        $this->assertFalse($order->fresh()->submitPriceProposal($this->buyerUser, 300000, 25000));
    }

    public function test_a_stranger_cannot_submit_a_price_proposal(): void
    {
        $order = $this->acceptedOrder();

        $this->assertFalse($order->fresh()->submitPriceProposal($this->stranger, 300000, 25000));
    }

    public function test_price_can_only_be_submitted_from_the_accepted_status(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse($order->submitPriceProposal($this->producerUser, 300000, 25000));
    }

    /* ------------------------------------------------------------------ *
     |  acceptPriceProposal / refusePriceProposal
     * ------------------------------------------------------------------ */

    public function test_the_buyer_accepts_the_price_and_the_order_is_confirmed_with_a_frozen_total(): void
    {
        $order = $this->proposedOrder();

        $this->assertTrue($order->acceptPriceProposal($this->buyerUser));

        $order->refresh();
        $this->assertSame(CropOrderStatus::CommandeConfirmee, $order->status);
        $this->assertSame(325000, $order->total_amount);
        $this->assertNotNull($order->confirmed_at);
    }

    public function test_the_producer_cannot_accept_their_own_price_proposal(): void
    {
        $order = $this->proposedOrder();

        $this->assertFalse($order->acceptPriceProposal($this->producerUser));
    }

    public function test_a_stranger_cannot_accept_a_price_proposal(): void
    {
        $order = $this->proposedOrder();

        $this->assertFalse($order->acceptPriceProposal($this->stranger));
    }

    public function test_the_buyer_refuses_the_price_and_the_producer_can_resubmit(): void
    {
        $order = $this->proposedOrder();

        $this->assertTrue($order->refusePriceProposal($this->buyerUser));

        $order->refresh();
        $this->assertSame(CropOrderStatus::Acceptee, $order->status);
        $this->assertNull($order->total_amount);

        // Pas de boucle de négociation ligne par ligne : le producteur peut simplement
        // soumettre un nouveau prix, comme la toute première fois.
        $this->assertTrue($order->canSubmitPriceProposalBy($this->producerUser));
        $this->assertTrue($order->submitPriceProposal($this->producerUser, 280000, 20000));
        $order->refresh();
        $this->assertSame(CropOrderStatus::PropositionEnvoyee, $order->status);
        $this->assertSame(280000, $order->product_price_total);
    }

    public function test_the_producer_cannot_refuse_their_own_price_proposal(): void
    {
        $order = $this->proposedOrder();

        $this->assertFalse($order->refusePriceProposal($this->producerUser));
    }

    public function test_price_proposal_responses_are_only_possible_from_the_proposed_status(): void
    {
        $order = $this->acceptedOrder();

        $this->assertFalse($order->acceptPriceProposal($this->buyerUser));
        $this->assertFalse($order->refusePriceProposal($this->buyerUser));
    }

    /* ------------------------------------------------------------------ *
     |  markDelivered — seule action de livraison restante, acheteur uniquement
     * ------------------------------------------------------------------ */

    public function test_the_buyer_marks_the_order_delivered(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->canMarkDeliveredBy($this->producerUser));
        $this->assertTrue($order->markDelivered($this->buyerUser));

        $order->refresh();
        $this->assertSame(CropOrderStatus::Livree, $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_delivery_can_only_be_marked_once_confirmed(): void
    {
        $order = $this->proposedOrder();

        $this->assertFalse($order->markDelivered($this->buyerUser));
    }

    public function test_marking_delivered_is_idempotent(): void
    {
        $order = $this->confirmedOrder();
        $order->markDelivered($this->buyerUser);

        $this->assertFalse($order->fresh()->markDelivered($this->buyerUser));
    }

    /* ------------------------------------------------------------------ *
     |  Litige — seul pouvoir normal de l'admin sur ce parcours (§7)
     * ------------------------------------------------------------------ */

    public function test_only_an_admin_can_mark_a_dispute(): void
    {
        $order = $this->confirmedOrder();

        $this->assertFalse($order->markDisputed($this->buyerUser, 'motif'));
        $this->assertFalse($order->markDisputed($this->producerUser, 'motif'));
        $this->assertTrue($order->markDisputed($this->admin, 'Marchandise non conforme'));

        $order->refresh();
        $this->assertSame(CropOrderStatus::Litige, $order->status);
        $this->assertSame(CropOrderStatus::CommandeConfirmee->value, $order->disputed_from_status);
    }

    public function test_resolving_a_dispute_restores_the_status_before_it(): void
    {
        $order = $this->confirmedOrder();
        $order->markDisputed($this->admin, 'motif');
        $order->refresh();

        $this->assertFalse($order->resolveDispute($this->buyerUser, 'résolution'));
        $this->assertTrue($order->resolveDispute($this->admin, 'Accord trouvé entre les parties'));

        $order->refresh();
        $this->assertSame(CropOrderStatus::CommandeConfirmee, $order->status);
        $this->assertNull($order->disputed_from_status);
    }

    public function test_a_dispute_cannot_be_marked_on_a_terminal_order(): void
    {
        $order = $this->makeOrder();
        $order->refuse($this->producerUser);

        $this->assertFalse($order->fresh()->markDisputed($this->admin, 'motif'));
    }

    /* ------------------------------------------------------------------ *
     |  Policy — un admin non-partie ne doit jamais passer une ability party-only
     * ------------------------------------------------------------------ */

    public function test_gate_denies_party_only_abilities_to_a_non_party_admin(): void
    {
        $order = $this->makeOrder();

        $this->assertFalse(Gate::forUser($this->admin)->allows('accept', $order));
        $this->assertFalse(Gate::forUser($this->admin)->allows('refuse', $order));
        $this->assertFalse(Gate::forUser($this->admin)->allows('cancel', $order));

        $this->assertTrue(Gate::forUser($this->admin)->allows('view', $order));
    }

    public function test_gate_denies_price_proposal_abilities_to_a_non_party_admin(): void
    {
        $order = $this->proposedOrder();

        $this->assertFalse(Gate::forUser($this->admin)->allows('acceptPriceProposal', $order));
        $this->assertFalse(Gate::forUser($this->admin)->allows('refusePriceProposal', $order));
    }

    public function test_gate_allows_dispute_abilities_to_admin_only(): void
    {
        $order = $this->confirmedOrder();

        $this->assertTrue(Gate::forUser($this->admin)->allows('markDisputed', $order));
        $this->assertFalse(Gate::forUser($this->buyerUser)->allows('markDisputed', $order));
        $this->assertFalse(Gate::forUser($this->producerUser)->allows('markDisputed', $order));
    }
}
