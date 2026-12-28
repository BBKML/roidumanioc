<?php

namespace Tests\Feature\Public;

use App\Models\CropOffer;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F16 (audit Stitch) : la fiche produit publique (/produits/{cropOffer}) n'avait aucun
 * test. Comblé ici, même schéma que tests/Feature/Public/CatalogueTest.php.
 */
class ProductShowTest extends TestCase
{
    use RefreshDatabase;

    protected function producerWithOffer(array $userAttrs = [], array $offerAttrs = []): CropOffer
    {
        $user = User::factory()->create($userAttrs);
        $profile = ProducerProfile::create([
            'user_id' => $user->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa, Haut-Sassandra', 'activity_type' => 'recolte',
        ]);

        return CropOffer::create(array_merge([
            'producer_profile_id' => $profile->id, 'product_name' => 'Manioc frais',
            'quantity' => 300, 'unit' => 'sac', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ], $offerAttrs));
    }

    public function test_a_published_offer_responds_ok(): void
    {
        $offer = $this->producerWithOffer();

        $this->get(route('products.show', $offer))
            ->assertOk()
            ->assertSee('Manioc frais')
            ->assertSee('Ferme Kouassi');
    }

    public function test_a_draft_offer_returns_404(): void
    {
        $offer = $this->producerWithOffer(offerAttrs: ['status' => 'brouillon']);

        $this->get(route('products.show', $offer))->assertNotFound();
    }

    public function test_an_unavailable_offer_returns_404(): void
    {
        $offer = $this->producerWithOffer(offerAttrs: ['is_available' => false]);

        $this->get(route('products.show', $offer))->assertNotFound();
    }

    public function test_an_offer_from_a_suspended_producer_returns_404(): void
    {
        $offer = $this->producerWithOffer(['status' => 'suspendu']);

        $this->get(route('products.show', $offer))->assertNotFound();
    }

    public function test_price_tiers_are_displayed(): void
    {
        $offer = $this->producerWithOffer();
        $offer->priceTiers()->create(['min_quantity' => 10, 'price' => 8000, 'position' => 0]);
        $offer->priceTiers()->create(['min_quantity' => 50, 'price' => 7500, 'position' => 1]);

        $this->get(route('products.show', $offer))
            ->assertOk()
            ->assertSee('8 000 FCFA')
            ->assertSee('7 500 FCFA');
    }

    /**
     * Un seul site : la fiche produit garde l'en-tête et le pied de page de la vitrine (plus
     * de gabarit « marketplace » à part) et un fil d'Ariane qui la rattache au Marché. Le
     * contenu `.mkt-*` reste sous un ancêtre `.mkt` (sinon ses var(--mkt-*) ne résolvent rien).
     */
    public function test_the_page_uses_the_shared_site_header_and_footer(): void
    {
        $offer = $this->producerWithOffer();

        $this->get(route('products.show', $offer))
            ->assertOk()
            ->assertSee('<header class="site-header" id="header">', false)
            ->assertSee('<footer class="site-footer">', false)
            ->assertDontSee('mkt-header', false)
            ->assertSee('class="mkt mkt-embedded mkt-site"', false)
            ->assertSee('class="crumbs"', false)
            ->assertSee(route('producers.show', $offer->producerProfile), false);
    }
}
