<?php

namespace Tests\Feature;

use App\Filament\Espace\Pages\ContactOffer;
use App\Filament\Espace\Pages\OrderOffer;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\ProducerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProducerShowTest extends TestCase
{
    use RefreshDatabase;

    protected function producer(array $userAttrs = [], array $profileAttrs = []): ProducerProfile
    {
        $user = User::factory()->create($userAttrs);

        return ProducerProfile::create(array_merge([
            'user_id' => $user->id, 'business_name' => 'Ferme Kouassi',
            'bio' => 'Producteur familial depuis trois générations.',
            'zone' => 'Daloa, Haut-Sassandra', 'activity_type' => 'recolte',
        ], $profileAttrs));
    }

    protected function offer(ProducerProfile $profile, array $attrs = []): CropOffer
    {
        return CropOffer::create(array_merge([
            'producer_profile_id' => $profile->id, 'product_name' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ], $attrs));
    }

    public function test_the_page_shows_the_profile_and_every_published_offer_without_the_catalog_cap_of_three(): void
    {
        $profile = $this->producer();
        $this->offer($profile, ['product_name' => 'Manioc frais']);
        $this->offer($profile, ['product_name' => 'Attiéké artisanal']);
        $this->offer($profile, ['product_name' => 'Gari fin']);
        $this->offer($profile, ['product_name' => 'Boutures améliorées']);

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertSee('Ferme Kouassi')
            ->assertSee('Producteur familial depuis trois générations.')
            ->assertSee('Daloa, Haut-Sassandra')
            ->assertSee('Manioc frais')
            ->assertSee('Attiéké artisanal')
            ->assertSee('Gari fin')
            ->assertSee('Boutures améliorées');
    }

    public function test_a_draft_or_unavailable_offer_is_never_shown_on_the_profile(): void
    {
        $profile = $this->producer();
        $this->offer($profile, ['product_name' => 'Manioc frais']);
        $this->offer($profile, ['product_name' => 'Brouillon caché', 'status' => 'brouillon']);
        $this->offer($profile, ['product_name' => 'Rupture cachée', 'is_available' => false]);

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertSee('Manioc frais')
            ->assertDontSee('Brouillon caché')
            ->assertDontSee('Rupture cachée');
    }

    public function test_a_producer_belonging_to_a_suspended_account_404s(): void
    {
        $profile = $this->producer(['status' => 'suspendu']);
        $this->offer($profile);

        $this->get(route('producers.show', $profile))->assertNotFound();
    }

    public function test_a_producer_without_any_offer_still_has_a_visible_profile(): void
    {
        $profile = $this->producer();

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertSee('Ferme Kouassi')
            ->assertSee('Aucune offre publiée pour le moment.');
    }

    public function test_the_verified_badge_shows_only_when_verified(): void
    {
        $profile = $this->producer();
        $this->offer($profile);

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertDontSee('Producteur vérifié');

        $profile->forceFill(['verified_at' => now()])->save();

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertSee('Producteur vérifié');
    }

    public function test_no_personal_contact_information_is_exposed_on_the_profile(): void
    {
        $profile = $this->producer(['phone' => '0700000099', 'email' => 'secret-producer@example.com']);
        $this->offer($profile);

        $this->get(route('producers.show', $profile))
            ->assertOk()
            ->assertDontSee('0700000099')
            ->assertDontSee('secret-producer@example.com');
    }

    public function test_a_logged_in_buyer_can_toggle_the_favorite_from_the_profile(): void
    {
        $profile = $this->producer();
        $this->offer($profile);
        $buyer = User::factory()->create();

        $this->assertFalse($buyer->favoriteProducers()->where('producer_profiles.id', $profile->id)->exists());

        $this->actingAs($buyer)->post(route('producers.favorite.toggle', $profile))->assertRedirect();

        $this->assertTrue($buyer->fresh()->favoriteProducers()->where('producer_profiles.id', $profile->id)->exists());
    }

    public function test_the_catalog_card_links_to_the_profile_page(): void
    {
        $profile = $this->producer();
        $this->offer($profile);

        $this->get(route('producers.index'))
            ->assertOk()
            ->assertSee(route('producers.show', $profile), false);
    }

    /* ------------------------------------------------------------------ *
     |  Un seul bouton « Commander » par offre (parcours en 4 étapes) — le
     |  même pour tout le monde : un invité passe par la connexion, un compte
     |  sans espace acheteur est invité à l'activer en arrivant sur la page.
     * ------------------------------------------------------------------ */

    public function test_every_visitor_sees_one_order_button_per_offer(): void
    {
        $profile = $this->producer();
        $offer = $this->offer($profile);
        $buyerUser = User::factory()->create();
        BuyerProfile::create(['user_id' => $buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        foreach ([null, $buyerUser, User::factory()->create()] as $visitor) {
            $visitor ? $this->actingAs($visitor) : auth()->logout();

            $this->get(route('producers.show', $profile))
                ->assertOk()
                ->assertSee('Commander')
                ->assertSee(ContactOffer::getUrl(['offer' => $offer]), false)
                ->assertDontSee(OrderOffer::getUrl(['offer' => $offer]), false)
                ->assertDontSee('Passer une commande')
                ->assertDontSee('Négocier');
        }
    }
}
