<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_new_admin_account(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nom complet', 'Nouvel Admin')
            ->expectsQuestion('E-mail', 'nouvel-admin@roidumanioc.ci')
            ->expectsQuestion('Téléphone (facultatif, format local ex. 07 00 00 00 00)', '')
            ->expectsQuestion('Mot de passe', 'MotDePasseSolide123')
            ->expectsQuestion('Confirmer le mot de passe', 'MotDePasseSolide123')
            ->assertExitCode(0);

        $user = User::where('email', 'nouvel-admin@roidumanioc.ci')->firstOrFail();
        $this->assertSame('admin', $user->role->value);
        $this->assertSame('actif', $user->status->value);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('MotDePasseSolide123', $user->password));
    }

    public function test_it_refuses_mismatched_passwords(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nom complet', 'Nouvel Admin')
            ->expectsQuestion('E-mail', 'mismatch@roidumanioc.ci')
            ->expectsQuestion('Téléphone (facultatif, format local ex. 07 00 00 00 00)', '')
            ->expectsQuestion('Mot de passe', 'MotDePasseSolide123')
            ->expectsQuestion('Confirmer le mot de passe', 'AutreChose456')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@roidumanioc.ci']);
    }

    public function test_it_refuses_a_weak_password(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nom complet', 'Nouvel Admin')
            ->expectsQuestion('E-mail', 'faible@roidumanioc.ci')
            ->expectsQuestion('Téléphone (facultatif, format local ex. 07 00 00 00 00)', '')
            ->expectsQuestion('Mot de passe', '123')
            ->expectsQuestion('Confirmer le mot de passe', '123')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'faible@roidumanioc.ci']);
    }

    public function test_it_can_promote_an_existing_account_to_admin(): void
    {
        $existing = User::factory()->create([
            'email' => 'promu@roidumanioc.ci',
            'role' => 'apprenant',
            'status' => 'suspendu',
        ]);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Nom complet', 'Peu importe')
            ->expectsQuestion('E-mail', 'promu@roidumanioc.ci')
            ->expectsQuestion('Téléphone (facultatif, format local ex. 07 00 00 00 00)', '')
            ->expectsConfirmation("Un compte existe déjà pour promu@roidumanioc.ci ({$existing->name}). Le promouvoir admin et réactiver son accès ?", 'yes')
            ->assertExitCode(0);

        $existing->refresh();
        $this->assertSame('admin', $existing->role->value);
        $this->assertSame('actif', $existing->status->value);
    }
}
