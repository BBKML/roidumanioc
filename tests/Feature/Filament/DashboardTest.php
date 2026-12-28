<?php

namespace Tests\Feature\Filament;

use App\Actions\DeclarePayment;
use App\Filament\Widgets\ConnectStats;
use App\Filament\Widgets\EnrollmentsChart;
use App\Filament\Widgets\PendingPayments;
use App\Filament\Widgets\PilotageStats;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Tableau de bord unique de l'administration Filament (/admin). */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_opens_for_an_admin_only(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertSee("Vue d'ensemble");
    }

    public function test_every_widget_renders_and_the_pending_payment_is_listed(): void
    {
        Storage::fake('local');
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->create(['name' => 'Aya Traoré']);
        $formation = Formation::create(['title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee']);
        app(DeclarePayment::class)->handle(
            user: $learner, payable: $formation, method: 'wave', declaredAmount: 15000,
            transactionId: 'TX-1', proof: UploadedFile::fake()->image('recu.jpg'),
        );

        Livewire::actingAs($admin)->test(PilotageStats::class)->assertOk()->assertSee('Paiements à vérifier');
        Livewire::actingAs($admin)->test(EnrollmentsChart::class)->assertOk();
        Livewire::actingAs($admin)->test(ConnectStats::class)->assertOk()->assertSee('Producteurs');
        Livewire::actingAs($admin)->test(PendingPayments::class)->assertOk()->assertSee('Aya Traoré')->assertSee('Culture intensive');
    }
}
