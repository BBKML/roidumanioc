<?php

namespace Tests\Feature;

use App\Actions\DeclarePayment;
use App\Models\Formation;
use App\Models\Lesson;
use App\Models\ProducerProfile;
use App\Models\SiteContent;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $res = $this->get('/');

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("object-src 'none'", $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('iframe.mediadelivery.net', $res->headers->get('Content-Security-Policy'));
    }

    public function test_the_back_office_photo_field_may_prepare_its_preview_in_a_worker(): void
    {
        // FilePond (champ photo de Filament) crée un worker depuis une adresse blob: de la page.
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("worker-src 'self' blob:", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    /**
     * Audit UX (priorité 9) : une route refusée (ex. non-admin sur /admin/*) doit afficher
     * la page 403 à l'identité du site plutôt que l'erreur générique de Laravel.
     */
    public function test_a_non_admin_hitting_an_admin_route_sees_the_branded_403_page(): void
    {
        $learner = User::factory()->create();

        $this->actingAs($learner)->get('/admin/membres')
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee("Vous n'avez pas l'autorisation d'accéder à cette page.")
            ->assertSee('Retour à mon espace');
    }

    public function test_security_headers_do_not_break_file_downloads(): void
    {
        // Un fichier servi (Content-Disposition) ne reçoit pas la CSP de page — elle casserait
        // le lecteur PDF du navigateur — mais garde nosniff et l'interdiction de cadre externe.
        Storage::fake('local');
        $learner = User::factory()->create();
        $formation = Formation::create([
            'title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee',
        ]);
        $payment = app(DeclarePayment::class)->handle(
            user: $learner,
            payable: $formation,
            method: 'wave',
            declaredAmount: 15000,
            transactionId: 'TX-'.uniqid(),
            proof: UploadedFile::fake()->image('recu.jpg'),
        );

        $res = $this->actingAs($learner)->get(route('payments.proof', $payment))->assertOk();

        $this->assertNotNull($res->headers->get('Content-Disposition'));
        $this->assertNull($res->headers->get('Content-Security-Policy'));
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_only_the_site_domain_is_trusted_in_production(): void
    {
        // Un en-tête Host forgé ferait pointer les liens des e-mails (mot de passe oublié…)
        // vers un autre site. Le contrôle n'est actif qu'en production (pas en local/test).
        config(['app.url' => 'https://www.roidumanioc.ci']);
        $patterns = app(TrustHosts::class)->hosts();
        $trusted = fn (string $host): bool => collect($patterns)->filter()
            ->contains(fn (string $p): bool => (bool) preg_match('{'.$p.'}i', $host));

        $this->assertTrue($trusted('www.roidumanioc.ci'));
        $this->assertTrue($trusted('roidumanioc.ci'));
        $this->assertFalse($trusted('roidumanioc.ci.pirate.example'));
        $this->assertFalse($trusted('pirate.example'));
    }

    public function test_the_former_registration_and_reset_forms_are_rate_limited(): void
    {
        foreach (range(1, 6) as $i) {
            $this->post('/forgot-password', ['email' => "inconnu{$i}@example.ci"]);
        }

        $this->post('/forgot-password', ['email' => 'inconnu7@example.ci'])->assertStatus(429);
        $this->post('/register', ['name' => 'Robot'])->assertSessionHasErrors();
    }

    public function test_back_office_html_is_cleaned_again_when_displayed(): void
    {
        // L'ancien back-office enregistrait les textes légaux sans les nettoyer.
        Cache::flush();
        $legal = SiteContent::firstOrNew(['key' => 'legal']);
        $legal->forceFill([
            'label' => 'Textes légaux',
            'data' => ['mentions_legales' => ['fr' => '<p>Éditeur</p><script>alert(1)</script><img src="x" onerror="alert(2)">']],
        ])->save();

        $this->get(route('legal.notice'))
            ->assertOk()
            ->assertSee('Éditeur')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onerror', false);
    }

    public function test_only_photos_shipped_with_the_site_can_be_copied_from_img(): void
    {
        $this->assertNotNull(Uploads::bundledImage('img/champ-manioc.jpg'));
        $this->assertNull(Uploads::bundledImage('img/../../.env'));
        $this->assertNull(Uploads::bundledImage('img/../index.php'));
        $this->assertNull(Uploads::bundledImage('storage/site-content/x.jpg'));
        $this->assertNull(Uploads::bundledImage('img/absente.jpg'));
    }

    /**
     * Régression (audit) : `producers.favorite.toggle`, `payments.proof` et
     * `lessons.video`/`lessons.attachment` n'étaient gardées que par `auth`, jamais
     * `active` — un compte suspendu en session déjà ouverte gardait donc l'accès (favoris,
     * téléchargement de preuve de paiement, streaming vidéo payant) tant qu'il ne visitait
     * aucune route gardée par `active`. Les trois portent désormais ['auth', 'active'].
     */
    public function test_a_suspended_account_loses_access_to_favorites_and_payment_proof_mid_session(): void
    {
        Storage::fake('local');

        $learner = User::factory()->create(['role' => 'apprenant', 'status' => 'actif']);
        $formation = Formation::create([
            'title' => 'Culture intensive', 'category' => 'Culture', 'price' => 15000, 'status' => 'publiee',
        ]);
        $payment = app(DeclarePayment::class)->handle(
            user: $learner,
            payable: $formation,
            method: 'wave',
            declaredAmount: 15000,
            transactionId: 'TX-'.uniqid(),
            proof: UploadedFile::fake()->image('recu.jpg'),
        );

        $producerUser = User::factory()->create();
        $producerProfile = ProducerProfile::create([
            'user_id' => $producerUser->id, 'business_name' => 'Ferme Test',
            'zone' => 'Daloa', 'activity_type' => 'recolte',
        ]);

        // Compte suspendu APRÈS le login (session déjà ouverte) — le scénario réel du bug.
        $this->actingAs($learner);
        $learner->forceFill(['status' => 'suspendu'])->save();

        $this->post(route('producers.favorite.toggle', $producerProfile))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($learner->fresh());
        $this->get(route('payments.proof', $payment))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_route_is_cacheable_controller_and_redirects_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->create(['role' => 'apprenant']);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('filament.admin.pages.dashboard'));
        $this->actingAs($learner)->get('/dashboard')->assertRedirect(route('filament.espace.pages.dashboard'));
    }

    public function test_activity_log_screen_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'apprenant']))
            ->get(route('admin.activity'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.activity'))->assertOk()->assertSee("Journal d'activité");
    }

    public function test_weak_passwords_are_rejected_at_registration(): void
    {
        $this->post('/register', [
            'name' => 'Test', 'email' => 't@example.ci',
            'password' => 'password',           // pas de chiffre
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
    }

    public function test_bunny_stream_embed_url_is_signed_when_a_token_key_is_set(): void
    {
        config()->set('services.bunny.library_id', '12345');
        config()->set('services.bunny.token_key', 'super-secret-key');

        $lesson = new Lesson(['video_provider' => 'bunny', 'video_url' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890']);
        $url = $lesson->embedUrl();

        $this->assertStringStartsWith('https://iframe.mediadelivery.net/embed/12345/a1b2c3d4-e5f6-7890-abcd-ef1234567890', $url);
        $this->assertStringContainsString('token=', $url);
        $this->assertStringContainsString('expires=', $url);

        // Sans token_key : URL nue.
        config()->set('services.bunny.token_key', null);
        $this->assertStringNotContainsString('token=', (new Lesson(['video_provider' => 'bunny', 'video_url' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890']))->embedUrl());
    }

    public function test_backup_command_creates_an_archive(): void
    {
        // En test (SQLite) le dump SQL est ignoré ; l'archive doit tout de même être produite.
        $this->artisan('backup:run', ['--keep' => 2])->assertSuccessful();

        $zips = File::glob(storage_path('app/backups/backup_*.zip'));
        $this->assertNotEmpty($zips);

        foreach ($zips as $z) {
            @unlink($z);
        }
    }
}
