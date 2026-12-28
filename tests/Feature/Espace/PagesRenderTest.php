<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Pages\Account;
use App\Filament\Espace\Pages\BuyerProfileSettings;
use App\Filament\Espace\Pages\BuyerRequests;
use App\Filament\Espace\Pages\Catalog;
use App\Filament\Espace\Pages\Community;
use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Espace\Pages\ContactOffer;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Espace\Pages\CropOrderDetail;
use App\Filament\Espace\Pages\Dashboard;
use App\Filament\Espace\Pages\Favorites;
use App\Filament\Espace\Pages\FormationCheckout;
use App\Filament\Espace\Pages\ListingCheckout;
use App\Filament\Espace\Pages\Marketplace;
use App\Filament\Espace\Pages\OrderOffer;
use App\Filament\Espace\Pages\Orders;
use App\Filament\Espace\Pages\ProducerProfileSettings;
use App\Filament\Espace\Pages\ProducerRequests;
use App\Filament\Espace\Pages\Progress;
use App\Filament\Espace\Pages\RespondToNeed;
use App\Filament\Espace\Pages\ShopCheckout;
use App\Filament\Espace\Resources\BuyerNeeds\BuyerNeedResource;
use App\Filament\Espace\Resources\CropOffers\CropOfferResource;
use App\Models\MarketplaceListing;

/** Chaque écran de « Mon espace » s'ouvre pour le bon profil — et seulement pour lui. */
class PagesRenderTest extends EspaceTestCase
{
    public function test_a_guest_is_sent_to_the_espace_login(): void
    {
        $this->get(Dashboard::getUrl())->assertRedirect(filament()->getPanel('espace')->getLoginUrl());
    }

    public function test_the_learner_pages_open(): void
    {
        $this->premiumFormation();
        $free = $this->freeFormation();
        $product = $this->shopProduct();
        $this->listing();

        $this->actingAs($this->learner);

        $this->get(Dashboard::getUrl())->assertOk()->assertSee('Bonjour Awa');
        $this->get(Catalog::getUrl())->assertOk();
        $this->get(Catalog::getUrl(['onglet' => 'explorer']))->assertOk()->assertSee('Culture intensive');
        $this->get(Progress::getUrl())->assertOk();
        $this->get(Marketplace::getUrl())->assertOk()->assertSee('Engrais bio')->assertSee('10 tonnes de manioc frais');
        $this->get(Community::getUrl())->assertOk();
        $this->get(Orders::getUrl())->assertOk();
        $this->get(Account::getUrl())->assertOk()->assertSee('Awa Koné');
        $this->get(ShopCheckout::getUrl(['product' => $product]))->assertOk()->assertSee('Engrais bio');
        $this->get(ListingCheckout::getUrl(['listing' => MarketplaceListing::first()]))->assertOk();
        $this->get(CoursePlayer::getUrl(['formation' => $free]))->assertOk()->assertSee('Choisir ses boutures');
    }

    /** Sans « grid-cols-1 », un titre long élargit la colonne et le tableau de bord dépasse de l'écran d'un téléphone. */
    public function test_the_dashboard_columns_cannot_outgrow_a_phone_screen(): void
    {
        foreach ([$this->learner, $this->producerUser] as $member) {
            $html = $this->actingAs($member)->get(Dashboard::getUrl())->assertOk()->getContent();

            $this->assertStringContainsString('grid grid-cols-1 gap-6', $html);
            $this->assertDoesNotMatchRegularExpression('/class="grid gap-\d (sm|md|lg):grid-cols/', $html);
        }
    }

    public function test_the_premium_checkout_opens_and_shows_the_payment_instructions(): void
    {
        $formation = $this->premiumFormation();

        $this->actingAs($this->learner)
            ->get(FormationCheckout::getUrl(['formation' => $formation]))
            ->assertOk()
            ->assertSee('15 000 FCFA')
            ->assertSee('Comment payer');
    }

    public function test_a_premium_course_stays_closed_before_payment(): void
    {
        $formation = $this->premiumFormation();

        // Plus de page d'erreur : le membre est envoyé au paiement, sans voir les leçons.
        $this->actingAs($this->learner)->get(CoursePlayer::getUrl(['formation' => $formation]))
            ->assertRedirect(FormationCheckout::getUrl(['formation' => $formation]));
    }

    public function test_the_producer_pages_open(): void
    {
        $this->actingAs($this->producerUser);

        $this->get(Dashboard::getUrl())->assertOk()->assertSee('Espace producteur');
        $this->get(ProducerProfileSettings::getUrl())->assertOk()->assertSee('Ferme Kouassi');
        $this->get(CropOfferResource::getUrl())->assertOk()->assertSee('Manioc frais');
        $this->get(CropOfferResource::getUrl('create'))->assertOk();
        $this->get(CropOfferResource::getUrl('edit', ['record' => $this->offer]))->assertOk();
        $this->get(ProducerRequests::getUrl())->assertOk();
        $this->get(RespondToNeed::getUrl(['need' => $this->need]))->assertOk()->assertSee('Gari');
    }

    public function test_the_buyer_pages_open(): void
    {
        $this->actingAs($this->buyerUser);

        $this->get(Dashboard::getUrl())->assertOk()->assertSee('Espace acheteur');
        $this->get(BuyerProfileSettings::getUrl())->assertOk();
        $this->get(BuyerNeedResource::getUrl())->assertOk()->assertSee('Gari');
        $this->get(BuyerNeedResource::getUrl('create'))->assertOk();
        $this->get(BuyerNeedResource::getUrl('edit', ['record' => $this->need]))->assertOk();
        $this->get(BuyerNeedResource::getUrl('quotes', ['record' => $this->need]))->assertOk();
        $this->get(BuyerRequests::getUrl())->assertOk();
        $this->get(Favorites::getUrl())->assertOk();
        $this->get(ContactOffer::getUrl(['offer' => $this->offer]))->assertOk()->assertSee('Manioc frais');
        // Un seul bouton « Commander » : l'ancienne page de commande renvoie vers la demande.
        $this->get(OrderOffer::getUrl(['offer' => $this->offer]))->assertRedirect(ContactOffer::getUrl(['offer' => $this->offer]));
    }

    public function test_the_tracking_screens_open_for_both_parties(): void
    {
        $request = $this->connectionRequest();
        $order = $this->cropOrder();

        foreach ([$this->buyerUser, $this->producerUser] as $party) {
            $this->actingAs($party)
                ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
                ->assertOk()
                ->assertSee('Bonjour, intéressé par 20 kg.')
                ->assertDontSee('Vue administrateur');

            $this->actingAs($party)
                ->get(CropOrderDetail::getUrl(['cropOrder' => $order]))
                ->assertOk()
                ->assertSee('Manioc frais');
        }
    }

    public function test_the_deal_page_shows_the_agreement_once_confirmed(): void
    {
        $request = $this->connectionRequest();
        $request->accept($this->producerUser);
        $request->moveToNegotiation($this->buyerUser);
        $request->propose($this->producerUser);
        $request->confirmCollaboration($this->buyerUser);

        $this->actingAs($this->buyerUser)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertOk()
            ->assertSee('Votre accord')
            ->assertSee('reçu la marchandise')
            ->assertDontSee('Déclarer un paiement');

        $this->actingAs($this->producerUser)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertOk()
            ->assertSee('Votre accord')
            ->assertDontSee('reçu la marchandise');
    }

    public function test_a_third_party_cannot_open_someone_elses_tracking_screens(): void
    {
        $request = $this->connectionRequest();
        $order = $this->cropOrder();

        $this->actingAs($this->stranger)->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))->assertForbidden();
        $this->actingAs($this->stranger)->get(CropOrderDetail::getUrl(['cropOrder' => $order]))->assertForbidden();
    }

    public function test_the_admin_reads_tracking_screens_with_a_read_only_banner(): void
    {
        $request = $this->connectionRequest();
        $order = $this->cropOrder();

        $this->actingAs($this->admin)
            ->get(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]))
            ->assertOk()
            ->assertSee('Vue administrateur')
            ->assertDontSee('Accepter la demande');

        $this->actingAs($this->admin)
            ->get(CropOrderDetail::getUrl(['cropOrder' => $order]))
            ->assertOk()
            ->assertSee('Vue administrateur')
            ->assertSee('Signaler un litige');
    }

    public function test_producer_and_buyer_screens_send_a_plain_learner_to_the_activation_page(): void
    {
        $this->actingAs($this->learner);

        $this->get(CropOfferResource::getUrl())->assertForbidden();
        $this->get(BuyerNeedResource::getUrl())->assertForbidden();
        $this->get(ProducerProfileSettings::getUrl())->assertOk()->assertSee('Devenir producteur');
    }

    public function test_a_suspended_account_is_logged_out(): void
    {
        $this->learner->forceFill(['status' => 'suspendu'])->save();

        $this->actingAs($this->learner)->get(Dashboard::getUrl())->assertRedirect();
        $this->assertGuest();
    }
}
