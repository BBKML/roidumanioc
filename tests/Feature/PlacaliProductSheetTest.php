<?php

namespace Tests\Feature;

use App\Filament\Resources\SiteContents\Pages\EditSiteContent;
use App\Models\SiteContent;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Page /placali : fiche produit sous le bandeau (textes de l'étiquette du dos du sachet,
 * modifiables dans le back-office) et migration qui la remplit + ajoute la vue « Dos » à la
 * visionneuse sur une base déjà en ligne.
 */
class PlacaliProductSheetTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET_FIELDS = ['info_eyebrow', 'info_title', 'description', 'ingredients', 'conservation', 'origin', 'prep_title', 'prep_steps', 'water'];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
    }

    private function setPlacali(callable $change): void
    {
        $row = SiteContent::where('key', 'placali')->firstOrFail();
        $row->data = $change($row->data);
        $row->save();
    }

    private function placali(): array
    {
        return SiteContent::where('key', 'placali')->firstOrFail()->data;
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_28_000007_add_placali_back_and_product_sheet.php');
    }

    /** Base telle qu'en ligne avant cette migration : 3 vues d'origine, pas de fiche produit. */
    private function beforeTheMigration(): void
    {
        $this->setPlacali(function (array $data) {
            foreach (self::SHEET_FIELDS as $field) {
                unset($data[$field]);
            }
            $data['views'] = array_values(array_filter(
                $data['views'],
                fn ($view) => $view['image']['src'] !== 'img/placali-dos.jpg',
            ));

            return $data;
        });
    }

    public function test_the_product_sheet_shows_the_label_of_the_pouch(): void
    {
        $this->get('/placali')
            ->assertOk()
            ->assertSee('id="fiche"', false)
            ->assertSee('Tout savoir sur le Placali du Roi')
            ->assertSee('Fabriqué à partir de manioc soigneusement sélectionné')
            ->assertSeeInOrder(['Ingrédients', '100 % manioc naturel', 'Sans conservateur', 'Sans additif'])
            ->assertSeeInOrder(['Conservation', "Conserver dans un endroit sec et à l'abri de l'humidité."])
            ->assertSeeInOrder(['Origine', "Produit et transformé en Côte d'Ivoire"])
            ->assertSeeInOrder([
                'Mode de préparation',
                "Mélangez la farine de placali dans 2,5 à 3 litres d'eau.",
                'Versez le mélange dans une casserole.',
                'Faites cuire à feu moyen en remuant régulièrement.',
                "Continuez à remuer jusqu'à obtenir un placali lisse.",
                'Servez chaud avec la sauce de votre choix.',
            ])
            ->assertSeeInOrder(["Quantité d'eau", '2,5 à 3 L']);
    }

    public function test_the_sheet_follows_the_back_office_and_hides_empty_parts(): void
    {
        $this->setPlacali(function (array $data) {
            $data['description'] = ['fr' => 'Notre placali, notre fierté.', 'en' => ''];
            $data['ingredients'] = ['fr' => ['Manioc de Yamoussoukro'], 'en' => []];
            $data['conservation'] = ['fr' => '', 'en' => ''];
            $data['water'] = ['fr' => '', 'en' => ''];

            return $data;
        });

        $this->get('/placali')
            ->assertOk()
            ->assertSee('Notre placali, notre fierté.')
            ->assertSee('Manioc de Yamoussoukro')
            ->assertDontSee('</svg>Sans additif', false)
            ->assertDontSee('<h3>Conservation</h3>', false)
            ->assertDontSee('placali-water', false)
            ->assertSee('Servez chaud avec la sauce de votre choix.');
    }

    public function test_without_description_or_steps_there_is_no_sheet(): void
    {
        $this->setPlacali(function (array $data) {
            $data['description'] = ['fr' => '', 'en' => ''];
            $data['prep_steps'] = ['fr' => [], 'en' => []];

            return $data;
        });

        $this->get('/placali')
            ->assertOk()
            ->assertSee('data-product-viewer', false)
            ->assertDontSee('id="fiche"', false);
    }

    public function test_the_sheet_is_edited_in_the_back_office(): void
    {
        $admin = User::factory()->admin()->create();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($admin)->test(EditSiteContent::class, ['record' => 'placali'])
            ->assertOk()
            ->assertSee('Fiche produit — description')
            ->assertSee('Fiche produit — étapes de préparation')
            ->call('save')
            ->assertHasNoFormErrors();

        $data = $this->placali();
        $this->assertSame('2,5 à 3 L', $data['water']['fr']);
        $this->assertCount(5, $data['prep_steps']['fr']);
        $this->assertSame(['100 % manioc naturel', 'Sans conservateur', 'Sans additif'], $data['ingredients']['fr']);
    }

    public function test_the_migration_fills_the_sheet_in_both_languages_and_adds_the_back_view(): void
    {
        $this->beforeTheMigration();
        $this->assertCount(3, $this->placali()['views']);

        $this->migration()->up();

        $data = $this->placali();
        $this->assertSame(['Face avant', 'Dos', 'En main', 'Au champ'], array_map(fn ($view) => $view['label']['fr'], $data['views']));
        $this->assertSame('img/placali-dos.jpg', $data['views'][1]['image']['src']);
        $this->assertSame('Mode de préparation', $data['prep_title']['fr']);

        $this->withCookie('locale', 'en')->get('/placali')
            ->assertOk()
            ->assertSee('data-label="Back"', false)
            ->assertSee("All about the King's Placali")
            ->assertSeeInOrder(['Ingredients', '100% natural cassava'])
            ->assertSeeInOrder(['Storage', 'Store in a dry place'])
            ->assertSeeInOrder(['Water', '2.5 to 3 L']);
    }

    public function test_the_migration_also_works_after_a_back_office_save(): void
    {
        $this->beforeTheMigration();
        // Un enregistrement dans le back-office recopie les photos livrées (img/…) sur le disque.
        $this->setPlacali(function (array $data) {
            foreach ($data['views'] as $i => $view) {
                $data['views'][$i]['image']['src'] = 'storage/site-content/seed-placali-views-'.$i.'-image-'.basename($view['image']['src']);
            }

            return $data;
        });

        $this->migration()->up();

        $this->assertSame('Dos', $this->placali()['views'][1]['label']['fr']);
    }

    public function test_the_migration_keeps_what_the_team_already_wrote(): void
    {
        $this->beforeTheMigration();
        $this->setPlacali(function (array $data) {
            $data['description'] = ['fr' => 'Texte de notre équipe.', 'en' => ''];
            $data['views'] = [
                ['label' => ['fr' => 'Côté', 'en' => 'Side'], 'image' => ['src' => 'storage/site-content/cote.jpg', 'alt' => 'Côté']],
                ['label' => ['fr' => 'En main', 'en' => 'In hand'], 'image' => ['src' => 'img/placali-sachet.jpg', 'alt' => 'En main']],
            ];

            return $data;
        });

        $this->migration()->up();

        $data = $this->placali();
        $this->assertSame('Texte de notre équipe.', $data['description']['fr']);
        $this->assertSame('2,5 à 3 L', $data['water']['fr']);
        $this->assertSame(['Côté', 'En main'], array_map(fn ($view) => $view['label']['fr'], $data['views']));
    }

    public function test_the_migration_is_reversible(): void
    {
        $this->beforeTheMigration();
        $migration = $this->migration();
        $migration->up();
        $migration->down();

        $data = $this->placali();
        $this->assertCount(3, $data['views']);
        foreach (self::SHEET_FIELDS as $field) {
            $this->assertArrayNotHasKey($field, $data);
        }
        $this->get('/placali')->assertOk()->assertDontSee('id="fiche"', false);
    }
}
