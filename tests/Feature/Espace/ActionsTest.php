<?php

namespace Tests\Feature\Espace;

use App\Enums\CollaborationStatus;
use App\Enums\ConnectionRequestStatus;
use App\Enums\CropOrderStatus;
use App\Filament\Espace\Livewire\Conversation;
use App\Filament\Espace\Pages\Account;
use App\Filament\Espace\Pages\CollaborationDetail;
use App\Filament\Espace\Pages\ConnectionRequestDetail;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Espace\Pages\CropOrderDetail;
use App\Filament\Espace\Pages\FormationCheckout;
use App\Filament\Espace\Pages\ListingCheckout;
use App\Filament\Espace\Pages\ShopCheckout;
use App\Mail\ListingOrderMail;
use App\Mail\NewPaymentToVerifyMail;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** Les gestes de « Mon espace » passent bien par les règles métier existantes. */
class ActionsTest extends EspaceTestCase
{
    /* ---------------- Paiements & commandes ---------------- */

    public function test_a_learner_declares_a_formation_payment_with_a_proof(): void
    {
        Storage::fake('local');
        $formation = $this->premiumFormation();

        Livewire::actingAs($this->learner)->test(FormationCheckout::class, ['formation' => $formation])
            ->fillForm([
                'method' => 'orange_money',
                'declared_amount' => 15000,
                'transaction_id' => 'OM-123',
                'proof' => UploadedFile::fake()->image('recu.jpg'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $payment = Payment::firstOrFail();
        $this->assertSame($this->learner->id, $payment->user_id);
        $this->assertSame(15000, (int) $payment->amount);            // calculé serveur
        $this->assertSame('paiement', $formation->enrollments()->first()->status->value);
        Storage::disk('local')->assertExists($payment->proof_path);
        Mail::assertSent(NewPaymentToVerifyMail::class);
    }

    public function test_a_formation_payment_requires_a_proof(): void
    {
        Livewire::actingAs($this->learner)->test(FormationCheckout::class, ['formation' => $this->premiumFormation()])
            ->fillForm(['method' => 'wave', 'declared_amount' => 15000])
            ->call('save')
            ->assertHasFormErrors(['proof' => 'required']);

        $this->assertSame(0, Payment::count());
    }

    public function test_a_free_formation_has_no_checkout(): void
    {
        $formation = $this->freeFormation();

        // Pas de paiement pour une formation gratuite : on va directement au cours.
        $this->actingAs($this->learner)->get(FormationCheckout::getUrl(['formation' => $formation]))
            ->assertRedirect(CoursePlayer::getUrl(['formation' => $formation]));
    }

    public function test_a_shop_order_paid_on_delivery_reserves_the_stock(): void
    {
        $product = $this->shopProduct(['stock' => 5]);

        Livewire::actingAs($this->learner)->test(ShopCheckout::class, ['product' => $product])
            ->fillForm([
                'quantity' => 2,
                'mode' => 'on_delivery',
                'contact_phone' => '0701020304',
                'delivery_city' => 'Daloa',
                'delivery_address' => 'Quartier Lobia',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $order = $this->learner->orders()->firstOrFail();
        $this->assertSame('on_delivery', $order->payment_mode->value);
        $this->assertSame('validee', $order->status->value);
        $this->assertSame(24000, (int) $order->amount);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cash_on_delivery_is_refused_after_two_failed_deliveries(): void
    {
        $this->learner->forceFill(['delivery_strikes' => 2])->save();
        $product = $this->shopProduct();

        Livewire::actingAs($this->learner)->test(ShopCheckout::class, ['product' => $product])
            ->assertSet('codBlockedReason', fn ($reason) => str_contains((string) $reason, 'livraisons non abouties'))
            ->fillForm([
                'quantity' => 1,
                'mode' => 'on_delivery',
                'contact_phone' => '07',
                'delivery_city' => 'Y',
                'delivery_address' => 'X',
            ])
            ->call('save')
            ->assertHasFormErrors(['mode']);

        $this->assertSame(0, $this->learner->orders()->count());
    }

    public function test_a_listing_request_is_traced_without_payment_and_only_once(): void
    {
        $listing = $this->listing();

        $make = fn () => Livewire::actingAs($this->learner)->test(ListingCheckout::class, ['listing' => $listing])
            ->fillForm(['quantity' => '500 kg', 'contact_phone' => '0701020304', 'delivery_city' => 'Yamoussoukro', 'delivery_address' => 'Rue X'])
            ->call('save');

        $make()->assertHasNoFormErrors();
        $make()->assertNotified('Vous avez déjà une demande en cours pour cette annonce.');

        $this->assertSame(1, $this->learner->orders()->count());
        $this->assertSame(0, (int) $this->learner->orders()->first()->amount);
        Mail::assertSent(ListingOrderMail::class);
    }

    /* ---------------- Formations ---------------- */

    public function test_a_learner_completes_lessons_and_progress_follows(): void
    {
        $formation = $this->freeFormation();
        $first = $formation->lessons()->orderBy('position')->first();

        $component = Livewire::actingAs($this->learner)->test(CoursePlayer::class, ['formation' => $formation])
            ->assertSet('currentLessonId', $first->id)
            ->call('toggleComplete')
            ->call('go', 'next');

        $this->assertNotSame($first->id, $component->get('currentLessonId'));
        $this->assertSame(50, $formation->progressFor($this->learner)['pct']);
        $this->assertTrue($formation->enrollments()->where('user_id', $this->learner->id)->exists());
    }

    /* ---------------- Mise en relation ---------------- */

    public function test_parties_chat_and_the_receiver_accepts_from_the_header(): void
    {
        $request = $this->connectionRequest();

        Livewire::actingAs($this->producerUser)->test(Conversation::class, ['connectionRequest' => $request])
            ->set('body', 'Bonjour, oui c\'est disponible.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Bonjour, oui c&#039;est disponible.', false);

        Livewire::actingAs($this->producerUser)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request])
            ->callAction('accept');

        $this->assertSame(ConnectionRequestStatus::Negociation, $request->fresh()->status);
    }

    public function test_a_structured_proposal_is_sent_then_accepted_in_the_chat(): void
    {
        $request = $this->connectionRequest();
        $request->accept($this->producerUser);
        $request->moveToNegotiation($this->producerUser);

        Livewire::actingAs($this->producerUser)->test(Conversation::class, ['connectionRequest' => $request])
            ->callAction('propose', ['quantity' => 20, 'unit' => 'kg', 'price_total' => 3000, 'note' => 'Livraison incluse'])
            ->assertHasNoErrors();

        $this->assertSame(ConnectionRequestStatus::Proposition, $request->fresh()->status);

        Livewire::actingAs($this->buyerUser)->test(Conversation::class, ['connectionRequest' => $request->fresh()])
            ->assertActionVisible('acceptProposal')
            ->callAction('acceptProposal');

        $collaboration = Collaboration::where('connection_request_id', $request->id)->firstOrFail();
        $this->assertSame(3000, (int) $collaboration->agreed_price_total);
    }

    public function test_the_admin_never_writes_or_acts_for_a_party(): void
    {
        $request = $this->connectionRequest();

        Livewire::actingAs($this->admin)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request])
            ->assertActionHidden('accept')
            ->assertActionHidden('refuse');

        Livewire::actingAs($this->admin)->test(Conversation::class, ['connectionRequest' => $request])
            ->assertDontSee('Écrire un message…')
            ->assertSee('Bonjour, intéressé par 20 kg.');
    }

    /* ---------------- Commande producteur ---------------- */

    public function test_a_crop_order_goes_from_request_to_delivery(): void
    {
        $order = $this->cropOrder();

        Livewire::actingAs($this->producerUser)->test(CropOrderDetail::class, ['cropOrder' => $order])
            ->assertActionHidden('acceptPriceProposal')
            ->callAction('accept')
            ->callAction('submitPriceProposal', ['product_price_total' => 3000, 'delivery_fee' => 500])
            ->assertHasNoErrors();

        $this->assertSame(CropOrderStatus::PropositionEnvoyee, $order->fresh()->status);

        Livewire::actingAs($this->buyerUser)->test(CropOrderDetail::class, ['cropOrder' => $order->fresh()])
            ->callAction('acceptPriceProposal')
            ->callAction('declarePayment', ['amount' => 3500, 'method' => 'Mobile Money'])
            ->callAction('markDelivered');

        $order->refresh();
        $this->assertSame(CropOrderStatus::Livree, $order->status);
        $this->assertSame(3500, (int) $order->total_amount);

        Livewire::actingAs($this->producerUser)->test(CropOrderDetail::class, ['cropOrder' => $order])
            ->callAction('confirmPayment');

        $this->assertSame(3500, $order->fresh()->amountPaid());
    }

    public function test_only_the_admin_can_flag_a_crop_order_dispute(): void
    {
        $order = $this->cropOrder();

        Livewire::actingAs($this->buyerUser)->test(CropOrderDetail::class, ['cropOrder' => $order])
            ->assertActionHidden('markDisputed');

        Livewire::actingAs($this->admin)->test(CropOrderDetail::class, ['cropOrder' => $order])
            ->assertActionHidden('cancel')
            ->callAction('markDisputed', ['reason' => 'Signalement de l\'acheteur'])
            ->assertHasNoErrors();

        $this->assertSame(CropOrderStatus::Litige, $order->fresh()->status);
    }

    /* ---------------- Collaboration ---------------- */

    public function test_the_buyer_confirms_receipt_on_the_deal_page(): void
    {
        $request = $this->connectionRequest();
        $request->accept($this->producerUser);
        $request->moveToNegotiation($this->buyerUser);
        $request->propose($this->producerUser);
        $request->confirmCollaboration($this->buyerUser);
        $collaboration = Collaboration::where('connection_request_id', $request->id)->firstOrFail();

        Livewire::actingAs($this->producerUser)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request->fresh()])
            ->assertActionHidden('markReceived')
            ->assertActionVisible('cancelAgreement');

        Livewire::actingAs($this->admin)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request->fresh()])
            ->assertActionHidden('markReceived')
            ->assertActionHidden('cancelAgreement')
            ->assertActionVisible('markDisputed');

        Livewire::actingAs($this->buyerUser)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request->fresh()])
            ->assertSee('sur WhatsApp')
            ->callAction('markReceived')
            ->assertHasNoErrors();

        $this->assertSame(CollaborationStatus::Terminee, $collaboration->fresh()->status);

        Livewire::actingAs($this->admin)->test(ConnectionRequestDetail::class, ['connectionRequest' => $request->fresh()])
            ->assertActionHidden('markDisputed');
    }

    public function test_the_old_collaboration_address_opens_the_deal_page(): void
    {
        $request = $this->connectionRequest();
        $request->accept($this->producerUser);
        $request->moveToNegotiation($this->buyerUser);
        $request->propose($this->producerUser);
        $request->confirmCollaboration($this->buyerUser);
        $collaboration = Collaboration::where('connection_request_id', $request->id)->firstOrFail();

        $this->actingAs($this->buyerUser)
            ->get(CollaborationDetail::getUrl(['collaboration' => $collaboration]))
            ->assertRedirect(ConnectionRequestDetail::getUrl(['connectionRequest' => $request]));
    }

    /* ---------------- Compte ---------------- */

    public function test_the_profile_keeps_the_phone_normalized_and_unique(): void
    {
        Livewire::actingAs($this->learner)->test(Account::class)
            ->fillForm(['name' => 'Awa Koné', 'phone' => '+225 07 99 88 77 66', 'email' => ''], 'profileForm')
            ->call('saveProfile')
            ->assertHasNoFormErrors(form: 'profileForm');

        $this->assertSame('0799887766', $this->learner->fresh()->phone);

        $taken = $this->producerUser->phone;
        Livewire::actingAs($this->learner)->test(Account::class)
            ->fillForm(['phone' => $taken], 'profileForm')
            ->call('saveProfile')
            ->assertHasFormErrors(['phone'], 'profileForm');
    }

    public function test_the_profile_needs_an_email_or_a_phone(): void
    {
        Livewire::actingAs($this->learner)->test(Account::class)
            ->fillForm(['phone' => '', 'email' => ''], 'profileForm')
            ->call('saveProfile')
            ->assertHasFormErrors(['phone', 'email'], 'profileForm');
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        Livewire::actingAs($this->learner)->test(Account::class)
            ->fillForm(['current_password' => 'mauvais', 'password' => 'Nouveau2026', 'password_confirmation' => 'Nouveau2026'], 'passwordForm')
            ->call('savePassword')
            ->assertHasFormErrors(['current_password'], 'passwordForm');

        Livewire::actingAs($this->learner)->test(Account::class)
            ->fillForm(['current_password' => 'password', 'password' => 'Nouveau2026', 'password_confirmation' => 'Nouveau2026'], 'passwordForm')
            ->call('savePassword')
            ->assertHasNoFormErrors(form: 'passwordForm');

        $this->assertTrue(Hash::check('Nouveau2026', $this->learner->fresh()->password));
    }

    public function test_a_member_deletes_their_account_with_their_password(): void
    {
        Livewire::actingAs($this->learner)->test(Account::class)
            ->callAction('deleteAccount', ['password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertNull(User::find($this->learner->id));
        $this->assertGuest();
    }
}
