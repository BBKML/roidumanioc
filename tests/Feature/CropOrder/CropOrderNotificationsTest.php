<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Mail\CropOrderConfirmedMail;
use App\Mail\CropOrderPriceProposedMail;
use App\Mail\CropOrderRefusedMail;
use App\Mail\DeliveryDoneMail;
use App\Mail\NewCropOrderMail;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\User;
use App\Notifications\CropOrderAcceptedNotification;
use App\Notifications\CropOrderCreatedNotification;
use App\Notifications\CropOrderDeliveredNotification;
use App\Notifications\CropOrderPriceRefusedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CropOrderNotificationsTest extends TestCase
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
            $this->buyerUser, $this->offer, 10.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
    }

    protected function acceptedOrder(): CropOrder
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        return $order->fresh();
    }

    protected function confirmedOrder(): CropOrder
    {
        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, 100000, 10000);
        $order = $order->fresh();
        $order->acceptPriceProposal($this->buyerUser);

        return $order->fresh();
    }

    public function test_creating_an_order_notifies_the_producer_in_app_and_by_email(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->makeOrder();

        Notification::assertSentTo($this->producerUser, CropOrderCreatedNotification::class);
        Notification::assertNotSentTo($this->buyerUser, CropOrderCreatedNotification::class);
        Mail::assertSent(NewCropOrderMail::class, fn ($mail) => $mail->hasTo($this->producerUser->email));
    }

    public function test_accepting_notifies_the_buyer_in_app_only(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        Notification::assertSentTo($this->buyerUser, CropOrderAcceptedNotification::class);
    }

    public function test_refusing_notifies_the_buyer_by_email_too(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->makeOrder();
        $order->refuse($this->producerUser, 'Rupture de stock');

        Mail::assertSent(CropOrderRefusedMail::class, fn ($mail) => $mail->hasTo($this->buyerUser->email));
    }

    public function test_submitting_a_price_proposal_notifies_the_buyer_only_by_email(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, 100000, 10000);

        Mail::assertSent(CropOrderPriceProposedMail::class, fn ($mail) => $mail->hasTo($this->buyerUser->email));
        Mail::assertNotSent(CropOrderPriceProposedMail::class, fn ($mail) => $mail->hasTo($this->producerUser->email));
    }

    public function test_refusing_a_price_proposal_notifies_the_producer_in_app_only(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, 100000, 10000);
        $order->fresh()->refusePriceProposal($this->buyerUser);

        Notification::assertSentTo($this->producerUser, CropOrderPriceRefusedNotification::class);
        Mail::assertNotSent(CropOrderPriceProposedMail::class, fn ($mail) => $mail->hasTo($this->producerUser->email));
    }

    public function test_resubmitting_a_price_after_a_refusal_notifies_the_buyer_again(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, 100000, 10000);
        $order->fresh()->refusePriceProposal($this->buyerUser);
        $order->fresh()->submitPriceProposal($this->producerUser, 90000, 10000);

        Mail::assertSent(CropOrderPriceProposedMail::class, fn ($mail) => $mail->hasTo($this->buyerUser->email), 2);
    }

    public function test_confirming_the_order_notifies_both_parties(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->acceptedOrder();
        $order->submitPriceProposal($this->producerUser, 100000, 10000);
        $order = $order->fresh();
        $order->acceptPriceProposal($this->buyerUser);

        Mail::assertSent(CropOrderConfirmedMail::class, fn ($mail) => $mail->hasTo($this->buyerUser->email));
        Mail::assertSent(CropOrderConfirmedMail::class, fn ($mail) => $mail->hasTo($this->producerUser->email));
    }

    public function test_marking_delivered_notifies_the_producer_by_email(): void
    {
        Notification::fake();
        Mail::fake();

        $order = $this->confirmedOrder();
        $order->markDelivered($this->buyerUser);

        Notification::assertSentTo($this->producerUser, CropOrderDeliveredNotification::class);
        Mail::assertSent(DeliveryDoneMail::class, fn ($mail) => $mail->hasTo($this->producerUser->email));
    }

    public function test_no_email_is_sent_when_the_recipient_has_no_email_address(): void
    {
        Notification::fake();
        Mail::fake();

        $this->producerUser->update(['email' => null, 'phone' => '0700000001']);

        $order = $this->makeOrder();

        Mail::assertNothingSent();
        Notification::assertSentTo($this->producerUser, CropOrderCreatedNotification::class);
    }
}
