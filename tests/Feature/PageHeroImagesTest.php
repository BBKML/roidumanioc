<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Tous les bandeaux de page dans le style de l'accueil : une grande photo de fond, modifiable
 * dans Contenu du site · Pages, y compris pour les pages qui n'en avaient pas (Marché,
 * Boutique officielle, Contact, textes légaux, erreurs).
 */
class PageHeroImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(SiteContentSeeder::class);
    }

    private function setImage(string $key, string $field, string $src): void
    {
        $row = SiteContent::where('key', $key)->firstOrFail();
        $data = $row->data;
        $data[$field] = ['src' => $src, 'alt' => 'Photo choisie'];
        $row->data = $data;
        $row->save();
    }

    /** @return array<string, array{string, string, string, string}> section, champ, adresse, photo par défaut */
    public static function heroImages(): array
    {
        return [
            'Produits' => ['marche', 'products_image', '/produits', 'img/recolte-village.jpg'],
            'Producteurs' => ['marche', 'producers_image', '/producteurs', 'img/champ-manioc.jpg'],
            'Besoins' => ['marche', 'needs_image', '/besoins', 'img/sol-billons.jpg'],
            'Boutique officielle' => ['marketplace_section', 'image', '/marketplace', 'img/boutique-distinctions.jpg'],
            'Contact' => ['contact', 'image', '/contact', 'img/intrant-bidon.jpg'],
            'Mentions légales' => ['legal', 'image', '/mentions-legales', 'img/champ-manioc.jpg'],
            'Placali' => ['placali', 'image_bg', '/placali', 'img/placali-champ.jpg'],
            'Erreur 404' => ['erreurs', 'image', '/une-page-qui-n-existe-pas', 'img/sol-billons.jpg'],
        ];
    }

    #[DataProvider('heroImages')]
    public function test_each_page_hero_has_a_background_photo_editable_in_the_back_office(string $key, string $field, string $url, string $default): void
    {
        $this->get($url)->assertSee('class="page-hero-bg"', false)->assertSee(asset($default), false);

        $this->setImage($key, $field, 'storage/site-content/nouvelle-photo.jpg');

        $this->get($url)->assertSee(asset('storage/site-content/nouvelle-photo.jpg'), false);
    }

    public function test_the_hero_no_longer_uses_a_framed_photo(): void
    {
        foreach (['/formations', '/communaute', '/placali', '/fondateur', '/evenements', '/contact'] as $url) {
            $this->get($url)
                ->assertSee('class="page-hero-bg"', false)
                ->assertSee('hero-scrim', false)
                ->assertDontSee('page-hero-figure', false);
        }
    }

    public function test_the_migration_fills_only_empty_photos(): void
    {
        $this->setImage('contact', 'image', 'storage/site-content/photo-equipe.jpg');
        $row = SiteContent::where('key', 'marche')->firstOrFail();
        $data = $row->data;
        unset($data['products_image']);
        $row->data = $data;
        $row->save();

        (require database_path('migrations/2026_12_28_000005_add_page_hero_images.php'))->up();

        $this->assertSame('storage/site-content/photo-equipe.jpg', SiteContent::where('key', 'contact')->first()->data['image']['src']);
        $this->assertSame('img/recolte-village.jpg', SiteContent::where('key', 'marche')->first()->data['products_image']['src']);
    }
}
