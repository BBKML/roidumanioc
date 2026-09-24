<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Enums\ReviewDirection;
use App\Livewire\Connect\ReviewForm;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Évaluations (§16/§21) étendues au parcours de commande directe CropOrder, en plus de
 * Collaboration (Phase 8) — voir App\Models\Review::booted() et App\Actions\SubmitReview,
 * qui acceptent maintenant Collaboration|CropOrder. Même API (isProducer/canBeReviewedBy),
 * donc les mêmes garanties (immuable, une fois par partie, admin exclu) s'appliquent.
 */
class CropOrderReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected User $buyerUser;

    protected CropOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->producerUser = User::factory()->create();
        $this->producerProfile = ProducerProfile::create([
            'user_id' => $this->producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $offer = CropOffer::create([
            'producer_profile_id' => $this->producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 100, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ]);

        $this->buyerUser = User::factory()->create();
        BuyerProfile::create(['user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        $admin = User::factory()->admin()->create();

        $order = app(CreateCropOrder::class)->handle(
            $this->buyerUser, $offer, 20.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
        $order->accept($this->producerUser);
        $order->fresh()->submitDeliveryConditionsForReview($this->producerUser, 300000, 25000);
        $order->fresh()->approveDeliveryConditions($admin);
        $order = $order->fresh();
        $order->proposeDeliveryFee($this->buyerUser, 15000);
        $order->fresh()->acceptDeliveryFee($this->producerUser);
        $order = $order->fresh();
        $order->declareSelfArrangedDelivery($this->buyerUser, 'acheteur');
        $order->fresh()->confirmSelfArrangedDelivery($this->buyerUser);

        $this->order = $order->fresh();
    }

    public function test_a_review_cannot_be_submitted_before_the_order_is_delivered(): void
    {
        $notYetDelivered = app(CreateCropOrder::class)->handle(
            $this->buyerUser,
            CropOffer::create([
                'producer_profile_id' => $this->producerProfile->id, 'product_name' => 'Attiéké',
                'quantity' => 50, 'unit' => 'kg', 'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
            ]),
            10.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );

        Livewire::actingAs($this->buyerUser)->test(ReviewForm::class, ['subject' => $notYetDelivered])
            ->call('submit')
            ->assertForbidden();

        $this->assertSame(0, Review::count());
    }

    public function test_buyer_reviews_the_producer_on_a_delivered_order(): void
    {
        Livewire::actingAs($this->buyerUser)->test(ReviewForm::class, ['subject' => $this->order])
            ->set('rating', 5)
            ->set('criteria.qualite', 5)
            ->set('criteria.quantite', 4)
            ->set('criteria.respect_engagements', 5)
            ->set('criteria.ponctualite', 5)
            ->set('criteria.communication', 4)
            ->set('comment', 'Très bon manioc, livré à temps.')
            ->call('submit');

        $review = Review::firstOrFail();
        $this->assertSame($this->order->id, $review->crop_order_id);
        $this->assertNull($review->collaboration_id);
        $this->assertSame(ReviewDirection::AcheteurVersProducteur, $review->direction);
        $this->assertSame($this->producerUser->id, $review->ratee_id);
        $this->assertSame($this->buyerUser->id, $review->rater_id);
    }

    public function test_a_party_cannot_review_the_same_order_twice(): void
    {
        Livewire::actingAs($this->buyerUser)->test(ReviewForm::class, ['subject' => $this->order])
            ->set('rating', 5)->set('criteria.qualite', 5)->set('criteria.quantite', 5)
            ->set('criteria.respect_engagements', 5)->set('criteria.ponctualite', 5)->set('criteria.communication', 5)
            ->call('submit');

        Livewire::actingAs($this->buyerUser)->test(ReviewForm::class, ['subject' => $this->order->fresh()])
            ->call('submit')
            ->assertForbidden();

        $this->assertSame(1, Review::count());
    }

    public function test_admin_can_never_review_a_crop_order(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(ReviewForm::class, ['subject' => $this->order])
            ->call('submit')
            ->assertForbidden();

        $this->assertSame(0, Review::count());
    }

    public function test_a_review_must_have_exactly_one_origin(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Review::create([
            'rater_id' => $this->buyerUser->id, 'ratee_id' => $this->producerUser->id,
            'direction' => 'acheteur_vers_producteur', 'rating' => 5,
            'criteria' => ['qualite' => 5, 'quantite' => 5, 'respect_engagements' => 5, 'ponctualite' => 5, 'communication' => 5],
        ]);
    }

    public function test_producer_average_rating_updates_from_a_crop_order_review(): void
    {
        Livewire::actingAs($this->buyerUser)->test(ReviewForm::class, ['subject' => $this->order])
            ->set('rating', 4)->set('criteria.qualite', 4)->set('criteria.quantite', 4)
            ->set('criteria.respect_engagements', 4)->set('criteria.ponctualite', 4)->set('criteria.communication', 4)
            ->call('submit');

        $this->producerProfile->refresh();
        $this->assertSame(4.0, $this->producerProfile->averageRating());
        $this->assertSame(1, $this->producerProfile->reviewsCount());
    }
}
