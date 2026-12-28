<?php

namespace Tests\Feature\Buyer;

use App\Actions\CreateConnectionRequest;
use App\Livewire\Buyer\NeedQuotes;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comparaison des devis reçus pour un même besoin (§7 — le cœur du modèle Alibaba : un
 * acheteur diffuse une demande, plusieurs producteurs répondent, il compare). Purement
 * additif au-dessus du catalogue existant : agrège les ConnectionRequest déjà créées
 * (App\Livewire\Connect\RequestNeed), aucune nouvelle donnée.
 */
class NeedQuotesTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyerUser;

    protected BuyerProfile $buyerProfile;

    protected BuyerNeed $need;

    protected User $producerA;

    protected User $producerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyerUser = User::factory()->create();
        $this->buyerProfile = BuyerProfile::create(['user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        $this->need = BuyerNeed::create([
            'buyer_profile_id' => $this->buyerProfile->id, 'product_wanted' => 'Manioc frais',
            'quantity' => 2000, 'unit' => 'kg', 'location' => 'Abidjan', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        $this->producerA = User::factory()->create();
        ProducerProfile::create([
            'user_id' => $this->producerA->id, 'business_name' => 'Ferme A', 'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);

        $this->producerB = User::factory()->create();
        ProducerProfile::create([
            'user_id' => $this->producerB->id, 'business_name' => 'Ferme B', 'zone' => 'Bouaké', 'activity_type' => 'recolte',
        ]);
    }

    protected function respond(User $producer, float $quantity, int $priceTotal): void
    {
        app(CreateConnectionRequest::class)->handle(
            $producer, 'producteur', $this->need, 'Voici mon devis', $quantity, $priceTotal,
        );
    }

    public function test_the_buyer_sees_every_producer_quote_side_by_side(): void
    {
        $this->respond($this->producerA, 2000, 500000);
        $this->respond($this->producerB, 2000, 460000);

        Livewire::actingAs($this->buyerUser)->test(NeedQuotes::class, ['need' => $this->need])
            ->assertOk()
            ->assertSee('Ferme A')
            ->assertSee('Ferme B')
            ->assertSee('500 000')
            ->assertSee('460 000');
    }

    public function test_an_empty_state_is_shown_when_nobody_has_responded_yet(): void
    {
        Livewire::actingAs($this->buyerUser)->test(NeedQuotes::class, ['need' => $this->need])
            ->assertOk()
            ->assertSee('Aucun producteur')
            ->assertSee('encore répondu');
    }

    public function test_another_buyer_cannot_view_someone_elses_need_quotes(): void
    {
        $intruder = User::factory()->create();
        BuyerProfile::create(['user_id' => $intruder->id, 'buyer_type' => 'commercant', 'zone' => 'Abidjan']);

        Livewire::actingAs($intruder)->test(NeedQuotes::class, ['need' => $this->need])
            ->assertForbidden();
    }

    public function test_a_producer_cannot_view_the_buyers_quotes_screen(): void
    {
        $this->respond($this->producerA, 2000, 500000);

        Livewire::actingAs($this->producerA)->test(NeedQuotes::class, ['need' => $this->need])
            ->assertForbidden();
    }

    public function test_the_quotes_count_badge_links_from_the_needs_list(): void
    {
        $this->respond($this->producerA, 2000, 500000);

        $this->actingAs($this->buyerUser)
            ->get(route('learner.buyer.needs'))
            ->assertSee('1 devis reçu');

        $this->actingAs($this->buyerUser)
            ->get(route('learner.buyer.needs.quotes', $this->need))
            ->assertOk()
            ->assertSee('Ferme A');
    }
}
