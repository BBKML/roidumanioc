<?php

namespace Tests\Feature\Filament;

use App\Actions\CreateConnectionRequest;
use App\Actions\CreateCropOrder;
use App\Actions\SendConversationMessage;
use App\Enums\CollaborationStatus;
use App\Enums\CropOfferStatus;
use App\Enums\CropOrderStatus;
use App\Enums\ReviewDirection;
use App\Enums\UserStatus;
use App\Filament\Resources\BuyerNeeds\BuyerNeedResource;
use App\Filament\Resources\BuyerProfiles\BuyerProfileResource;
use App\Filament\Resources\BuyerProfiles\Pages\ListBuyerProfiles;
use App\Filament\Resources\Collaborations\CollaborationResource;
use App\Filament\Resources\Collaborations\Pages\ListCollaborations;
use App\Filament\Resources\ConnectionRequests\ConnectionRequestResource;
use App\Filament\Resources\Conversations\ConversationResource;
use App\Filament\Resources\CropOffers\CropOfferResource;
use App\Filament\Resources\CropOffers\Pages\ListCropOffers;
use App\Filament\Resources\CropOrders\CropOrderResource;
use App\Filament\Resources\CropOrders\Pages\ListCropOrders;
use App\Filament\Resources\ProducerProfiles\Pages\ListProducerProfiles;
use App\Filament\Resources\ProducerProfiles\Pages\ViewProducerProfile;
use App\Filament\Resources\ProducerProfiles\ProducerProfileResource;
use App\Filament\Resources\ProducerProfiles\RelationManagers\ConnectionRequestsRelationManager;
use App\Filament\Resources\ProducerProfiles\RelationManagers\CropOffersRelationManager;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Livewire\Connect\Show as ConnectShow;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use App\Models\Conversation;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\Review;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Écrans Filament « Mise en relation » : chaque liste s'ouvre avec de vraies données, et les
 * seuls pouvoirs propres de l'admin (vérifier, archiver, résoudre un litige, masquer un avis,
 * suspendre) fonctionnent — sans jamais lui donner les actions réservées aux parties.
 */
class ConnectResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $producerUser;

    private User $buyerUser;

    private ProducerProfile $producer;

    private BuyerProfile $buyer;

    private CropOffer $offer;

    private ConnectionRequest $request;

    private Collaboration $collaboration;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->admin = User::factory()->admin()->create();

        $this->producerUser = User::factory()->create();
        $this->producer = ProducerProfile::create([
            'user_id' => $this->producerUser->id, 'business_name' => 'Ferme Kouassi', 'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $this->offer = CropOffer::create([
            'producer_profile_id' => $this->producer->id, 'product_name' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true, 'price_indicative' => 50000,
        ]);

        $this->buyerUser = User::factory()->create();
        $this->buyer = BuyerProfile::create([
            'user_id' => $this->buyerUser->id, 'company_name' => 'Attiéké Express', 'buyer_type' => 'transformateur', 'zone' => 'Abidjan',
        ]);
        BuyerNeed::create([
            'buyer_profile_id' => $this->buyer->id, 'product_wanted' => 'Cossettes séchées',
            'quantity' => 2, 'unit' => 'tonne', 'location' => 'Abidjan', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        $this->request = app(CreateConnectionRequest::class)->handle($this->buyerUser, 'acheteur', $this->offer, 'Bonjour, appelez-moi au 07 07 07 07 07');
        $this->request->accept($this->producerUser);
        $this->request->moveToNegotiation($this->buyerUser);
        $this->request->propose($this->producerUser);
        Livewire::actingAs($this->producerUser)->test(ConnectShow::class, ['connectionRequest' => $this->request])
            ->call('confirmCollaboration');
        $this->collaboration = Collaboration::where('connection_request_id', $this->request->id)->firstOrFail();

        Auth::logout();
    }

    private function cropOrder(): CropOrder
    {
        return app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 5, 'kg', 'Yopougon', null, null, 'mobile_money', null, null,
        );
    }

    public function test_every_index_page_opens_for_an_admin(): void
    {
        $this->cropOrder();

        $pages = [
            ProducerProfileResource::getUrl() => 'Ferme Kouassi',
            BuyerProfileResource::getUrl() => 'Attiéké Express',
            CropOfferResource::getUrl() => 'Manioc frais',
            BuyerNeedResource::getUrl() => 'Cossettes séchées',
            ConnectionRequestResource::getUrl() => 'Manioc frais',
            CollaborationResource::getUrl().'?tab=tous' => 'Manioc frais',
            CropOrderResource::getUrl() => 'Yopougon',
            ReviewResource::getUrl() => 'Avis',
            ConversationResource::getUrl() => 'Manioc frais',
        ];

        foreach ($pages as $url => $expected) {
            $this->actingAs($this->admin)->get($url)->assertOk()->assertSee($expected);
        }
    }

    public function test_learners_never_reach_the_connect_screens(): void
    {
        $this->actingAs($this->buyerUser)->get(CollaborationResource::getUrl())->assertForbidden();
        $this->actingAs($this->producerUser)->get(ConversationResource::getUrl())->assertForbidden();
    }

    public function test_the_producer_profile_view_page_and_verification(): void
    {
        $this->actingAs($this->admin)
            ->get(ProducerProfileResource::getUrl('view', ['record' => $this->producer]))
            ->assertOk()->assertSee('Ferme Kouassi');

        // Les relation managers sont chargés en différé (lazy) : testés directement.
        Livewire::actingAs($this->admin)->test(CropOffersRelationManager::class, [
            'ownerRecord' => $this->producer, 'pageClass' => ViewProducerProfile::class,
        ])->assertOk()->assertCanSeeTableRecords([$this->offer]);

        Livewire::actingAs($this->admin)->test(ConnectionRequestsRelationManager::class, [
            'ownerRecord' => $this->producer, 'pageClass' => ViewProducerProfile::class,
        ])->assertOk()->assertCanSeeTableRecords([$this->request]);

        Livewire::actingAs($this->admin)->test(ListProducerProfiles::class)
            ->callAction(TestAction::make('verify')->table($this->producer), ['identity_checked' => false])
            ->assertHasFormErrors(['identity_checked']);
        $this->assertFalse($this->producer->fresh()->isVerified());

        Livewire::actingAs($this->admin)->test(ListProducerProfiles::class)
            ->callAction(TestAction::make('verify')->table($this->producer), ['identity_checked' => true])
            ->assertHasNoFormErrors();
        $this->assertTrue($this->producer->fresh()->isVerified());
    }

    public function test_a_disputed_collaboration_can_be_resolved_with_a_reason(): void
    {
        $this->collaboration->markDisputed($this->admin, 'Marchandise contestée');

        Livewire::actingAs($this->admin)->test(ListCollaborations::class)
            ->assertCanSeeTableRecords([$this->collaboration])
            ->callAction(TestAction::make('resolveDispute')->table($this->collaboration), ['resolution' => ''])
            ->assertHasFormErrors(['resolution' => 'required']);

        Livewire::actingAs($this->admin)->test(ListCollaborations::class)
            ->callAction(TestAction::make('resolveDispute')->table($this->collaboration), ['resolution' => 'Les parties ont trouvé un accord.'])
            ->assertHasNoFormErrors();

        $this->assertSame(CollaborationStatus::EnCours, $this->collaboration->fresh()->status);
    }

    public function test_the_resolve_action_is_hidden_outside_a_dispute(): void
    {
        Livewire::actingAs($this->admin)->test(ListCollaborations::class, ['activeTab' => 'tous'])
            ->assertActionHidden(TestAction::make('resolveDispute')->table($this->collaboration));
    }

    public function test_a_disputed_crop_order_is_restored_to_its_previous_status(): void
    {
        $order = $this->cropOrder();
        $order->markDisputed($this->admin, 'Retard');
        $this->assertSame(CropOrderStatus::Litige, $order->fresh()->status);

        Livewire::actingAs($this->admin)->test(ListCropOrders::class)
            ->callAction(TestAction::make('resolveDispute')->table($order), ['resolution' => 'Livraison replanifiée.'])
            ->assertHasNoFormErrors();

        $this->assertSame(CropOrderStatus::EnAttenteProducteur, $order->fresh()->status);
    }

    public function test_an_offer_can_be_archived_then_republished(): void
    {
        Livewire::actingAs($this->admin)->test(ListCropOffers::class)
            ->callAction(TestAction::make('archive')->table($this->offer));
        $this->assertSame(CropOfferStatus::Archivee, $this->offer->fresh()->status);

        Livewire::actingAs($this->admin)->test(ListCropOffers::class)
            ->callAction(TestAction::make('restore')->table($this->offer));
        $this->assertSame(CropOfferStatus::Publiee, $this->offer->fresh()->status);
    }

    public function test_a_buyer_account_can_be_suspended_from_the_buyers_list(): void
    {
        Livewire::actingAs($this->admin)->test(ListBuyerProfiles::class)
            ->callAction(TestAction::make('toggleSuspend')->table($this->buyer));

        $this->assertSame(UserStatus::Suspendu, $this->buyerUser->fresh()->status);
    }

    public function test_a_review_can_be_hidden_with_a_reason_and_never_edited(): void
    {
        $this->collaboration->forceFill(['status' => CollaborationStatus::Terminee])->save();
        $review = Review::create([
            'collaboration_id' => $this->collaboration->id, 'rater_id' => $this->buyerUser->id, 'ratee_id' => $this->producerUser->id,
            'direction' => ReviewDirection::AcheteurVersProducteur, 'rating' => 1, 'criteria' => [], 'comment' => 'Texte injurieux',
        ]);

        Livewire::actingAs($this->admin)->test(ListReviews::class)
            ->assertCanSeeTableRecords([$review])
            ->callAction(TestAction::make('hide')->table($review), ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        Livewire::actingAs($this->admin)->test(ListReviews::class)
            ->callAction(TestAction::make('hide')->table($review), ['reason' => 'Propos injurieux']);

        $review->refresh();
        $this->assertTrue($review->isHidden());
        $this->assertSame('Texte injurieux', $review->comment);
        $this->assertFalse(ReviewResource::canCreate());
    }

    public function test_the_flagged_conversation_shows_the_raw_text_to_the_admin_only(): void
    {
        $conversation = Conversation::where('connection_request_id', $this->request->id)->firstOrFail();
        app(SendConversationMessage::class)->handle($this->producerUser, $this->request, '<script>alert(1)</script> ok');

        $this->actingAs($this->admin)
            ->get(ConversationResource::getUrl('view', ['record' => $conversation]))
            ->assertOk()
            ->assertSee('07 07 07 07 07')          // texte brut, non masqué, pour la modération
            ->assertSee('Signalé : téléphone')
            ->assertSee('&lt;script&gt;', false)   // jamais de HTML brut d'un message
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
