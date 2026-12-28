<?php

namespace Tests\Feature\Filament;

use App\Actions\DeclarePayment;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentRejectedMail;
use App\Models\Formation;
use App\Models\Payment;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $learner;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();

        $this->admin = User::factory()->admin()->create();
        $this->learner = User::factory()->create();
        $this->formation = Formation::create([
            'title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee',
        ]);
    }

    private function declare(?User $user = null): Payment
    {
        return app(DeclarePayment::class)->handle(
            user: $user ?? $this->learner,
            payable: $this->formation,
            method: 'wave',
            declaredAmount: 15000,
            transactionId: 'TX-'.uniqid(),
            proof: UploadedFile::fake()->image('recu.jpg'),
        );
    }

    public function test_only_active_admins_reach_the_payments_screen(): void
    {
        $this->get(PaymentResource::getUrl())->assertRedirect(route('login'));
        $this->actingAs($this->learner)->get(PaymentResource::getUrl())->assertForbidden();
        // Un admin suspendu est déconnecté et renvoyé vers la connexion (même règle que le reste du site).
        $this->actingAs(User::factory()->admin()->suspended()->create())->get(PaymentResource::getUrl())
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($this->admin)->get(PaymentResource::getUrl())->assertOk()->assertSee('Paiements à vérifier');
    }

    public function test_list_and_detail_show_the_payment_and_its_proof(): void
    {
        $payment = $this->declare();

        $this->actingAs($this->admin);
        Livewire::test(ListPayments::class)
            ->assertCanSeeTableRecords([$payment])
            ->assertSee($payment->reference);

        $this->get(PaymentResource::getUrl('view', ['record' => $payment]))
            ->assertOk()
            ->assertSee($payment->reference)
            ->assertSee(route('payments.proof', $payment), false);
    }

    public function test_confirming_requires_the_reception_checkbox(): void
    {
        $payment = $this->declare();
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('confirm')->table($payment), data: ['received' => false])
            ->assertHasFormErrors(['received']);

        $this->assertSame(PaymentStatus::AVerifier, $payment->fresh()->status);
    }

    public function test_confirming_unlocks_the_enrollment_and_mails_the_learner(): void
    {
        $payment = $this->declare();
        $this->actingAs($this->admin);

        Livewire::test(ViewPayment::class, ['record' => $payment->getRouteKey()])
            ->callAction('confirm', data: ['received' => true])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Confirme, $payment->status);
        $this->assertSame($this->admin->id, $payment->confirmed_by);
        $this->assertSame(EnrollmentStatus::Validee, $payment->enrollment->status);
        Mail::assertSent(PaymentConfirmedMail::class, fn ($m) => $m->hasTo($this->learner->email));
    }

    public function test_rejecting_requires_a_reason_and_mails_the_learner(): void
    {
        $payment = $this->declare();
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('reject')->table($payment), data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('reject')->table($payment), data: ['reason' => 'Aucun versement retrouvé.'])
            ->assertHasNoFormErrors();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Refuse, $payment->status);
        $this->assertSame('Aucun versement retrouvé.', $payment->rejection_reason);
        Mail::assertSent(PaymentRejectedMail::class);
    }

    public function test_an_admin_can_never_confirm_their_own_payment(): void
    {
        $payment = $this->declare($this->admin);
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('confirm')->table($payment), data: ['received' => true]);

        $this->assertSame(PaymentStatus::AVerifier, $payment->fresh()->status);
        Mail::assertNotSent(PaymentConfirmedMail::class);
    }

    public function test_actions_are_hidden_once_a_payment_is_decided(): void
    {
        $payment = $this->declare();
        $payment->confirm($this->admin);
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class, ['activeTab' => 'tous'])
            ->assertActionHidden(TestAction::make('confirm')->table($payment))
            ->assertActionHidden(TestAction::make('reject')->table($payment));
    }

    public function test_tabs_filter_by_status(): void
    {
        $pending = $this->declare();
        $done = $this->declare(User::factory()->create());
        $done->confirm($this->admin);
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$done])
            ->set('activeTab', 'confirme')
            ->assertCanSeeTableRecords([$done])
            ->assertCanNotSeeTableRecords([$pending]);
    }
}
