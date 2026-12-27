<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Auth\Login;
use App\Filament\Espace\Pages\Account;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Livewire\Livewire;

/**
 * Connexion en deux étapes (application d'authentification), proposée aux administrateurs
 * dans « Mon compte » : le code est demandé après le mot de passe, et aucun autre chemin de
 * connexion (ancien formulaire, Google) ne permet de s'en passer.
 */
class TwoFactorLoginTest extends EspaceTestCase
{
    private const SECRET = 'JBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin->forceFill(['email' => 'admin@example.ci'])->save();
        $this->admin->saveAppAuthenticationSecret(self::SECRET);
        $this->admin->saveAppAuthenticationRecoveryCodes([]);
    }

    private function provider(): AppAuthentication
    {
        return Filament::getPanel('espace')->getMultiFactorAuthenticationProviders()['app'];
    }

    public function test_the_password_alone_no_longer_opens_a_protected_account(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['login' => 'admin@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNoRedirect()
            ->assertSee('Code');

        $this->assertGuest();
    }

    public function test_the_right_code_completes_the_login(): void
    {
        $code = $this->provider()->getCurrentCode($this->admin->fresh());

        Livewire::test(Login::class)
            ->fillForm(['login' => 'admin@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', $code)
            ->call('authenticate')
            ->assertRedirect(Filament::getPanel('admin')->getUrl());

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $code = $this->provider()->getCurrentCode($this->admin->fresh());
        $wrong = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

        Livewire::test(Login::class)
            ->fillForm(['login' => 'admin@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', $wrong)
            ->call('authenticate')
            ->assertHasErrors()
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_an_account_without_a_code_still_signs_in_with_its_password(): void
    {
        $this->learner->forceFill(['email' => 'awa@example.ci'])->save();

        Livewire::test(Login::class)
            ->fillForm(['login' => 'awa@example.ci', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticatedAs($this->learner);
    }

    public function test_the_former_login_form_cannot_skip_the_code(): void
    {
        $this->post('/login', ['login' => 'admin@example.ci', 'password' => 'password'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_the_secret_is_stored_encrypted_and_never_exposed(): void
    {
        $raw = \DB::table('users')->where('id', $this->admin->id)->value('app_authentication_secret');

        $this->assertNotSame(self::SECRET, $raw);
        $this->assertSame(self::SECRET, $this->admin->fresh()->getAppAuthenticationSecret());
        $this->assertArrayNotHasKey('app_authentication_secret', $this->admin->fresh()->toArray());
    }

    public function test_only_admins_are_offered_the_option_in_my_account(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin)->get(Account::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSee('Connexion en deux étapes');

        Filament::setCurrentPanel(Filament::getPanel('espace'));
        $this->actingAs($this->learner)->get(Account::getUrl())
            ->assertOk()
            ->assertDontSee('Connexion en deux étapes');
    }
}
