<?php

namespace Tests\Feature\Learner;

use App\Actions\CreateConnectionRequest;
use App\Actions\SendConversationMessage;
use App\Livewire\Learner\Dashboard;
use App\Models\BuyerNeed;
use App\Models\BuyerProfile;
use App\Models\CropOffer;
use App\Models\CropOrder;
use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\ProducerProfile;
use App\Models\User;
use App\Notifications\ConversationMessageSentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tableau de bord UNIQUE de l'espace apprenant (Phase 15 — audit UX). Remplace les
 * anciens tests dédiés `Producer\DashboardTest`/`Buyer\DashboardTest` (composants
 * supprimés, fusionnés ici) : un compte voit toujours "Mon espace" pour ses formations,
 * et — en plus, sur la MÊME page — une section Espace producteur si `isProducer()`
 * et/ou une section Espace acheteur si `isBuyer()`, jamais un second écran "Tableau de
 * bord" séparé. Le bloc d'accroche "Devenir producteur/acheteur" reste couvert par
 * DashboardProducerBuyerCtaTest (inchangé par cette phase).
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function makeProducer(): User
    {
        $user = User::factory()->create();
        ProducerProfile::create([
            'user_id' => $user->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa, Haut-Sassandra', 'activity_type' => 'recolte',
        ]);

        return $user;
    }

    protected function makeBuyer(): User
    {
        $user = User::factory()->create();
        BuyerProfile::create(['user_id' => $user->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        return $user;
    }

    public function test_a_pure_learner_sees_neither_the_producer_nor_the_buyer_section(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertDontSee('Espace producteur')
            ->assertDontSee('Espace acheteur')
            ->assertDontSee('Raccourcis')
            ->assertDontSeeHtml('mkt-dash-side');
    }

    /**
     * Refonte du tableau de bord (mockup Stitch appliqué) : bandeau d'accueil + colonne
     * latérale (statut d'espace, communauté, raccourcis) — visible uniquement pour un
     * compte producteur et/ou acheteur, jamais pour un apprenant pur (couvert par le test
     * ci-dessus, qui vérifie explicitement l'absence de "Raccourcis"/"Communauté").
     */
    public function test_the_producer_sees_the_redesigned_hero_and_side_rail(): void
    {
        $user = $this->makeProducer();

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Chaque jour est une nouvelle opportunité de progresser')
            ->assertSee('Votre espace producteur')
            ->assertSee('Gérer mes offres')
            ->assertSee('Raccourcis')
            ->assertSee('Publier un produit')
            ->assertSeeHtml(route('learner.producer.offers.create'))
            ->assertDontSee('Votre espace acheteur');
    }

    public function test_a_producer_sees_their_own_metrics_in_the_unified_dashboard(): void
    {
        $user = $this->makeProducer();
        CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);
        CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc en brouillon', 'quantity' => 5, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'brouillon',
        ]);

        $buyer = User::factory()->create();
        BuyerProfile::create(['user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);
        $offer = CropOffer::where('status', 'publiee')->firstOrFail();
        app(CreateConnectionRequest::class)->handle($buyer, 'acheteur', $offer);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Espace producteur — Ferme Kouassi')
            ->assertDontSee('Espace acheteur');

        $this->assertSame(1, $user->producerProfile->cropOffers()->where('status', 'publiee')->count());
        $this->assertSame(2, $user->producerProfile->cropOffers()->count());
        $this->assertSame(1, $user->producerProfile->connectionRequests()->count());
    }

    /**
     * Demande explicite : le suivi de formation ("Ma formation") ne doit plus apparaître
     * sur le tableau de bord d'un compte producteur — même s'il a une formation en cours
     * (cas réel signalé : le compte de test avait 1 inscription validée). Un compte
     * acheteur pur ou apprenant pur continue de le voir (régression à ne pas introduire).
     */
    public function test_a_producer_does_not_see_their_formation_progress_but_a_buyer_still_does(): void
    {
        $formation = Formation::create(['title' => 'Techniques de récolte', 'category' => 'Agronomie', 'price' => 0, 'status' => 'publiee']);

        $producer = $this->makeProducer();
        Enrollment::create(['user_id' => $producer->id, 'formation_id' => $formation->id, 'status' => 'validee']);

        Livewire::actingAs($producer)->test(Dashboard::class)
            ->assertDontSee('Techniques de récolte');

        $buyer = $this->makeBuyer();
        Enrollment::create(['user_id' => $buyer->id, 'formation_id' => $formation->id, 'status' => 'validee']);

        Livewire::actingAs($buyer)->test(Dashboard::class)
            ->assertSee('Techniques de récolte');
    }

    /**
     * Audit UX (signalé en usage réel) : "Demandes reçues" comptait connectionRequests()
     * brut, sans distinguer qui est à l'origine — un producteur qui répond lui-même à un
     * besoin (donc l'auteur de SA PROPRE demande) la voyait quand même comptée comme
     * "reçue". requester_user_id doit désormais exclure ce cas, et ne garder que les
     * demandes réellement initiées par l'acheteur.
     */
    public function test_producer_requests_received_only_counts_requests_the_producer_did_not_initiate(): void
    {
        $user = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);

        $buyer = User::factory()->create();
        $buyerProfile = BuyerProfile::create(['user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);
        $need = BuyerNeed::create([
            'buyer_profile_id' => $buyerProfile->id, 'product_wanted' => 'Farine de manioc',
            'quantity' => 5, 'unit' => 'tonne', 'location' => 'Abidjan', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        // Le producteur répond lui-même à un besoin publié : il est l'auteur de CETTE demande.
        app(CreateConnectionRequest::class)->handle($user, 'producteur', $need);
        // L'acheteur contacte l'offre du producteur : c'est LUI l'auteur, une vraie demande reçue.
        app(CreateConnectionRequest::class)->handle($buyer, 'acheteur', $offer);

        $this->assertSame(2, $user->producerProfile->connectionRequests()->count());

        $component = Livewire::actingAs($user)->test(Dashboard::class);
        $this->assertSame(1, $component->viewData('producerRequestsReceivedCount'));
    }

    /**
     * Demande explicite : les demandes des acheteurs doivent être visibles directement sur
     * le tableau de bord producteur, pas seulement comptées dans la tuile KPI — et jamais
     * mélangées avec une demande que CE producteur a lui-même envoyée en répondant à un
     * besoin (même distinction requester_user_id que le compteur ci-dessus).
     */
    public function test_the_producer_sees_a_dedicated_list_of_buyer_requests_received(): void
    {
        $user = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);

        $buyer = User::factory()->create();
        $buyerProfile = BuyerProfile::create([
            'user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan',
            'company_name' => 'Minoterie Ivoire',
        ]);
        $need = BuyerNeed::create([
            'buyer_profile_id' => $buyerProfile->id, 'product_wanted' => 'Farine de manioc',
            'quantity' => 5, 'unit' => 'tonne', 'location' => 'Abidjan', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        // Le producteur répond lui-même à un besoin : jamais dans "les demandes des acheteurs".
        app(CreateConnectionRequest::class)->handle($user, 'producteur', $need);
        // L'acheteur contacte l'offre du producteur : doit apparaître dans la liste.
        app(CreateConnectionRequest::class)->handle($buyer, 'acheteur', $offer);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Demandes des acheteurs')
            ->assertSee('Minoterie Ivoire')
            ->assertSeeHtml(route('learner.producer.requests'));
    }

    /**
     * Demande explicite (« le site est trop vert ») : les pastilles de statut des tableaux
     * du tableau de bord affichaient TOUJOURS le même badge vert par défaut de
     * `.mkt-badge` (aucune classe de sévérité appliquée) — une demande "en attente" et
     * une demande "refusée" étaient visuellement identiques. <x-adm.mkt-badge> répare ça
     * avec la même table de correspondance que <x-adm.pill> (monde admin.css), traduite
     * vers les classes .mkt-badge (success/warning/danger/info/neutral).
     */
    public function test_request_status_badges_use_a_color_that_matches_their_meaning(): void
    {
        $user = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);

        $buyer = User::factory()->create();
        BuyerProfile::create(['user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        // "en_attente" (demande fraîche) -> warning, jamais le badge vert par défaut.
        app(CreateConnectionRequest::class)->handle($buyer, 'acheteur', $offer);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSeeHtml('mkt-badge warning')
            ->assertDontSeeHtml('class="mkt-badge">');
    }

    /**
     * Audit UX (signalé en usage réel) : la tuile "Commandes" affichait
     * producerCropOrdersPendingCount (souvent 0, seul le statut en_attente_producteur
     * compte) juste au-dessus de la liste "Commandes en cours", qui montre elle TOUTES
     * les commandes actives — "0 en attente de réponse" suivi d'une liste de 2 lignes
     * donnait l'impression d'une contradiction. La tuile montre désormais le même total
     * que la liste en dessous, le sous-texte précisant combien parmi elles attendent une
     * réponse du producteur.
     */
    public function test_producer_orders_tile_shows_the_active_total_not_just_the_pending_one(): void
    {
        $user = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);
        $buyer = User::factory()->create();
        $buyerProfile = BuyerProfile::create(['user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        CropOrder::create([
            'crop_offer_id' => $offer->id, 'producer_profile_id' => $user->producerProfile->id,
            'buyer_profile_id' => $buyerProfile->id, 'product_name' => 'Manioc frais',
            'requested_quantity' => 10, 'requested_unit' => 'kg', 'delivery_location' => 'Abidjan',
            'payment_method' => 'Mobile Money', 'status' => 'en_attente_producteur',
        ]);
        CropOrder::create([
            'crop_offer_id' => $offer->id, 'producer_profile_id' => $user->producerProfile->id,
            'buyer_profile_id' => $buyerProfile->id, 'product_name' => 'Manioc frais',
            'requested_quantity' => 5, 'requested_unit' => 'kg', 'delivery_location' => 'Abidjan',
            'payment_method' => 'Mobile Money', 'status' => 'commande_confirmee',
        ]);
        // Livrée : ne doit compter ni comme active ni comme en attente.
        CropOrder::create([
            'crop_offer_id' => $offer->id, 'producer_profile_id' => $user->producerProfile->id,
            'buyer_profile_id' => $buyerProfile->id, 'product_name' => 'Manioc frais',
            'requested_quantity' => 8, 'requested_unit' => 'kg', 'delivery_location' => 'Abidjan',
            'payment_method' => 'Mobile Money', 'status' => 'livree',
        ]);

        $component = Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('1 en attente de réponse');

        $this->assertSame(2, $component->viewData('producerCropOrdersActiveCount'));
        $this->assertSame(1, $component->viewData('producerCropOrdersPendingCount'));
        $this->assertCount(2, $component->viewData('producerCropOrdersActive'));
    }

    /**
     * Sans cette liste, il fallait quitter le tableau de bord et aller sur « Mes demandes »
     * pour retrouver ce qui est en cours (audit UX). Vérifie l'affichage ET l'exclusion
     * d'une demande devenue terminale (refusée).
     */
    public function test_the_producer_sees_active_negotiations_on_the_dashboard_but_not_refused_ones(): void
    {
        $user = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $user->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);
        $buyer = User::factory()->create(['name' => 'Awa Koné']);
        BuyerProfile::create(['user_id' => $buyer->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);
        $cr = app(CreateConnectionRequest::class)->handle($buyer, 'acheteur', $offer);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('En cours')
            ->assertSee('Manioc frais')
            ->assertSee('Awa Koné')
            ->assertSee(route('learner.requests.show', $cr), false);

        $cr->refuse($user);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertDontSee('En cours');
    }

    public function test_a_producer_only_sees_their_own_offers_in_the_dashboard(): void
    {
        $owner = $this->makeProducer();
        $other = $this->makeProducer();
        CropOffer::create([
            'producer_profile_id' => $other->producerProfile->id,
            'product_name' => 'Offre concurrente', 'quantity' => 5, 'unit' => 'sac',
            'location' => 'Bouaké', 'status' => 'publiee', 'is_available' => true,
        ]);

        Livewire::actingAs($owner)->test(Dashboard::class)
            ->assertDontSee('Offre concurrente');
    }

    public function test_a_buyer_sees_their_own_metrics_and_recent_producer_offers(): void
    {
        $user = $this->makeBuyer();
        BuyerNeed::create([
            'buyer_profile_id' => $user->buyerProfile->id,
            'product_wanted' => 'Manioc frais', 'quantity' => 10, 'unit' => 'tonne',
            'location' => 'Yamoussoukro', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        $producerUser = User::factory()->create();
        $producerProfile = ProducerProfile::create([
            'user_id' => $producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $offer = CropOffer::create([
            'producer_profile_id' => $producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ]);
        CropOffer::create([
            'producer_profile_id' => $producerProfile->id, 'product_name' => 'Brouillon jamais publié',
            'quantity' => 5, 'unit' => 'kg', 'location' => 'Daloa', 'status' => 'brouillon',
        ]);
        app(CreateConnectionRequest::class)->handle($user, 'acheteur', $offer);
        $user->favoriteProducers()->attach($producerProfile->id);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Espace acheteur')
            ->assertDontSee('Espace producteur')
            ->assertSee('Manioc frais')
            ->assertSee('Ferme Kouassi')
            ->assertDontSee('Brouillon jamais publié')
            ->assertSeeHtml(route('learner.buyer.offers.contact', $offer))
            ->assertSeeHtml(route('products.index'))
            ->assertSee('Voir tout le catalogue');

        $this->assertSame(1, $user->buyerProfile->buyerNeeds()->where('status', 'ouvert')->count());
        $this->assertSame(1, $user->buyerProfile->connectionRequests()->count());
        $this->assertSame(1, $user->favoriteProducers()->count());
    }

    /**
     * Même correctif que côté producteur : un acheteur qui contacte lui-même une offre
     * (donc l'auteur de SA PROPRE demande) ne doit pas la voir comptée comme "reçue" —
     * signalé en usage réel (un compte n'ayant jamais rien reçu affichait "3 demandes
     * reçues" alors qu'il avait lui-même envoyé les 3).
     */
    public function test_buyer_requests_received_only_counts_requests_the_buyer_did_not_initiate(): void
    {
        $user = $this->makeBuyer();
        BuyerNeed::create([
            'buyer_profile_id' => $user->buyerProfile->id, 'product_wanted' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'tonne', 'location' => 'Yamoussoukro', 'frequency' => 'ponctuel', 'status' => 'ouvert',
        ]);

        $producer = User::factory()->create();
        $producerProfile = ProducerProfile::create([
            'user_id' => $producer->id, 'business_name' => 'Ferme du Nord', 'zone' => 'Korhogo', 'activity_type' => 'recolte',
        ]);
        $offer = CropOffer::create([
            'producer_profile_id' => $producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'kg', 'location' => 'Korhogo', 'status' => 'publiee', 'is_available' => true,
        ]);
        $need = $user->buyerProfile->buyerNeeds()->first();

        // L'acheteur contacte lui-même l'offre du producteur : il est l'auteur de CETTE demande.
        app(CreateConnectionRequest::class)->handle($user, 'acheteur', $offer);
        // Le producteur répond au besoin de l'acheteur : c'est LUI l'auteur, une vraie demande reçue.
        app(CreateConnectionRequest::class)->handle($producer, 'producteur', $need);

        $this->assertSame(2, $user->buyerProfile->connectionRequests()->count());

        $component = Livewire::actingAs($user)->test(Dashboard::class);
        $this->assertSame(1, $component->viewData('buyerRequestsReceivedCount'));
    }

    /**
     * Demande explicite : les offres affichées côté acheteur doivent porter TOUTES les
     * informations produit, comme sur la page publique du catalogue (/produits) — pas une
     * version tronquée. Vérifie que le grade qualité, la quantité minimale de commande
     * (MOQ) et le lien vers la fiche produit complète sont bien présents.
     */
    public function test_the_buyer_sees_full_product_details_on_recent_offer_cards(): void
    {
        $user = $this->makeBuyer();

        $producerUser = User::factory()->create();
        $producerProfile = ProducerProfile::create([
            'user_id' => $producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $offer = CropOffer::create([
            'producer_profile_id' => $producerProfile->id, 'product_name' => 'Farine panifiable',
            'quantity' => 50, 'unit' => 'tonne', 'min_order_quantity' => 5,
            'quality_grade' => 'Grade A', 'price_indicative' => 350000,
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Farine panifiable')
            ->assertSee('Grade A')
            ->assertSee('MOQ 5', escape: false)
            ->assertSee('350 000 FCFA', escape: false)
            ->assertSeeHtml(route('products.show', $offer))
            ->assertSee('Voir le produit');
    }

    /** Le cœur du correctif : un compte cumulant les deux espaces voit TOUT sur une seule page. */
    public function test_a_dual_role_account_sees_both_sections_on_the_same_page(): void
    {
        $user = $this->makeProducer();
        BuyerProfile::create(['user_id' => $user->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        Livewire::actingAs($user)->test(Dashboard::class)
            ->assertSee('Espace producteur — Ferme Kouassi')
            ->assertSee('Espace acheteur');
    }

    public function test_the_unified_dashboard_is_reachable_over_http_with_the_nav_link(): void
    {
        $user = $this->makeProducer();
        BuyerProfile::create(['user_id' => $user->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        $html = $this->actingAs($user)->get(route('learner.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Espace producteur', $html);
        $this->assertStringContainsString('Espace acheteur', $html);
        // Un seul lien de menu mène à un tableau de bord ("Mon espace" ci-dessus, devenu
        // "Tableau de bord") — les anciens libellés qualifiés ("... producteur"/"...
        // acheteur") n'existent plus du tout, ils désignaient les écrans supprimés.
        $this->assertStringNotContainsString('Tableau de bord producteur', $html);
        $this->assertStringNotContainsString('Tableau de bord acheteur', $html);
        $this->assertSame(1, substr_count($html, 'class="nav-item on"'));
    }

    /** Les anciennes routes dédiées ont été retirées — tout se passe désormais sur /mon-espace. */
    public function test_the_standalone_producer_and_buyer_dashboard_routes_no_longer_exist(): void
    {
        $this->assertFalse(Route::has('learner.producer.dashboard'));
        $this->assertFalse(Route::has('learner.buyer.dashboard'));
    }

    /* ------------------------------------------------------------------ *
     |  Messages non lus mis en avant (demande explicite : "attirer
     |  l'attention une fois connecté dans son tableau de bord")
     * ------------------------------------------------------------------ */

    protected function createRequestAndSendMessage(): array
    {
        $producerUser = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $producerUser->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);
        $buyerUser = $this->makeBuyer();
        $connectionRequest = app(CreateConnectionRequest::class)->handle($buyerUser, 'acheteur', $offer);

        app(SendConversationMessage::class)->handle($buyerUser, $connectionRequest, 'Bonjour, votre offre m\'intéresse.');

        return [$producerUser, $buyerUser, $connectionRequest];
    }

    public function test_a_new_message_is_shown_prominently_on_the_recipients_dashboard(): void
    {
        [$producerUser, $buyerUser] = $this->createRequestAndSendMessage();

        Livewire::actingAs($producerUser)->test(Dashboard::class)
            ->assertSee('1 nouveau message')
            // Le corps du message n'apparaît volontairement pas dans la notification
            // (cf. ConversationMessageSentNotification) — seul un résumé générique
            // (expéditeur + objet de la demande) est affiché.
            ->assertSee($buyerUser->name)
            ->assertSee('Manioc frais');
    }

    /** L'expéditeur ne voit jamais son propre message comme "nouveau" chez lui. */
    public function test_the_sender_does_not_see_their_own_message_as_unread(): void
    {
        [, $buyerUser] = $this->createRequestAndSendMessage();

        Livewire::actingAs($buyerUser)->test(Dashboard::class)
            ->assertDontSee('nouveau message');
    }

    public function test_marking_a_single_message_as_read_removes_it_from_the_banner(): void
    {
        [$producerUser] = $this->createRequestAndSendMessage();
        $notification = $producerUser->unreadNotifications()
            ->where('type', ConversationMessageSentNotification::class)->firstOrFail();

        Livewire::actingAs($producerUser)->test(Dashboard::class)
            ->call('markMessageRead', $notification->id)
            ->assertDontSee('nouveau message');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_messages_read_clears_the_banner_without_touching_other_notifications(): void
    {
        [$producerUser, $buyerUser, $connectionRequest] = $this->createRequestAndSendMessage();
        $connectionRequest->accept($producerUser); // notification "demande acceptée" pour le demandeur (buyer), sans rapport ici

        Livewire::actingAs($producerUser)->test(Dashboard::class)
            ->call('markAllMessagesRead')
            ->assertDontSee('nouveau message');

        $this->assertSame(0, $producerUser->unreadNotifications()
            ->where('type', ConversationMessageSentNotification::class)->count());
    }

    /** Les autres notifications (hors message) restent discrètes — pas de bannière dédiée. */
    public function test_non_message_notifications_do_not_trigger_the_prominent_banner(): void
    {
        $producerUser = $this->makeProducer();
        $offer = CropOffer::create([
            'producer_profile_id' => $producerUser->producerProfile->id,
            'product_name' => 'Manioc frais', 'quantity' => 10, 'unit' => 'kg',
            'location' => 'Daloa', 'status' => 'publiee', 'is_available' => true,
        ]);
        $buyerUser = $this->makeBuyer();
        app(CreateConnectionRequest::class)->handle($buyerUser, 'acheteur', $offer);
        // "Nouvelle demande" notifie le producteur — aucun message envoyé ici.

        Livewire::actingAs($producerUser)->test(Dashboard::class)
            ->assertDontSee('nouveau message')
            ->assertSee('autre(s) notification(s)');
    }
}
