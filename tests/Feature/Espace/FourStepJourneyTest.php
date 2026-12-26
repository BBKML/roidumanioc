<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Espace\Pages\ContactOffer;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use App\Models\CropOfferPriceTier;
use Livewire\Livewire;

/**
 * Mise en relation en 4 étapes : Demande → Discussion → Accord → Reçu. Une seule page
 * pour toute l'affaire, un seul bouton « Commander », et WhatsApp après l'accord pour
 * le paiement et la livraison.
 */
class FourStepJourneyTest extends EspaceTestCase
{
    private function agreedRequest(?ConnectionRequest $request = null): ConnectionRequest
    {
        $request ??= $this->connectionRequest();
        $request->accept($this->producerUser);
        $request->moveToNegotiation($this->buyerUser);
        $request->propose($this->producerUser);
        $request->confirmCollaboration($this->buyerUser);

        return $request->fresh();
    }

    public function test_the_stage_follows_the_four_steps(): void
    {
        $request = $this->connectionRequest();
        $this->assertSame(['index' => 0, 'terminal' => null], $request->stage());

        $request->accept($this->producerUser);
        $this->assertSame(1, $request->fresh()->stage()['index']);

        $request->moveToNegotiation($this->buyerUser);
        $request->propose($this->producerUser);
        $this->assertSame(1, $request->fresh()->stage()['index']);

        $request->confirmCollaboration($this->buyerUser);
        $this->assertSame(['index' => 2, 'terminal' => null], $request->fresh()->stage());

        Collaboration::where('connection_request_id', $request->id)->firstOrFail()->markReceived($this->buyerUser);
        $this->assertSame(['index' => 3, 'terminal' => null], $request->fresh()->stage());
    }

    public function test_a_refused_request_stops_on_its_step_with_a_label(): void
    {
        $request = $this->connectionRequest();
        $request->refuse($this->producerUser);

        $stage = $request->fresh()->stage();
        $this->assertSame(0, $stage['index']);
        $this->assertSame('Refusée', $stage['terminal']);
    }

    public function test_a_cancelled_agreement_is_shown_as_such(): void
    {
        $request = $this->agreedRequest();
        $request->collaboration->cancel($this->producerUser);

        $this->assertSame(['index' => 2, 'terminal' => 'Accord annulé'], $request->fresh()->stage());
    }

    public function test_the_deal_page_shows_the_four_steps_and_the_next_step(): void
    {
        $request = $this->connectionRequest();

        $this->actingAs($this->producerUser)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertOk()
            ->assertSeeInOrder(['Demande', 'Discussion', 'Accord', 'Reçu'])
            ->assertDontSee('sur WhatsApp');
    }

    public function test_whatsapp_appears_only_after_the_agreement(): void
    {
        $this->producerUser->update(['phone' => '0700000055']);
        $request = $this->connectionRequest();

        $this->actingAs($this->buyerUser)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertDontSee('wa.me/2250700000055', false);

        $request = $this->agreedRequest($request);

        $this->actingAs($this->buyerUser)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertSee('wa.me/2250700000055', false)
            ->assertSee('Ferme Kouassi');
    }

    /** Bug corrigé : le prix UNITAIRE de l'offre était pré-rempli comme prix TOTAL. */
    public function test_the_order_page_prefills_the_total_price_not_the_unit_price(): void
    {
        // 100 kg à 150 FCFA/kg.
        Livewire::actingAs($this->buyerUser)->test(ContactOffer::class, ['offer' => $this->offer])
            ->assertFormSet(['quantity' => 100, 'price_total' => 15000]);
    }

    public function test_the_total_uses_the_matching_price_tier(): void
    {
        CropOfferPriceTier::create(['crop_offer_id' => $this->offer->id, 'min_quantity' => 50, 'price' => 120, 'position' => 1]);
        CropOfferPriceTier::create(['crop_offer_id' => $this->offer->id, 'min_quantity' => 200, 'price' => 100, 'position' => 2]);
        $offer = $this->offer->fresh('priceTiers');

        $this->assertSame(3000, $offer->indicativeTotalFor(20));    // aucun palier → prix indicatif 150
        $this->assertSame(12000, $offer->indicativeTotalFor(100));  // palier ≥ 50 → 120
        $this->assertSame(25000, $offer->indicativeTotalFor(250));  // palier ≥ 200 → 100
    }

    public function test_the_order_page_sends_a_request_and_opens_the_deal(): void
    {
        Livewire::actingAs($this->buyerUser)->test(ContactOffer::class, ['offer' => $this->offer])
            ->assertSee('Envoyer ma commande')
            ->fillForm(['quantity' => 20, 'price_total' => 3000, 'message' => 'Pour samedi.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $request = ConnectionRequest::latest('id')->firstOrFail();
        $this->assertSame(3000, $request->initial_proposal_terms['price_total'] ?? null);
        $this->assertSame($this->offer->id, $request->crop_offer_id);
        $this->assertSame($this->buyerUser->id, $request->requester_user_id);
    }
}
