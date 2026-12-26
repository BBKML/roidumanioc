<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Pages\Account;
use Filament\Facades\Filament;
use Livewire\Livewire;

/**
 * « Mon compte » est une seule page Filament, servie dans les deux panneaux : un membre la
 * trouve dans « Mon espace », un admin dans le back-office — et /mon-compte envoie chacun
 * au bon endroit. Après connexion, un membre arrive dans « Mon espace ».
 */
class AccountRoutingTest extends EspaceTestCase
{
    public function test_mon_compte_sends_a_member_to_the_espace_account_page(): void
    {
        $this->actingAs($this->learner)->get('/mon-compte')
            ->assertRedirect(Account::getUrl(panel: 'espace'));
    }

    public function test_mon_compte_sends_an_admin_to_the_back_office_account_page(): void
    {
        $this->actingAs($this->admin)->get('/mon-compte')
            ->assertRedirect(Account::getUrl(panel: 'admin'));

        $this->get(Account::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSee('Administrateur')
            ->assertDontSee('Devenir producteur');
    }

    public function test_a_learner_cannot_open_the_back_office_account_page(): void
    {
        $this->actingAs($this->learner)->get(Account::getUrl(panel: 'admin'))->assertForbidden();
    }

    public function test_the_dashboard_route_sends_a_member_to_the_espace(): void
    {
        $this->actingAs($this->learner)->get(route('dashboard'))
            ->assertRedirect(route('filament.espace.pages.dashboard'));

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertRedirect(route('filament.admin.pages.dashboard'));
    }

    public function test_an_admin_can_update_their_profile_from_the_back_office(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($this->admin)
            ->test(Account::class)
            ->fillForm(['name' => 'Admin Renommé', 'phone' => '+225 07 99 88 77 66'], 'profileForm')
            ->call('saveProfile')
            ->assertHasNoFormErrors(form: 'profileForm');

        $this->assertSame('Admin Renommé', $this->admin->fresh()->name);
        $this->assertSame('0799887766', $this->admin->fresh()->phone);
    }

    public function test_the_account_page_is_only_in_the_espace_sidebar(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('espace'));
        $this->assertTrue(Account::shouldRegisterNavigation());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertFalse(Account::shouldRegisterNavigation());
    }
}
