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
 * Bandeau de /placali : visionneuse du sachet sous plusieurs angles (vues du CMS), que le
 * visiteur fait tourner — vignettes, flèches, légende — et migration de l'ancienne photo
 * unique du sachet vers ces vues. Les tests des photos coupent la vue « En 3D » (réglage
 * media.placali_model), testée à part dans PlacaliModel3dTest.
 */
class PlacaliViewerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        $this->seed(SiteContentSeeder::class);
        config(['media.placali_model' => null]);
    }

    private function setPlacali(callable $change): void
    {
        $row = SiteContent::where('key', 'placali')->firstOrFail();
        $row->data = $change($row->data);
        $row->save();
    }

    private function pouchView(string $fr, string $en, string $src): array
    {
        return ['label' => ['fr' => $fr, 'en' => $en], 'image' => ['src' => $src, 'alt' => "Sachet — $fr"]];
    }

    public function test_every_view_of_the_pouch_is_shown_with_its_controls(): void
    {
        $this->get('/placali')
            ->assertOk()
            ->assertSee('data-product-viewer', false)
            ->assertSeeInOrder(['data-label="Face avant"', 'data-label="Dos"', 'data-label="En main"', 'data-label="Au champ"'], false)
            ->assertSee(asset('img/placali-dos.jpg'), false)
            ->assertSee('data-pv-go="3"', false)
            ->assertSee('data-pv-next', false)
            ->assertSee('1 / 4')
            ->assertSee('Le Placali du Roi sous tous ses angles');
    }

    public function test_the_views_follow_the_back_office_in_their_order_and_language(): void
    {
        $this->setPlacali(function (array $data) {
            $data['views'] = [
                $this->pouchView('Dos', 'Back', 'storage/site-content/dos.jpg'),
                $this->pouchView('Côté', 'Side', 'storage/site-content/cote.jpg'),
            ];

            return $data;
        });

        $html = $this->get('/placali')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'data-label="Côté"'), strpos($html, 'data-label="Dos"'));
        $this->assertStringContainsString(asset('storage/site-content/dos.jpg'), $html);
        $this->assertStringContainsString('1 / 2', $html);
        $this->assertStringNotContainsString('data-label="Face avant"', $html);

        $this->withCookie('locale', 'en')->get('/placali')
            ->assertSee('data-label="Back"', false)
            ->assertSee("The King's Placali from every angle");
    }

    public function test_a_single_view_has_no_arrows_or_thumbnails(): void
    {
        $this->setPlacali(function (array $data) {
            $data['views'] = [$this->pouchView('Face avant', 'Front', 'img/placali-etal.jpg')];

            return $data;
        });

        $this->get('/placali')
            ->assertOk()
            ->assertSee('data-product-viewer', false)
            ->assertSee(asset('img/placali-etal.jpg'), false)
            ->assertDontSee('data-pv-next', false)
            ->assertDontSee('data-pv-go', false);
    }

    public function test_without_views_the_old_pouch_photo_is_still_shown(): void
    {
        $this->setPlacali(function (array $data) {
            unset($data['views']);
            $data['image_product'] = ['src' => 'storage/site-content/ancien-sachet.jpg', 'alt' => 'Ancien sachet'];

            return $data;
        });

        $this->get('/placali')->assertOk()->assertSee(asset('storage/site-content/ancien-sachet.jpg'), false);
    }

    public function test_the_views_are_edited_in_the_back_office_and_survive_a_save(): void
    {
        $admin = User::factory()->admin()->create();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $before = SiteContent::where('key', 'placali')->firstOrFail()->data['views'];

        Livewire::actingAs($admin)->test(EditSiteContent::class, ['record' => 'placali'])
            ->assertOk()
            ->assertSee('Nom de la vue')
            ->call('save')
            ->assertHasNoFormErrors();

        $after = SiteContent::where('key', 'placali')->firstOrFail()->data['views'];
        // Les photos livrées avec le site (img/…) sont recopiées sur le disque à
        // l'enregistrement (ManagesPublicFiles) : mêmes photos, dans le même ordre.
        $this->assertCount(4, $after);
        foreach ($before as $i => $view) {
            $this->assertStringEndsWith(basename($view['image']['src']), $after[$i]['image']['src']);
        }
        $this->assertSame('Dos', $after[1]['label']['fr']);
    }

    public function test_the_migration_moves_the_old_pouch_photo_into_the_first_view(): void
    {
        $this->setPlacali(function (array $data) {
            unset($data['views']);
            $data['image_product'] = ['src' => 'storage/site-content/notre-sachet.jpg', 'alt' => 'Notre sachet'];

            return $data;
        });

        (require database_path('migrations/2026_12_28_000006_add_placali_product_views.php'))->up();

        $data = SiteContent::where('key', 'placali')->firstOrFail()->data;
        $this->assertArrayNotHasKey('image_product', $data);
        $this->assertCount(3, $data['views']);
        $this->assertSame('storage/site-content/notre-sachet.jpg', $data['views'][0]['image']['src']);
        $this->assertSame('In hand', $data['views'][1]['label']['en']);
        $this->get('/placali')->assertSee(asset('storage/site-content/notre-sachet.jpg'), false);
    }

    public function test_the_migration_keeps_views_already_set_by_the_team(): void
    {
        $this->setPlacali(function (array $data) {
            $data['views'] = [$this->pouchView('Dos', 'Back', 'storage/site-content/dos.jpg')];

            return $data;
        });

        (require database_path('migrations/2026_12_28_000006_add_placali_product_views.php'))->up();

        $views = SiteContent::where('key', 'placali')->firstOrFail()->data['views'];
        $this->assertCount(1, $views);
        $this->assertSame('Dos', $views[0]['label']['fr']);
    }
}
