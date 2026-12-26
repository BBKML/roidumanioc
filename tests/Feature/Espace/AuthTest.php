<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Auth\Login;
use App\Filament\Espace\Auth\Register;
use App\Filament\Espace\Pages\Dashboard;
use App\Filament\Espace\Pages\ProducerProfileSettings;
use App\Mail\NewMemberMail;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/** Connexion / inscription « Mon espace » : e-mail OU téléphone, comptes suspendus. */
class AuthTest extends EspaceTestCase
{
    public function test_the_historical_urls_lead_to_the_new_screens(): void
    {
        $panel = Filament::getPanel('espace');

        $this->get('/login')->assertRedirect($panel->getLoginUrl());
        $this->get('/register')->assertRedirect($panel->getRegistrationUrl());
        $this->get('/forgot-password')->assertRedirect($panel->getRequestPasswordResetUrl());

        $this->get($panel->getLoginUrl())->assertOk()->assertSee('E-mail ou téléphone');
        $this->get($panel->getRegistrationUrl())->assertOk();
    }

    public function test_a_member_signs_in_with_a_phone_number_in_any_format(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['login' => '+225 07 01 02 03 04', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(Dashboard::getUrl());

        $this->assertAuthenticatedAs($this->learner);
    }

    public function test_a_member_signs_in_with_an_email_whatever_the_case(): void
    {
        $this->learner->forceFill(['email' => 'awa@example.ci'])->save();

        Livewire::test(Login::class)
            ->fillForm(['login' => 'AWA@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($this->learner);
    }

    public function test_an_admin_lands_on_the_back_office(): void
    {
        $this->admin->forceFill(['email' => 'admin@example.ci'])->save();

        Livewire::test(Login::class)
            ->fillForm(['login' => 'admin@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(Filament::getPanel('admin')->getUrl());
    }

    public function test_an_unknown_phone_or_a_wrong_password_is_refused(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['login' => '0701020304', 'password' => 'mauvais'])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        // Une saisie qui ne se normalise pas ne doit jamais retomber sur « téléphone vide ».
        User::factory()->create(['phone' => null, 'email' => 'sansnumero@example.ci']);
        Livewire::test(Login::class)
            ->fillForm(['login' => 'abc', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    public function test_a_suspended_account_cannot_sign_in(): void
    {
        $this->learner->forceFill(['status' => 'suspendu'])->save();

        Livewire::test(Login::class)
            ->fillForm(['login' => '0701020304', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    public function test_registration_with_a_phone_only_creates_an_active_learner(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Yao Kouamé',
                'phone' => '+225 05 44 33 22 11',
                'email' => '',
                'city' => 'Bouaké',
                'password' => 'Manioc2026',
                'passwordConfirmation' => 'Manioc2026',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::where('name', 'Yao Kouamé')->firstOrFail();
        $this->assertSame('0544332211', $user->phone);
        $this->assertNull($user->email);
        $this->assertSame('apprenant', $user->role->value);
        $this->assertSame('actif', $user->status->value);
        $this->assertAuthenticatedAs($user);
        Mail::assertSent(NewMemberMail::class, fn (NewMemberMail $mail) => str_contains($mail->render(), 'Apprenant'));
    }

    public function test_registration_refuses_a_phone_already_used_in_another_format(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Doublon',
                'phone' => '00225 07 01 02 03 04',
                'password' => 'Manioc2026',
                'passwordConfirmation' => 'Manioc2026',
            ])
            ->call('register')
            ->assertHasFormErrors(['phone']);
    }

    public function test_a_future_producer_continues_to_the_activation_page(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Future Productrice',
                'phone' => '0566778899',
                'account_type' => ['producteur'],
                'password' => 'Manioc2026',
                'passwordConfirmation' => 'Manioc2026',
            ])
            ->call('register')
            ->assertRedirect(ProducerProfileSettings::getUrl());
    }
}
