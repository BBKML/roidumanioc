<?php

namespace Tests\Feature\Connect;

use App\Actions\CreateConnectionRequest;
use App\Livewire\Collaboration\Show as CollaborationShow;
use App\Livewire\Connect\Show as ConnectShow;
use App\Models\BuyerProfile;
use App\Models\Collaboration;
use App\Models\ConnectionRequest;
use App\Models\Conversation;
use App\Models\CropOffer;
use App\Models\ProducerProfile;
use App\Models\User;
use App\Notifications\CollaborationReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    protected User $producerUser;

    protected User $buyerUser;

    protected ConnectionRequest $connectionRequest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->producerUser = User::factory()->create();
        $producerProfile = ProducerProfile::create([
            'user_id' => $this->producerUser->id, 'business_name' => 'Ferme Kouassi',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);
        $offer = CropOffer::create([
            'producer_profile_id' => $producerProfile->id, 'product_name' => 'Manioc frais',
            'quantity' => 10, 'unit' => 'kg', 'location' => 'Daloa',
            'status' => 'publiee', 'is_available' => true,
        ]);

        $this->buyerUser = User::factory()->create();
        BuyerProfile::create(['user_id' => $this->buyerUser->id, 'buyer_type' => 'transformateur', 'zone' => 'Abidjan']);

        $this->connectionRequest = app(CreateConnectionRequest::class)->handle($this->buyerUser, 'acheteur', $offer);
        $this->connectionRequest->accept($this->producerUser);
        $this->connectionRequest->moveToNegotiation($this->buyerUser);
        $this->connectionRequest->propose($this->producerUser);
    }

    /** Confirme la demande via le vrai composant Livewire — exerce le chemin d'intégration réel. */
    protected function confirmAndGetCollaboration(): Collaboration
    {
        Livewire::actingAs($this->producerUser)->test(ConnectShow::class, ['connectionRequest' => $this->connectionRequest])
            ->call('confirmCollaboration')
            ->assertHasNoErrors();

        return Collaboration::where('connection_request_id', $this->connectionRequest->id)->firstOrFail();
    }

    /* ------------------------------------------------------------------ *
     |  Création
     * ------------------------------------------------------------------ */

    public function test_confirming_the_connection_request_creates_the_agreement(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();

        $this->assertSame('Manioc frais', $collaboration->agreed_product);
        $this->assertSame('kg', $collaboration->agreed_unit);
        $this->assertSame('en_cours', $collaboration->status->value);
        $this->assertNotNull($collaboration->started_at);
    }

    /**
     * Bug remonté en usage réel : la collaboration reprenait toujours la quantité de la
     * demande d'origine et n'avait jamais de prix, même quand la négociation avait abouti
     * à des termes différents dans le fil. `createCollaborationAgreement()` doit reprendre
     * les termes de la DERNIÈRE proposition structurée, pas l'offre d'origine.
     */
    public function test_the_collaboration_reflects_the_negotiated_proposal_not_the_original_offer(): void
    {
        $conversation = Conversation::firstOrCreate(['connection_request_id' => $this->connectionRequest->id]);
        $conversation->messages()->create([
            'sender_id' => $this->producerUser->id, 'type' => 'proposition', 'body' => '',
            'proposal_terms' => ['quantity' => 8, 'unit' => 'sac', 'price_total' => 150000],
        ]);

        // Le producteur a envoyé cette proposition — c'est donc l'acheteur qui la confirme
        // (on ne peut pas accepter sa propre proposition, cf. canConfirmCollaborationBy()).
        Livewire::actingAs($this->buyerUser)->test(ConnectShow::class, ['connectionRequest' => $this->connectionRequest])
            ->call('confirmCollaboration')
            ->assertHasNoErrors();

        $collaboration = Collaboration::where('connection_request_id', $this->connectionRequest->id)->firstOrFail();

        $this->assertSame('Manioc frais', $collaboration->agreed_product);
        $this->assertSame(8.0, (float) $collaboration->agreed_quantity);
        $this->assertSame('sac', $collaboration->agreed_unit);
        $this->assertSame(150000, $collaboration->agreed_price_total);
    }

    public function test_confirming_twice_never_duplicates_the_collaboration(): void
    {
        $this->confirmAndGetCollaboration();

        Livewire::actingAs($this->producerUser)->test(ConnectShow::class, ['connectionRequest' => $this->connectionRequest])
            ->call('confirmCollaboration');

        $this->assertSame(1, Collaboration::count());
    }

    /* ------------------------------------------------------------------ *
     |  Accord conclu → marchandise reçue (parcours en 4 étapes)
     * ------------------------------------------------------------------ */

    public function test_the_buyer_marks_the_goods_received_and_the_agreement_is_done(): void
    {
        Notification::fake();
        $collaboration = $this->confirmAndGetCollaboration();

        $this->assertTrue($collaboration->markReceived($this->buyerUser));

        $fresh = $collaboration->fresh();
        $this->assertSame('terminee', $fresh->status->value);
        $this->assertNotNull($fresh->completed_at);
        Notification::assertSentTo($this->producerUser, CollaborationReceivedNotification::class);
        Notification::assertNotSentTo($this->buyerUser, CollaborationReceivedNotification::class);
    }

    public function test_only_the_buyer_can_mark_the_goods_received(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $admin = User::factory()->admin()->create();

        $this->assertFalse($collaboration->markReceived($this->producerUser));
        $this->assertFalse($collaboration->markReceived(User::factory()->create()));
        $this->assertFalse($collaboration->markReceived($admin));
        $this->assertSame('en_cours', $collaboration->fresh()->status->value);
    }

    public function test_marking_the_goods_received_twice_is_a_no_op(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $collaboration->markReceived($this->buyerUser);

        $this->assertFalse($collaboration->fresh()->markReceived($this->buyerUser));
    }

    public function test_a_cancelled_agreement_cannot_be_marked_received(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $collaboration->cancel($this->producerUser);

        $this->assertFalse($collaboration->fresh()->markReceived($this->buyerUser));
        $this->assertSame('annulee', $collaboration->fresh()->status->value);
    }

    /**
     * Régression (bug signalé en usage réel, même défaut que CropOrder\Show) : une fois
     * `terminee` atteint, la dernière étape du stepper doit s'afficher comme ACQUISE
     * (coche verte), jamais comme "étape actuelle" (cercle vide).
     */
    public function test_the_last_stepper_step_shows_as_done_once_terminee(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $collaboration->markReceived($this->buyerUser);

        Livewire::actingAs($this->buyerUser)->test(CollaborationShow::class, ['collaboration' => $collaboration->fresh()])
            ->assertDontSee('Étape actuelle');
    }

    /* ------------------------------------------------------------------ *
     |  WhatsApp après l'accord
     * ------------------------------------------------------------------ */

    public function test_each_party_gets_a_whatsapp_link_to_the_other_once_agreed(): void
    {
        $this->producerUser->update(['phone' => '0700000055']);
        $this->buyerUser->update(['phone' => '0500000044']);
        $collaboration = $this->confirmAndGetCollaboration();

        // Numéro ivoirien à 10 chiffres : le 0 initial fait partie du numéro (+225 07…).
        $this->assertStringStartsWith('https://wa.me/2250700000055?text=', $collaboration->whatsappLinkFor($this->buyerUser));
        $this->assertStringStartsWith('https://wa.me/2250500000044?text=', $collaboration->whatsappLinkFor($this->producerUser));
        $this->assertNull($collaboration->whatsappLinkFor(User::factory()->create()));
        $this->assertNull($collaboration->whatsappLinkFor(User::factory()->admin()->create()));
    }

    public function test_there_is_no_whatsapp_link_without_a_phone_or_once_cancelled(): void
    {
        $this->producerUser->update(['phone' => null]);
        $this->buyerUser->update(['phone' => '0500000044']);
        $collaboration = $this->confirmAndGetCollaboration();

        $this->assertNull($collaboration->whatsappLinkFor($this->buyerUser));

        $collaboration->cancel($this->buyerUser);
        $this->assertNull($collaboration->fresh()->whatsappLinkFor($this->producerUser));
    }

    /* ------------------------------------------------------------------ *
     |  cancel()
     * ------------------------------------------------------------------ */

    public function test_either_party_can_cancel_while_en_cours(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();

        $this->assertTrue($collaboration->cancel($this->buyerUser));
        $this->assertSame('annulee', $collaboration->fresh()->status->value);
    }

    public function test_an_agreement_cannot_be_cancelled_once_the_goods_are_received(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $collaboration->markReceived($this->buyerUser);

        $this->assertFalse($collaboration->fresh()->cancel($this->buyerUser));
        $this->assertSame('terminee', $collaboration->fresh()->status->value);
    }

    public function test_a_third_party_cannot_cancel_a_collaboration(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $intruder = User::factory()->create();

        $this->assertFalse($collaboration->cancel($intruder));
        $this->assertSame('en_cours', $collaboration->fresh()->status->value);
    }

    /* ------------------------------------------------------------------ *
     |  markDisputed() — admin uniquement
     * ------------------------------------------------------------------ */

    public function test_admin_can_mark_a_collaboration_as_disputed(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($collaboration->markDisputed($admin, 'Plainte reçue par téléphone.'));
        $this->assertSame('litige', $collaboration->fresh()->status->value);
    }

    public function test_a_party_cannot_mark_their_own_collaboration_as_disputed(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();

        $this->assertFalse($collaboration->markDisputed($this->producerUser, 'Motif quelconque.'));
        $this->assertSame('en_cours', $collaboration->fresh()->status->value);
    }

    public function test_marking_an_already_disputed_collaboration_is_a_no_op(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $admin = User::factory()->admin()->create();
        $collaboration->markDisputed($admin, 'Premier signalement.');

        $this->assertFalse($collaboration->markDisputed($admin, 'Second signalement.'));
        $this->assertSame('litige', $collaboration->fresh()->status->value);
    }

    public function test_a_terminated_collaboration_cannot_be_marked_as_disputed(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $collaboration->cancel($this->buyerUser);
        $admin = User::factory()->admin()->create();

        $this->assertFalse($collaboration->markDisputed($admin, 'Trop tard.'));
        $this->assertSame('annulee', $collaboration->fresh()->status->value);
    }

    /* ------------------------------------------------------------------ *
     |  Le contournement admin (Gate::before) est exclu sur les actions pair-à-pair
     * ------------------------------------------------------------------ */

    public function test_admin_can_view_but_never_mark_received_or_cancel_on_behalf_of_a_party(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(CollaborationShow::class, ['collaboration' => $collaboration])
            ->assertOk()
            ->assertViewHas('canMarkReceived', false)
            ->assertViewHas('canCancel', false)
            ->call('markReceived')
            ->assertForbidden();

        $this->assertSame('en_cours', $collaboration->fresh()->status->value);
    }

    /* ------------------------------------------------------------------ *
     |  Accès à l'écran
     * ------------------------------------------------------------------ */

    public function test_both_parties_can_view_the_collaboration_screen(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();

        Livewire::actingAs($this->producerUser)->test(CollaborationShow::class, ['collaboration' => $collaboration])->assertOk();
        Livewire::actingAs($this->buyerUser)->test(CollaborationShow::class, ['collaboration' => $collaboration])->assertOk();
    }

    public function test_a_third_party_cannot_view_the_collaboration_screen(): void
    {
        $collaboration = $this->confirmAndGetCollaboration();
        $intruder = User::factory()->create();

        Livewire::actingAs($intruder)->test(CollaborationShow::class, ['collaboration' => $collaboration])->assertForbidden();
    }

    /**
     * Avant l'accord, aucune coordonnée (§8.2). Après l'accord, seul le numéro de l'AUTRE
     * partie apparaît, et seulement dans le lien WhatsApp — jamais un e-mail.
     */
    public function test_only_the_other_partys_whatsapp_number_is_shown_after_the_agreement(): void
    {
        $this->producerUser->update(['phone' => '0700000055', 'email' => 'secret-producer@example.com']);
        $this->buyerUser->update(['phone' => '0500000044', 'email' => 'secret-buyer@example.com']);
        $collaboration = $this->confirmAndGetCollaboration();

        Livewire::actingAs($this->buyerUser)->test(CollaborationShow::class, ['collaboration' => $collaboration])
            ->assertSee('wa.me/2250700000055', false)
            ->assertDontSee('secret-producer@example.com')
            ->assertDontSee('0500000044')
            ->assertDontSee('secret-buyer@example.com');
    }
}
