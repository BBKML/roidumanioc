<?php

namespace Tests\Feature\CropOrder;

use App\Actions\CreateCropOrder;
use App\Livewire\CropOrder\Show;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CropOrderShowTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected ProducerProfile $producerProfile;

    protected CropOffer $offer;

    protected User $buyerUser;

    protected BuyerProfile $buyerProfile;

    protected User $stranger;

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
        $this->buyerProfile = BuyerProfile::create([
            'user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan',
        ]);

        $this->stranger = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'actif']);
    }

    protected function makeOrder(): CropOrder
    {
        return app(CreateCropOrder::class)->handle(
            $this->buyerUser, $this->offer, 20.0, 'kg', 'Cocody', null, null, 'Mobile Money', null, null,
        );
    }

    public function test_a_third_party_cannot_view_the_order(): void
    {
        $order = $this->makeOrder();

        Livewire::actingAs($this->stranger)->test(Show::class, ['cropOrder' => $order])->assertForbidden();
    }

    public function test_an_admin_can_view_the_order_read_only(): void
    {
        $order = $this->makeOrder();

        Livewire::actingAs($this->admin)->test(Show::class, ['cropOrder' => $order])
            ->assertOk()
            ->assertViewHas('isViewerAdmin', true);
    }

    public function test_the_full_flow_through_the_livewire_component(): void
    {
        $order = $this->makeOrder();

        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->call('accept')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('acceptee', $order->status->value);

        // Le prix est visible IMMÉDIATEMENT de l'acheteur — aucune étape admin entre les deux.
        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->set('productPriceTotal', '300000')
            ->set('deliveryFee', '25000')
            ->call('submitPriceProposal')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('proposition_envoyee', $order->status->value);

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->assertSee('300 000')
            ->assertSee('25 000')
            ->call('acceptPriceProposal')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('commande_confirmee', $order->status->value);
        $this->assertSame(325000, $order->total_amount);

        // Livraison directe entre les parties — aucun bouton "aide livraison", juste un
        // moyen de contact + la confirmation de réception par l'acheteur.
        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->assertDontSee('Aide livraison')
            ->call('markDelivered')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('livree', $order->status->value);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_the_buyer_can_refuse_the_price_and_the_producer_resubmits(): void
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);
        $order->fresh()->submitPriceProposal($this->producerUser, 300000, 25000);
        $order->refresh();

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->call('refusePriceProposal')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('acceptee', $order->status->value);

        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->set('productPriceTotal', '280000')
            ->set('deliveryFee', '20000')
            ->call('submitPriceProposal')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('proposition_envoyee', $order->status->value);
        $this->assertSame(280000, $order->product_price_total);
    }

    public function test_a_party_cannot_accept_or_refuse_their_own_price_proposal(): void
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);
        $order->fresh()->submitPriceProposal($this->producerUser, 300000, 25000);
        $order->refresh();

        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->call('acceptPriceProposal')
            ->assertForbidden();
    }

    protected function confirmedOrder(): CropOrder
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);
        $order->fresh()->submitPriceProposal($this->producerUser, 300000, 25000);
        $order = $order->fresh();
        $order->acceptPriceProposal($this->buyerUser);

        return $order->fresh();
    }

    public function test_only_the_buyer_marks_the_order_delivered(): void
    {
        $order = $this->confirmedOrder();

        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->call('markDelivered')
            ->assertForbidden();

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->call('markDelivered')
            ->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('livree', $order->status->value);
    }

    public function test_a_whatsapp_contact_link_appears_once_confirmed(): void
    {
        $this->producerUser->update(['phone' => '0102030405']);
        $order = $this->confirmedOrder();

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->assertViewHas('whatsappLink', fn ($link) => $link !== null && str_contains($link, 'wa.me/2250102030405'));
    }

    public function test_the_refuse_button_is_not_shown_once_accepted(): void
    {
        $order = $this->makeOrder();
        $order->accept($this->producerUser);

        Livewire::actingAs($this->producerUser)->test(Show::class, ['cropOrder' => $order])
            ->assertViewHas('canRefuse', false);
    }

    /**
     * Régression (bug signalé en usage réel) : une fois `livree` atteint, la dernière
     * étape du stepper ("Livrée") doit s'afficher comme ACQUISE (coche verte), jamais
     * comme "étape actuelle" (cercle vide) — la commande est terminée, pas "en cours".
     */
    public function test_the_last_stepper_step_shows_as_done_once_delivered(): void
    {
        $order = $this->confirmedOrder();
        $order->markDelivered($this->buyerUser);

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order->fresh()])
            ->assertDontSee('Étape actuelle');
    }

    /**
     * Régression : une commande passée un jour par un statut du parcours admin-médié
     * désormais retiré (validation admin des conditions, négociation des frais, aide
     * livraison…) garde cette valeur telle quelle dans son historique figé
     * (spatie/activitylog) — la migration de simplification n'a remappé que le statut
     * COURANT des commandes, jamais ces entrées d'historique. Un ::from() strict sur cette
     * valeur dans la vue faisait planter la page (ValueError, signalé en usage réel sur une
     * vraie commande).
     */
    public function test_a_legacy_status_in_the_activity_history_does_not_crash_the_page(): void
    {
        $order = $this->makeOrder();

        Activity::create([
            'log_name' => 'crop_order',
            'description' => 'updated',
            'subject_type' => CropOrder::class,
            'subject_id' => $order->id,
            'event' => 'updated',
            'properties' => ['attributes' => ['status' => 'en_attente_validation_admin']],
        ]);

        Livewire::actingAs($this->buyerUser)->test(Show::class, ['cropOrder' => $order])
            ->assertOk()
            ->assertSee('En attente validation admin');
    }
}
