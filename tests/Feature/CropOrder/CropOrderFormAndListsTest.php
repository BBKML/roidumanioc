<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Filament\Espace\Pages\ContactOffer;
use App\Livewire\Learner\Orders as LearnerOrders;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CropOrderFormAndListsTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected CropOffer $offer;

    protected User $buyerUser;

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
    }

    /**
     * Parcours en 4 étapes : le formulaire de commande structurée n'existe plus — l'ancienne
     * adresse renvoie vers « Commander », qui ouvre une demande avec discussion.
     */
    public function test_the_old_order_form_address_now_opens_the_single_order_page(): void
    {
        $this->actingAs($this->buyerUser)
            ->get(route('learner.buyer.crop-orders.create', $this->offer))
            ->assertRedirect(ContactOffer::getUrl(['offer' => $this->offer]));
    }

    public function test_producer_section_filters_new_orders_by_default(): void
    {
        app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 10.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );

        Livewire::actingAs($this->producerUser)->test(LearnerOrders::class)
            ->assertOk()
            ->assertSee('Commandes reçues (producteur)')
            ->assertSee('Manioc frais');
    }

    public function test_buyer_only_sees_their_own_orders_in_the_merged_page(): void
    {
        app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 10.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );

        $otherBuyer = User::factory()->create();
        BuyerProfile::create(['user_id' => $otherBuyer->id, 'buyer_type' => 'commercant', 'zone' => 'Bouaké']);

        Livewire::actingAs($otherBuyer)->test(LearnerOrders::class)
            ->assertOk()
            ->assertDontSee('Manioc frais');

        Livewire::actingAs($this->buyerUser)->test(LearnerOrders::class)
            ->assertOk()
            ->assertSee('Commandes producteurs (acheteur)')
            ->assertSee('Manioc frais');
    }

    /**
     * Audit design (capture d'écran d'une barre de 14 onglets sur 3 lignes) : le côté
     * acheteur filtrait auparavant sur chaque statut brut de CropOrderStatus au lieu de le
     * regrouper comme le fait déjà le côté producteur juste au-dessus sur la même page.
     * Verrouille le regroupement à 5 catégories (+ « Toutes ») des deux côtés.
     */
    public function test_buyer_orders_are_grouped_into_the_same_categories_as_the_producer_side(): void
    {
        $newOrder = CropOrder::create([
            'crop_offer_id' => $this->offer->id, 'producer_profile_id' => $this->producerProfile->id,
            'buyer_profile_id' => $this->buyerUser->buyerProfile->id, 'product_name' => 'Manioc frais',
            'requested_quantity' => 10, 'requested_unit' => 'kg', 'delivery_location' => 'Cocody',
            'payment_method' => 'Mobile Money', 'status' => 'en_attente_producteur',
        ]);
        $deliveredOrder = CropOrder::create([
            'crop_offer_id' => $this->offer->id, 'producer_profile_id' => $this->producerProfile->id,
            'buyer_profile_id' => $this->buyerUser->buyerProfile->id, 'product_name' => 'Manioc livré',
            'requested_quantity' => 20, 'requested_unit' => 'kg', 'delivery_location' => 'Cocody',
            'payment_method' => 'Mobile Money', 'status' => 'livree',
        ]);

        $component = Livewire::actingAs($this->buyerUser)->test(LearnerOrders::class)
            ->assertSee('Manioc frais')
            ->assertSee('Manioc livré');

        $component->set('buyerOrderFilter', 'nouvelles')
            ->assertSee('Manioc frais')
            ->assertDontSee('Manioc livré');

        $component->set('buyerOrderFilter', 'terminees')
            ->assertDontSee('Manioc frais')
            ->assertSee('Manioc livré');

        $component->set('buyerOrderFilter', 'tous')
            ->assertSee('Manioc frais')
            ->assertSee('Manioc livré');
    }

    public function test_a_plain_learner_does_not_see_either_crop_order_section(): void
    {
        $plainUser = User::factory()->create();

        Livewire::actingAs($plainUser)->test(LearnerOrders::class)
            ->assertOk()
            ->assertDontSee('Commandes reçues (producteur)')
            ->assertDontSee('Commandes producteurs (acheteur)');
    }
}
