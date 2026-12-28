<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Bandeau de /placali : vue « En 3D » en tête de la visionneuse — le modèle 3D du sachet
 * construit dans Blender (public/models/, réglage media.placali_model), avec son affiche
 * pendant le chargement, puis les photos du CMS à la suite.
 */
class PlacaliModel3dTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(SiteContentSeeder::class);
    }

    public function test_the_model_and_its_poster_ship_with_the_site(): void
    {
        $this->assertFileExists(public_path(config('media.placali_model')));
        $this->assertFileExists(public_path(config('media.placali_model_poster')));
        // Un vrai fichier glTF binaire (en-tête « glTF »), pas un fichier vide.
        $this->assertSame('glTF', file_get_contents(public_path(config('media.placali_model')), false, null, 0, 4));
    }

    public function test_the_3d_view_comes_first_then_the_photos(): void
    {
        $html = $this->get('/placali')
            ->assertOk()
            ->assertSee('data-product-3d', false)
            ->assertSee('data-model="'.asset('models/placali-du-roi.glb').'"', false)
            ->assertSee(asset('models/placali-du-roi.webp'), false)
            ->assertSee('Le sachet de Placali du Roi en 3D. Faites-le tourner avec les flèches gauche et droite.')
            ->assertSee('Faites tourner le sachet du doigt ou à la souris')
            ->assertSeeInOrder(['data-label="En 3D"', 'data-label="Face avant"', 'data-label="Dos"', 'data-label="En main"', 'data-label="Au champ"'], false)
            ->assertSee('data-pv-go="4"', false)
            ->assertSee('1 / 5')
            ->getContent();

        // La vue 3D est la vue active ; la première photo est masquée derrière elle.
        $this->assertMatchesRegularExpression('/class="pv-view pv-3d is-active"/', $html);
        $this->assertMatchesRegularExpression('/<img class="pv-view" src="[^"]*placali-sachet\.jpg"[^>]*aria-hidden="true"/', $html);
    }

    public function test_the_3d_view_is_translated(): void
    {
        $this->withCookie('locale', 'en')->get('/placali')
            ->assertOk()
            ->assertSee('data-label="3D view"', false)
            ->assertSee('Drag the pouch with your finger or mouse to turn it');
    }

    public function test_a_single_photo_plus_the_model_still_gets_the_controls(): void
    {
        $row = SiteContent::where('key', 'placali')->firstOrFail();
        $data = $row->data;
        $data['views'] = [['label' => ['fr' => 'Face avant', 'en' => 'Front'], 'image' => ['src' => 'img/placali-etal.jpg', 'alt' => 'Sachet']]];
        $row->data = $data;
        $row->save();

        $this->get('/placali')
            ->assertOk()
            ->assertSee('data-pv-next', false)
            ->assertSee('data-pv-go="1"', false)
            ->assertSee('1 / 2');
    }

    public function test_without_the_model_the_photos_are_shown_as_before(): void
    {
        foreach ([null, 'models/absent.glb'] as $setting) {
            config(['media.placali_model' => $setting]);

            $this->get('/placali')
                ->assertOk()
                ->assertDontSee('data-product-3d', false)
                ->assertDontSee('data-label="En 3D"', false)
                ->assertSee('Glissez ou touchez une vignette pour faire tourner le sachet')
                ->assertSee('1 / 4');
        }
    }

    public function test_the_security_policy_lets_the_model_read_its_own_images(): void
    {
        // three.js lit les images du modèle par fetch() sur une adresse blob: créée par la page.
        $csp = $this->get('/placali')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("connect-src 'self' blob:", $csp);
    }
}
