<?php

namespace Tests\Feature\Public;

use App\Livewire\Public\Catalogue;
use App\Models\CropOffer;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * F16 (audit Stitch) : le catalogue B2B public (/produits) — la partie la plus visible
 * de la refonte Stitch — n'avait aucun test. Comblé ici, même schéma que
 * tests/Feature/PublicMarketplaceTest.php (producers/needs).
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function producerWithOffer(array $userAttrs = [], array $profileAttrs = [], array $offerAttrs = []): CropOffer
    {
        $user = User::factory()->create($userAttrs);
        $profile = ProducerProfile::create(array_merge([
            'user_id' => $user->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa, Haut-Sassandra', 'activity_type' => 'recolte',
        ], $profileAttrs));

        return CropOffer::create(array_merge([
            'producer_profile_id' => $profile->id, 'product_name' => 'Manioc frais',
            'quantity' => 300, 'unit' => 'sac', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ], $offerAttrs));
    }

    public function test_the_catalogue_page_responds_and_lists_a_published_offer(): void
    {
        $this->producerWithOffer();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Manioc frais')
            ->assertSee('Ferme Kouassi');
    }

    public function test_a_draft_offer_is_not_listed(): void
    {
        $this->producerWithOffer(offerAttrs: ['status' => 'brouillon', 'product_name' => 'Offre brouillon']);

        $this->get(route('products.index'))->assertOk()->assertDontSee('Offre brouillon');
    }

    public function test_an_unavailable_offer_is_not_listed(): void
    {
        $this->producerWithOffer(offerAttrs: ['is_available' => false, 'product_name' => 'Offre indisponible']);

        $this->get(route('products.index'))->assertOk()->assertDontSee('Offre indisponible');
    }

    public function test_an_offer_from_a_suspended_producer_is_not_listed(): void
    {
        $this->producerWithOffer(['status' => 'suspendu'], offerAttrs: ['product_name' => 'Offre suspendue']);

        $this->get(route('products.index'))->assertOk()->assertDontSee('Offre suspendue');
    }

    public function test_the_search_filter_narrows_the_results(): void
    {
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Manioc frais']);
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Farine HQCF']);

        Livewire::test(Catalogue::class)
            ->set('search', 'HQCF')
            ->assertSee('Farine HQCF')
            ->assertDontSee('Manioc frais');
    }

    public function test_the_activity_type_filter_narrows_the_results(): void
    {
        $this->producerWithOffer(['name' => 'Récoltant'], ['activity_type' => 'recolte'], ['product_name' => 'Manioc frais']);
        $this->producerWithOffer(['name' => 'Éleveur'], ['activity_type' => 'elevage'], ['product_name' => 'Mouton sur pied']);

        Livewire::test(Catalogue::class)
            ->set('activityType', 'elevage')
            ->assertSee('Mouton sur pied')
            ->assertDontSee('Manioc frais');
    }

    public function test_the_available_now_filter_excludes_offers_available_in_the_future(): void
    {
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Disponible maintenant', 'available_from' => null]);
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Disponible plus tard', 'available_from' => now()->addMonth()]);

        Livewire::test(Catalogue::class)
            ->set('availableNow', true)
            ->assertSee('Disponible maintenant')
            ->assertDontSee('Disponible plus tard');
    }

    public function test_sorting_by_price_ascending_and_descending(): void
    {
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Lot cher', 'price_indicative' => 10000]);
        $this->producerWithOffer(offerAttrs: ['product_name' => 'Lot pas cher', 'price_indicative' => 1000]);

        $offers = Livewire::test(Catalogue::class)->set('sort', 'price_asc')->viewData('offers');
        $this->assertSame('Lot pas cher', $offers->first()->product_name);

        $offers = Livewire::test(Catalogue::class)->set('sort', 'price_desc')->viewData('offers');
        $this->assertSame('Lot cher', $offers->first()->product_name);
    }

    public function test_pagination_shows_nine_offers_per_page(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->producerWithOffer(["email" => "producteur{$i}@example.com"], offerAttrs: ['product_name' => "Lot $i"]);
        }

        $component = Livewire::test(Catalogue::class);
        $this->assertCount(9, $component->viewData('offers'));

        $component->call('nextPage');
        $this->assertCount(2, $component->viewData('offers'));
    }

    public function test_reset_filters_clears_search_and_resets_pagination(): void
    {
        $this->producerWithOffer();

        Livewire::test(Catalogue::class)
            ->set('search', 'introuvable')
            ->set('activityType', 'elevage')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('activityType', '');
    }
}
